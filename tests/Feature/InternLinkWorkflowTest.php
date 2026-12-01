<?php

use App\Models\CoordinatorClass;
use App\Models\CoordinatorClassSchedule;
use App\Models\GmailConnection;
use App\Models\InternshipDocument;
use App\Models\Message;
use App\Models\Placement;
use App\Models\Program;
use App\Models\ScheduleNote;
use App\Models\TimeLog;
use App\Models\User;
use App\Models\WeeklyJournal;
use App\Services\GmailOAuthService;
use Database\Seeders\InternLinkUserSeeder;
use Google\Service\Gmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createInternLinkUser(string $role, array $attributes = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attributes));
}

function createInternLinkClass(User $coordinator, User $student, ?Program $program = null): CoordinatorClass
{
    $program ??= Program::query()->where('code', 'BSIT')->firstOrFail();
    $coordinator->programs()->syncWithoutDetaching([$program->id]);
    $student->update(['program_id' => $program->id]);

    $class = CoordinatorClass::create([
        'coordinator_id' => $coordinator->id,
        'program_id' => $program->id,
        'name' => 'Class-'.$coordinator->id.'-'.$student->id,
    ]);
    $class->students()->attach($student->id);

    return $class;
}

function createInternLinkPlacement(User $student, User $coordinator, User $supervisor): Placement
{
    return Placement::create([
        'student_id' => $student->id,
        'coordinator_id' => $coordinator->id,
        'supervisor_id' => $supervisor->id,
        'company_name' => $supervisor->company_name ?? 'Example Company',
        'required_hours' => 300,
        'status' => 'active',
    ]);
}

test('role dashboards use stored users and admin has a destination', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student', ['name' => 'Database Student']);
    createInternLinkClass($coordinator, $student);
    $supervisor = createInternLinkUser('supervisor');

    $this->actingAs($coordinator)
        ->get('/coordinator')
        ->assertOk()
        ->assertSee('Database Student');

    $admin = createInternLinkUser('admin');
    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee($admin->name);
    $this->actingAs($supervisor)->get('/supervisor')->assertOk()->assertSee($supervisor->name);
});

test('only supervisors can start Gmail authorization and the OAuth URL requests read-only offline access', function () {
    config([
        'services.google.client_id' => 'client-id.apps.googleusercontent.com',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
    ]);

    $this->get(route('google.redirect'))->assertRedirect(route('login'));

    $supervisor = createInternLinkUser('supervisor');
    $response = $this->actingAs($supervisor)->get(route('google.redirect'));

    $response->assertRedirect();
    parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $authorizationParameters);

    expect($authorizationParameters['client_id'])->toBe('client-id.apps.googleusercontent.com')
        ->and($authorizationParameters['redirect_uri'])->toBe('http://localhost:8000/auth/google/callback')
        ->and($authorizationParameters['access_type'])->toBe('offline')
        ->and($authorizationParameters['prompt'])->toBe('consent')
        ->and($authorizationParameters['scope'])->toContain(Gmail::GMAIL_READONLY);

    $response->assertSessionHas('gmail_oauth_state', $authorizationParameters['state']);

    $student = createInternLinkUser('student');
    $this->actingAs($student)->get(route('google.redirect'))->assertForbidden();
});

test('Gmail authorization fails clearly when the OAuth client is not configured', function () {
    config([
        'services.google.client_id' => null,
        'services.google.client_secret' => null,
        'services.google.redirect' => null,
    ]);

    $supervisor = createInternLinkUser('supervisor');

    $this->actingAs($supervisor)
        ->get(route('google.redirect'))
        ->assertInternalServerError()
        ->assertSeeText('Google OAuth is not configured.');
});

test('Gmail OAuth callback rejects invalid state and handles denied authorization without connecting', function () {
    $supervisor = createInternLinkUser('supervisor');
    $gmail = Mockery::mock(GmailOAuthService::class);
    $gmail->shouldNotReceive('connectWithCode');
    $this->app->instance(GmailOAuthService::class, $gmail);

    $this->actingAs($supervisor)
        ->withSession(['gmail_oauth_state' => 'expected-state'])
        ->get(route('google.callback', ['state' => 'wrong-state', 'code' => 'authorization-code']))
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->withSession(['gmail_oauth_state' => 'valid-state'])
        ->get(route('google.callback', ['state' => 'valid-state', 'error' => 'access_denied']))
        ->assertStatus(400)
        ->assertSeeText('Google sign-in was cancelled or failed: access_denied')
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
});

test('Gmail OAuth callback stores the supervisor-owned encrypted refresh token', function () {
    $supervisor = createInternLinkUser('supervisor');
    $connection = GmailConnection::create([
        'user_id' => $supervisor->id,
        'email' => 'supervisor@gmail.com',
        'refresh_token' => 'test-refresh-token',
    ]);

    $gmail = Mockery::mock(GmailOAuthService::class);
    $gmail->shouldReceive('connectWithCode')
        ->once()
        ->withArgs(fn (User $user, string $code): bool => $user->is($supervisor) && $code === 'authorization-code')
        ->andReturn($connection);
    $this->app->instance(GmailOAuthService::class, $gmail);

    $this->actingAs($supervisor)
        ->withSession(['gmail_oauth_state' => 'valid-state'])
        ->get(route('google.callback', ['state' => 'valid-state', 'code' => 'authorization-code']))
        ->assertOk()
        ->assertSeeText('Connected Gmail account: supervisor@gmail.com')
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

    $storedToken = DB::table('gmail_connections')->where('id', $connection->id)->value('refresh_token');
    $freshConnection = $connection->fresh();

    expect($storedToken)->not->toBe('test-refresh-token')
        ->and($freshConnection->refresh_token)->toBe('test-refresh-token')
        ->and(array_key_exists('refresh_token', $freshConnection->toArray()))->toBeFalse()
        ->and($freshConnection->user->is($supervisor))->toBeTrue();

    $this->actingAs($supervisor)
        ->get('/supervisor')
        ->assertOk()
        ->assertSee('Gmail connected as supervisor@gmail.com')
        ->assertSee('Reconnect Gmail')
        ->assertDontSee('Connect Gmail');
});

test('supervisor dashboard offers Gmail connection only to supervisors', function () {
    $supervisor = createInternLinkUser('supervisor');
    $this->actingAs($supervisor)
        ->get('/supervisor')
        ->assertOk()
        ->assertSee(route('google.redirect'))
        ->assertSee('Connect Gmail');

    $student = createInternLinkUser('student');
    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertDontSee(route('google.redirect'));
});

test('coordinator document activity counts submissions by date through today', function () {
    $this->travelTo(now()->setDate(2026, 11, 30)->setTime(12, 0));
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');

    foreach ([
        '2026-11-23 23:59:59',
        '2026-11-24 09:00:00',
        '2026-11-29 12:00:00',
        '2026-11-30 10:00:00',
        '2026-11-30 11:00:00',
        '2026-12-01 10:00:00',
    ] as $createdAt) {
        $document = InternshipDocument::create([
            'student_id' => $student->id,
            'document_type' => 'Resume',
            'original_name' => 'resume.pdf',
            'file_path' => 'internship-documents/'.$student->id.'/resume.pdf',
            'status' => 'pending',
        ]);
        $document->forceFill(['created_at' => $createdAt])->save();
    }

    $this->actingAs($coordinator)
        ->get('/coordinator')
        ->assertOk()
        ->assertSee('Daily documents: Nov 24 to Nov 30')
        ->assertSee('Today')
        ->assertSee('aria-label="Tuesday, November 24, 2026: 1 document received"', false)
        ->assertSee('aria-label="Monday, November 30, 2026: 2 documents received"', false)
        ->assertDontSee('Monday, November 23, 2026', false)
        ->assertDontSee('Tuesday, December 1, 2026', false);
});

test('role dashboard tabs resolve to dedicated pages', function () {
    $student = createInternLinkUser('student');
    $coordinator = createInternLinkUser('coordinator');
    $supervisor = createInternLinkUser('supervisor');

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSee('href="'.route('student.time-logs').'"', false);
    $this->actingAs($student)->get('/student/time-logs')->assertOk()->assertSee('Daily Time Logs');
    $this->actingAs($student)->get('/student/journal')->assertOk()->assertSee('Weekly Journal');
    $this->actingAs($student)->get('/student/documents')->assertOk()->assertSee('Document registry');
    $this->actingAs($student)->get('/student/messages')->assertOk()->assertSee('Messages');

    $this->actingAs($coordinator)->get('/coordinator/students')->assertOk()->assertSee('My Students');
    $this->actingAs($coordinator)->get('/coordinator/required-hours')->assertOk()->assertSee('Student Required Hours');
    $this->actingAs($coordinator)->get('/coordinator/document-review')->assertOk()->assertSee('Document Review');
    $this->actingAs($coordinator)->get('/coordinator/ojt-report')->assertOk()->assertSee('OJT Report');
    $this->actingAs($coordinator)->get('/coordinator/messages')->assertOk()->assertSee('Messages');

    $this->actingAs($supervisor)->get('/supervisor/approvals')->assertOk()->assertSee('Time Log Approval');
    $this->actingAs($supervisor)->get('/supervisor/company')->assertOk()->assertSee('Company Profile');
    $this->actingAs($supervisor)->get('/supervisor/messages')->assertOk()->assertSee('Messages');
});

test('student schedule displays the current week and all seven dates', function () {
    $student = createInternLinkUser('student');
    $this->travelTo(now()->startOfWeek()->addDays(2)->setTime(12, 0));
    $weekStart = now()->startOfWeek();
    $today = now();

    $response = $this->actingAs($student)
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Weekly schedule')
        ->assertSee('Add personal note')
        ->assertSee('schedule-note-dialog')
        ->assertSee('All day')
        ->assertSee('data-time="08:00"', false)
        ->assertSee('08:00')
        ->assertSee('11:00')
        ->assertSee('data-time="11:00"', false)
        ->assertSee('20:00')
        ->assertSee('data-time="20:00"', false)
        ->assertSee('Scroll vertically to view 8:00 AM to 8:00 PM.')
        ->assertSee('Today')
        ->assertSee($weekStart->format('M j'))
        ->assertSee($weekStart->copy()->addDays(6)->format('M j, Y'))
        ->assertSee(route('student.dashboard', ['week' => $weekStart->copy()->subWeek()->toDateString()]))
        ->assertSee(route('student.dashboard', ['week' => $weekStart->copy()->addWeek()->toDateString()]));

    foreach (range(0, 6) as $dayOffset) {
        $date = $weekStart->copy()->addDays($dayOffset);
        $response->assertSee($date->format('l'))
            ->assertSee($date->format('M j'));
    }

    $response->assertSee('datetime="'.$today->toDateString().'"', false);
});

test('weekly class schedules appear only on enrolled students calendars', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($coordinator, $student);
    $otherCoordinator = createInternLinkUser('coordinator');
    $otherStudent = createInternLinkUser('student');
    $otherClass = createInternLinkClass($otherCoordinator, $otherStudent);
    $mondaySchedule = $coordinatorClass->schedules()->create([
        'title' => 'Database lecture',
        'weekday' => 1,
        'start_time' => '09:00',
        'end_time' => '10:00',
        'location' => 'Room 12',
    ]);
    $otherClass->schedules()->create([
        'title' => 'Private class session',
        'weekday' => 1,
        'start_time' => '11:00',
        'end_time' => '12:00',
        'location' => 'Room 20',
    ]);
    $weekStart = now()->startOfWeek();

    $this->actingAs($student)
        ->get(route('student.dashboard', ['week' => $weekStart->toDateString()]))
        ->assertOk()
        ->assertSee($mondaySchedule->title)
        ->assertSee('09:00–10:00')
        ->assertSee('Room 12')
        ->assertDontSee('Private class session');

    $this->actingAs($otherStudent)
        ->get(route('student.dashboard', ['week' => $weekStart->toDateString()]))
        ->assertOk()
        ->assertSee('Private class session')
        ->assertDontSee($mondaySchedule->title);
});

test('students can save update and clear one schedule note per date', function () {
    $student = createInternLinkUser('student');
    $weekStart = now()->startOfWeek()->toDateString();
    $scheduledFor = now()->startOfWeek()->addDays(6)->toDateString();

    $this->actingAs($student)
        ->post(route('student.schedule-notes.store'), [
            'week_start' => $weekStart,
            'scheduled_for' => $scheduledFor,
            'note' => 'Prepare the presentation',
        ])
        ->assertRedirect(route('student.dashboard', ['week' => $weekStart]))
        ->assertSessionHas('status', 'Day note saved.');

    $this->assertDatabaseHas('schedule_notes', [
        'student_id' => $student->id,
        'note' => 'Prepare the presentation',
    ]);
    expect($student->scheduleNotes()->firstOrFail()->scheduled_for->toDateString())->toBe($scheduledFor);

    $this->actingAs($student)
        ->post(route('student.schedule-notes.store'), [
            'week_start' => $weekStart,
            'scheduled_for' => $scheduledFor,
            'note' => 'Submit the presentation',
        ])
        ->assertRedirect(route('student.dashboard', ['week' => $weekStart]));

    $this->assertDatabaseCount('schedule_notes', 1);
    $this->assertDatabaseHas('schedule_notes', [
        'student_id' => $student->id,
        'note' => 'Submit the presentation',
    ]);

    $this->actingAs($student)
        ->get(route('student.dashboard', ['week' => $weekStart]))
        ->assertOk()
        ->assertSee('Submit the presentation');

    $this->actingAs($student)
        ->post(route('student.schedule-notes.store'), [
            'week_start' => $weekStart,
            'scheduled_for' => $scheduledFor,
            'note' => '',
        ])
        ->assertSessionHas('status', 'Day note cleared.');

    expect($student->scheduleNotes()->whereDate('scheduled_for', $scheduledFor)->exists())->toBeFalse();
});

test('students can save and clear independent notes in each schedule time slot', function () {
    $student = createInternLinkUser('student');
    $weekStart = now()->startOfWeek()->toDateString();
    $scheduledFor = now()->startOfWeek()->toDateString();

    $this->actingAs($student)->post(route('student.schedule-notes.store'), [
        'week_start' => $weekStart,
        'scheduled_for' => $scheduledFor,
        'scheduled_time' => '08:00',
        'note' => 'Prepare slides',
    ])->assertRedirect(route('student.dashboard', ['week' => $weekStart]));

    $this->actingAs($student)->post(route('student.schedule-notes.store'), [
        'week_start' => $weekStart,
        'scheduled_for' => $scheduledFor,
        'scheduled_time' => '09:00',
        'note' => 'Meet the team',
    ])->assertRedirect(route('student.dashboard', ['week' => $weekStart]));

    $this->assertDatabaseCount('schedule_notes', 2);
    $this->assertDatabaseHas('schedule_notes', [
        'student_id' => $student->id,
        'scheduled_time' => '08:00',
        'note' => 'Prepare slides',
    ]);
    $this->assertDatabaseHas('schedule_notes', [
        'student_id' => $student->id,
        'scheduled_time' => '09:00',
        'note' => 'Meet the team',
    ]);

    $this->actingAs($student)->post(route('student.schedule-notes.store'), [
        'week_start' => $weekStart,
        'scheduled_for' => $scheduledFor,
        'scheduled_time' => '08:00',
        'note' => 'Review slides',
    ]);

    $this->actingAs($student)
        ->get(route('student.dashboard', ['week' => $weekStart]))
        ->assertOk()
        ->assertSee('Review slides')
        ->assertSee('Meet the team')
        ->assertSee('data-time="09:00"', false);

    $this->actingAs($student)->post(route('student.schedule-notes.store'), [
        'week_start' => $weekStart,
        'scheduled_for' => $scheduledFor,
        'scheduled_time' => '08:00',
        'note' => '',
    ])->assertSessionHas('status', 'Schedule note cleared.');

    $this->assertDatabaseCount('schedule_notes', 1);
    $this->assertDatabaseHas('schedule_notes', [
        'student_id' => $student->id,
        'scheduled_time' => '09:00',
        'note' => 'Meet the team',
    ]);
});

test('students can only save time notes at whole-hour slots', function () {
    $student = createInternLinkUser('student');
    $weekStart = now()->startOfWeek();

    $this->actingAs($student)
        ->post(route('student.schedule-notes.store'), [
            'week_start' => $weekStart->toDateString(),
            'scheduled_for' => $weekStart->toDateString(),
            'scheduled_time' => '08:30',
            'note' => 'Invalid time slot',
        ])
        ->assertSessionHasErrors('scheduled_time');

    $this->assertDatabaseCount('schedule_notes', 0);
});

test('schedule notes are isolated to the signed-in student', function () {
    $student = createInternLinkUser('student');
    $otherStudent = createInternLinkUser('student');
    $weekStart = now()->startOfWeek()->toDateString();
    $scheduledFor = now()->startOfWeek()->addDays(1)->toDateString();

    $this->actingAs($student)->post(route('student.schedule-notes.store'), [
        'week_start' => $weekStart,
        'scheduled_for' => $scheduledFor,
        'note' => 'Private note',
    ])->assertRedirect();

    $this->actingAs($otherStudent)->post(route('student.schedule-notes.store'), [
        'week_start' => $weekStart,
        'scheduled_for' => $scheduledFor,
        'note' => 'Another student note',
    ])->assertRedirect();

    expect(ScheduleNote::query()->where('student_id', $student->id)->value('note'))->toBe('Private note')
        ->and(ScheduleNote::query()->where('student_id', $otherStudent->id)->value('note'))->toBe('Another student note');
});

test('students cannot save a schedule note outside the displayed week', function () {
    $student = createInternLinkUser('student');
    $weekStart = now()->startOfWeek();

    $this->actingAs($student)
        ->post(route('student.schedule-notes.store'), [
            'week_start' => $weekStart->toDateString(),
            'scheduled_for' => $weekStart->copy()->addDays(7)->toDateString(),
            'note' => 'Outside the week',
        ])
        ->assertSessionHasErrors('scheduled_for');

    expect(ScheduleNote::count())->toBe(0);
});

test('nonstudents cannot create schedule notes and malformed week links are rejected', function () {
    $student = createInternLinkUser('student');
    $coordinator = createInternLinkUser('coordinator');
    $weekStart = now()->startOfWeek()->toDateString();

    $this->actingAs($coordinator)
        ->post(route('student.schedule-notes.store'), [
            'week_start' => $weekStart,
            'scheduled_for' => $weekStart,
            'note' => 'Not a student note',
        ])
        ->assertForbidden();

    $this->actingAs($student)
        ->get(route('student.dashboard', ['week' => 'not-a-date']))
        ->assertUnprocessable();

    expect(ScheduleNote::count())->toBe(0);
});

test('role-specific registration, login, and logout complete the account flow', function () {
    expect(Program::count())->toBe(22);

    $this->get('/register/student')
        ->assertOk()
        ->assertSee('BS in Civil Engineering (BSCE)')
        ->assertSee('BTVTEd with specializations in ICT – Computer Programming')
        ->assertSee('BET major in Non-Destructive Testing Technology');

    $this->post('/register/student', [
        'name' => 'New Student',
        'email' => 'new.student@example.test',
        'program_id' => Program::query()->where('code', 'BSIT')->value('id'),
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])->assertRedirect('/login/student');

    $student = User::where('email', 'new.student@example.test')->firstOrFail();
    expect($student->program->code)->toBe('BSIT');

    $this->post('/login/student', [
        'email' => 'new.student@example.test',
        'password' => 'correct-horse-battery',
    ])->assertRedirect('/student');

    $this->post('/logout')->assertRedirect('/login');
});

test('coordinator and supervisor registration persist their program and company details', function () {
    $program = Program::query()->where('code', 'BSCE')->firstOrFail();

    $this->post('/register/coordinator', [
        'name' => 'Program Coordinator',
        'email' => 'program.coordinator@example.test',
        'program_ids' => [$program->id],
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])->assertRedirect('/login/coordinator');

    $coordinator = User::where('email', 'program.coordinator@example.test')->firstOrFail();
    expect($coordinator->programs->modelKeys())->toBe([$program->id])
        ->and($program->coordinators->modelKeys())->toBe([$coordinator->id]);

    $this->post('/register/supervisor', [
        'name' => 'Company Supervisor',
        'email' => 'company.supervisor@example.test',
        'company_name' => 'Northwind Labs',
        'department' => 'Quality Assurance',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])->assertRedirect('/login/supervisor');

    $supervisor = User::where('email', 'company.supervisor@example.test')->firstOrFail();
    expect($supervisor->only(['company_name', 'department']))
        ->toMatchArray(['company_name' => 'Northwind Labs', 'department' => 'Quality Assurance']);
});

test('coordinators cannot remove a program that already has a class', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $class = createInternLinkClass($coordinator, $student);
    $otherProgram = Program::query()->where('code', 'BSEE')->firstOrFail();

    $this->actingAs($coordinator)->patch(route('profile.update'), [
        'name' => $coordinator->name,
        'program_ids' => [$otherProgram->id],
    ])->assertSessionHasErrors('program_ids');

    expect($coordinator->fresh()->programs->modelKeys())->toBe([$class->program_id]);
});

test('students can select a program until they join a class', function () {
    $student = createInternLinkUser('student');
    $program = Program::query()->where('code', 'BSIT')->firstOrFail();
    $otherProgram = Program::query()->where('code', 'BSEE')->firstOrFail();

    $this->actingAs($student)->patch(route('profile.update'), [
        'name' => $student->name,
        'program_id' => $program->id,
    ])->assertRedirect(route('profile.edit'));

    expect($student->fresh()->program_id)->toBe($program->id);

    $coordinator = createInternLinkUser('coordinator');
    createInternLinkClass($coordinator, $student, $program);

    $this->actingAs($student)->patch(route('profile.update'), [
        'name' => $student->name,
        'program_id' => $otherProgram->id,
    ])->assertSessionHasErrors('program_id');

    expect($student->fresh()->program_id)->toBe($program->id);
});

test('coordinators can create classes only from students in a selected program', function () {
    $coordinator = createInternLinkUser('coordinator');
    $program = Program::query()->where('code', 'BSIT')->firstOrFail();
    $otherProgram = Program::query()->where('code', 'BSEE')->firstOrFail();
    $coordinator->programs()->attach($program);
    $student = createInternLinkUser('student', ['program_id' => $program->id]);
    $otherStudent = createInternLinkUser('student', ['program_id' => $otherProgram->id]);

    $this->actingAs($coordinator)->post(route('coordinator-classes.store'), [
        'name' => 'BSIT-4A',
        'program_id' => $program->id,
        'student_ids' => [$student->id],
    ])->assertRedirect(route('coordinator.students'));

    $class = CoordinatorClass::firstOrFail();
    expect($class->students->modelKeys())->toBe([$student->id]);

    $this->actingAs($coordinator)->post(route('coordinator-classes.store'), [
        'name' => 'BSIT-4B',
        'program_id' => $program->id,
        'student_ids' => [$otherStudent->id],
    ])->assertSessionHasErrors('student_ids');

    $this->actingAs($coordinator)->post(route('coordinator-classes.store'), [
        'name' => 'BSIT-4C',
        'program_id' => $program->id,
        'student_ids' => [$student->id],
    ])->assertSessionHasErrors('student_ids');

    expect(CoordinatorClass::count())->toBe(1)
        ->and($otherStudent->classes()->exists())->toBeFalse();
});

test('coordinators can view and update class lists from the people page', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($coordinator, $student);
    $supervisor = createInternLinkUser('supervisor');
    createInternLinkPlacement($student, $coordinator, $supervisor);
    $notDeployedStudent = createInternLinkUser('student', ['program_id' => $coordinatorClass->program_id]);
    $coordinatorClass->students()->attach($notDeployedStudent->id);
    $availableStudent = createInternLinkUser('student', ['program_id' => $coordinatorClass->program_id]);

    $this->actingAs($coordinator)
        ->get(route('coordinator.students'))
        ->assertOk()
        ->assertSee(route('coordinator.classes.show', $coordinatorClass))
        ->assertSee(route('coordinator.classes.edit', $coordinatorClass))
        ->assertSee('Deployment status')
        ->assertSee('Deployed')
        ->assertSee('Not deployed')
        ->assertSee('Delete class');

    $this->actingAs($coordinator)
        ->get(route('coordinator.classes.show', $coordinatorClass))
        ->assertOk()
        ->assertSee('Class list')
        ->assertSee($student->name)
        ->assertSee($supervisor->name)
        ->assertSee('Deployed')
        ->assertSee('Not deployed')
        ->assertSee('Assign a student')
        ->assertSee($availableStudent->name)
        ->assertSee(route('coordinator.classes.students.store', $coordinatorClass));

    $this->actingAs($coordinator)
        ->post(route('coordinator.classes.students.store', $coordinatorClass), [
            'student_id' => $availableStudent->id,
        ])
        ->assertRedirect(route('coordinator.classes.show', $coordinatorClass))
        ->assertSessionHas('status', 'Student assigned to class.');

    expect($coordinatorClass->fresh()->students->modelKeys())->toContain($availableStudent->id);

    $this->actingAs($coordinator)
        ->get(route('coordinator.classes.edit', $coordinatorClass))
        ->assertOk()
        ->assertSee($availableStudent->name);

    $this->actingAs($coordinator)
        ->put(route('coordinator.classes.update', $coordinatorClass), [
            'name' => 'Updated class',
            'student_ids' => [$availableStudent->id],
        ])
        ->assertRedirect(route('coordinator.classes.show', $coordinatorClass));

    expect($coordinatorClass->fresh()->name)->toBe('Updated class')
        ->and($coordinatorClass->fresh()->students->modelKeys())->toBe([$availableStudent->id]);
});

test('coordinators can assign only unassigned students in their class program and scope', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($coordinator, $student);
    $otherProgram = Program::query()->where('code', 'BSEE')->firstOrFail();
    $wrongProgramStudent = createInternLinkUser('student', ['program_id' => $otherProgram->id]);

    $otherCoordinator = createInternLinkUser('coordinator');
    $alreadyAssignedStudent = createInternLinkUser('student', ['program_id' => $coordinatorClass->program_id]);
    createInternLinkClass($otherCoordinator, $alreadyAssignedStudent, $coordinatorClass->program);

    $otherSupervisor = createInternLinkUser('supervisor');
    $studentWithOtherCoordinator = createInternLinkUser('student', ['program_id' => $coordinatorClass->program_id]);
    createInternLinkPlacement($studentWithOtherCoordinator, $otherCoordinator, $otherSupervisor);

    $this->actingAs($coordinator)
        ->post(route('coordinator.classes.students.store', $coordinatorClass), [
            'student_id' => $wrongProgramStudent->id,
        ])
        ->assertSessionHasErrors('student_id');

    $this->actingAs($coordinator)
        ->post(route('coordinator.classes.students.store', $coordinatorClass), [
            'student_id' => $alreadyAssignedStudent->id,
        ])
        ->assertSessionHasErrors('student_id');

    $this->actingAs($coordinator)
        ->post(route('coordinator.classes.students.store', $coordinatorClass), [
            'student_id' => $studentWithOtherCoordinator->id,
        ])
        ->assertSessionHasErrors('student_id');

    $this->actingAs($coordinator)
        ->post(route('coordinator.classes.students.store', $coordinatorClass), [
            'student_id' => $coordinator->id,
        ])
        ->assertSessionHasErrors('student_id');

    expect($coordinatorClass->fresh()->students->modelKeys())->toBe([$student->id]);
});

test('coordinators cannot view or change another coordinator class', function () {
    $owner = createInternLinkUser('coordinator');
    $otherCoordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($owner, $student);

    $this->actingAs($student)
        ->get(route('coordinator.classes.show', $coordinatorClass))
        ->assertForbidden();

    $this->actingAs($otherCoordinator)
        ->get(route('coordinator.classes.show', $coordinatorClass))
        ->assertNotFound();
    $this->actingAs($otherCoordinator)
        ->get(route('coordinator.classes.edit', $coordinatorClass))
        ->assertNotFound();
    $this->actingAs($otherCoordinator)
        ->put(route('coordinator.classes.update', $coordinatorClass), [])
        ->assertNotFound();
    $this->actingAs($otherCoordinator)
        ->post(route('coordinator.classes.students.store', $coordinatorClass), [
            'student_id' => $student->id,
        ])
        ->assertNotFound();
    $this->actingAs($otherCoordinator)
        ->delete(route('coordinator.classes.destroy', $coordinatorClass))
        ->assertNotFound();

    $this->assertModelExists($coordinatorClass);
});

test('coordinators can delete a class without deleting its students', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($coordinator, $student);
    $classSchedule = $coordinatorClass->schedules()->create([
        'title' => 'Weekly class',
        'weekday' => 1,
        'start_time' => '09:00',
        'end_time' => '10:00',
    ]);

    $this->actingAs($coordinator)
        ->delete(route('coordinator.classes.destroy', $coordinatorClass))
        ->assertRedirect(route('coordinator.students'))
        ->assertSessionHas('status', 'Class deleted. Student accounts and records were retained.');

    $this->assertDatabaseMissing('coordinator_classes', ['id' => $coordinatorClass->id]);
    $this->assertDatabaseMissing('class_user', [
        'class_id' => $coordinatorClass->id,
        'user_id' => $student->id,
    ]);
    $this->assertDatabaseMissing('coordinator_class_schedules', ['id' => $classSchedule->id]);
    $this->assertModelExists($student);
});

test('coordinators can create edit and remove recurring class schedules', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($coordinator, $student);
    $storeRoute = route('coordinator.classes.schedules.store', $coordinatorClass);
    $weekStart = now()->startOfWeek();

    $this->actingAs($coordinator)
        ->post($storeRoute, [
            'title' => 'Programming lab',
            'weekday' => 3,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'location' => 'Laboratory 2',
        ])
        ->assertRedirect(route('coordinator.classes.show', $coordinatorClass))
        ->assertSessionHas('status', 'Weekly class schedule saved.');

    $classSchedule = CoordinatorClassSchedule::query()->firstOrFail();
    $this->assertDatabaseHas('coordinator_class_schedules', [
        'coordinator_class_id' => $coordinatorClass->id,
        'title' => 'Programming lab',
        'weekday' => 3,
        'location' => 'Laboratory 2',
    ]);

    $this->actingAs($student)
        ->get(route('student.dashboard', ['week' => $weekStart->toDateString()]))
        ->assertOk()
        ->assertSee('Programming lab')
        ->assertSee('13:00–15:00')
        ->assertSee('Wednesday, '.$weekStart->copy()->addDays(2)->format('M j').' at 13:00')
        ->assertSee('Laboratory 2');

    $this->actingAs($coordinator)
        ->put(route('coordinator.classes.schedules.update', [$coordinatorClass, $classSchedule]), [
            'schedule_id' => $classSchedule->id,
            'title' => 'Updated programming lab',
            'weekday' => 5,
            'start_time' => '14:00',
            'end_time' => '16:00',
            'location' => 'Laboratory 4',
        ])
        ->assertRedirect(route('coordinator.classes.show', $coordinatorClass))
        ->assertSessionHas('status', 'Weekly class schedule updated.');

    $this->assertDatabaseHas('coordinator_class_schedules', [
        'id' => $classSchedule->id,
        'title' => 'Updated programming lab',
        'weekday' => 5,
        'location' => 'Laboratory 4',
    ]);

    $this->actingAs($coordinator)
        ->post($storeRoute, [
            'title' => 'Overlapping lab',
            'weekday' => 5,
            'start_time' => '15:00',
            'end_time' => '17:00',
        ])
        ->assertSessionHasErrors('start_time');

    $this->actingAs($coordinator)
        ->delete(route('coordinator.classes.schedules.destroy', [$coordinatorClass, $classSchedule]))
        ->assertRedirect(route('coordinator.classes.show', $coordinatorClass))
        ->assertSessionHas('status', 'Weekly class schedule removed.');

    $this->assertDatabaseMissing('coordinator_class_schedules', ['id' => $classSchedule->id]);
});

test('coordinators cannot manage schedules for another class and sessions require valid time ranges', function () {
    $owner = createInternLinkUser('coordinator');
    $otherCoordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($owner, $student);
    $classSchedule = $coordinatorClass->schedules()->create([
        'title' => 'Weekly seminar',
        'weekday' => 2,
        'start_time' => '09:00',
        'end_time' => '10:00',
    ]);
    $scheduleRoute = route('coordinator.classes.schedules.update', [$coordinatorClass, $classSchedule]);

    $this->actingAs($otherCoordinator)
        ->put($scheduleRoute, [])
        ->assertNotFound();

    $this->actingAs($otherCoordinator)
        ->delete(route('coordinator.classes.schedules.destroy', [$coordinatorClass, $classSchedule]))
        ->assertNotFound();

    $this->actingAs($owner)
        ->post(route('coordinator.classes.schedules.store', $coordinatorClass), [
            'title' => 'Invalid time session',
            'weekday' => 4,
            'start_time' => '14:00',
            'end_time' => '14:00',
        ])
        ->assertSessionHasErrors('end_time');

    $this->actingAs($student)
        ->post(route('coordinator.classes.schedules.store', $coordinatorClass), [
            'title' => 'Unauthorized session',
            'weekday' => 4,
            'start_time' => '14:00',
            'end_time' => '15:00',
        ])
        ->assertForbidden();

    expect(CoordinatorClassSchedule::count())->toBe(1);
    $this->assertModelExists($classSchedule);
});

test('coordinators cannot schedule sessions outside 6am to 8:59pm', function (
    string $startTime,
    string $endTime,
    array $invalidFields
) {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($coordinator, $student);

    $this->actingAs($coordinator)
        ->post(route('coordinator.classes.schedules.store', $coordinatorClass), [
            'title' => 'Night session',
            'weekday' => 4,
            'start_time' => $startTime,
            'end_time' => $endTime,
        ])
        ->assertSessionHasErrors(array_fill_keys(
            $invalidFields,
            'Session times must be between 6:00 AM and 8:59 PM.'
        ));

    expect(CoordinatorClassSchedule::count())->toBe(0);
})->with([
    'before 6am start' => ['05:59', '06:30', ['start_time']],
    'after 8:59pm start' => ['21:00', '21:30', ['start_time', 'end_time']],
    'before 6am end' => ['06:00', '05:59', ['end_time']],
    'after 8:59pm end' => ['20:00', '21:00', ['end_time']],
    'overnight session' => ['21:00', '05:59', ['start_time', 'end_time']],
]);

test('coordinators can schedule sessions at the allowed time boundaries', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($coordinator, $student);

    $this->actingAs($coordinator)
        ->post(route('coordinator.classes.schedules.store', $coordinatorClass), [
            'title' => 'Day session',
            'weekday' => 4,
            'start_time' => '06:00',
            'end_time' => '20:59',
        ])
        ->assertRedirect(route('coordinator.classes.show', $coordinatorClass))
        ->assertSessionHas('status', 'Weekly class schedule saved.');

    $this->assertDatabaseHas('coordinator_class_schedules', [
        'coordinator_class_id' => $coordinatorClass->id,
        'start_time' => '06:00',
        'end_time' => '20:59',
    ]);

    $this->actingAs($coordinator)
        ->get(route('coordinator.classes.show', $coordinatorClass))
        ->assertOk()
        ->assertSee('min="06:00"', false)
        ->assertSee('max="20:59"', false)
        ->assertSee('Session times must be between 6:00 AM and 8:59 PM.');
});

test('coordinators cannot add students from another class to an edited roster', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $coordinatorClass = createInternLinkClass($coordinator, $student);
    $otherStudent = createInternLinkUser('student', ['program_id' => $coordinatorClass->program_id]);
    createInternLinkClass($coordinator, $otherStudent);

    $this->actingAs($coordinator)
        ->put(route('coordinator.classes.update', $coordinatorClass), [
            'name' => 'Changed class',
            'student_ids' => [$otherStudent->id],
        ])
        ->assertSessionHasErrors('student_ids');

    expect($coordinatorClass->fresh()->name)->toBe($coordinatorClass->name)
        ->and($coordinatorClass->fresh()->students->modelKeys())->toBe([$student->id]);
});

test('coordinators cannot rename a class to an existing class name in the same program', function () {
    $coordinator = createInternLinkUser('coordinator');
    $firstStudent = createInternLinkUser('student');
    $firstClass = createInternLinkClass($coordinator, $firstStudent);
    $secondStudent = createInternLinkUser('student', ['program_id' => $firstClass->program_id]);
    $secondClass = createInternLinkClass($coordinator, $secondStudent);

    $this->actingAs($coordinator)
        ->put(route('coordinator.classes.update', $secondClass), [
            'name' => $firstClass->name,
            'student_ids' => [$secondStudent->id],
        ])
        ->assertSessionHasErrors('name');

    expect($secondClass->fresh()->name)->toBe($secondClass->name);
});

test('student can update profile without changing role or email', function () {
    $student = createInternLinkUser('student', [
        'department' => 'Existing legacy field',
        'section' => 'BSCS-4A',
    ]);

    $this->actingAs($student)->patch(route('profile.update'), [
        'name' => 'Updated Student',
        'program_id' => Program::query()->where('code', 'BSIT')->value('id'),
        'department' => 'Department submitted by student',
        'section' => 'BSCS-4A',
        'company_name' => 'Ignored Company',
        'role' => 'admin',
        'email' => 'changed@example.test',
    ])->assertRedirect(route('profile.edit'));

    expect($student->fresh()->only(['name', 'department', 'section', 'company_name', 'role', 'email']))
        ->toMatchArray([
            'name' => 'Updated Student',
            'department' => 'Existing legacy field',
            'section' => 'BSCS-4A',
            'company_name' => null,
            'role' => 'student',
            'email' => $student->email,
        ]);
});

test('student time logs are stored as pending and require a valid time range', function () {
    $student = createInternLinkUser('student');
    $coordinator = createInternLinkUser('coordinator');
    $supervisor = createInternLinkUser('supervisor');
    $placement = createInternLinkPlacement($student, $coordinator, $supervisor);

    $this->actingAs($student)->post(route('time-logs.store'), [
        'work_date' => now()->subDay()->toDateString(),
        'clock_in' => '08:00',
        'clock_out' => '16:30',
        'photo' => UploadedFile::fake()->image('worksite.jpg'),
    ])->assertRedirect(route('student.time-logs'));

    $log = TimeLog::firstOrFail();
    expect((float) $log->hours)->toBe(8.5)
        ->and($log->status)->toBe('pending')
        ->and($log->placement_id)->toBe($placement->id);

    $this->actingAs($student)->get(route('time-logs.evidence', $log))->assertOk();
    $this->actingAs($student)->get('/student/time-logs')->assertOk()->assertSee('Submit time log');
    $this->actingAs($supervisor)->get('/supervisor')->assertOk()->assertSee($student->name);

    $this->actingAs($student)->post(route('time-logs.store'), [
        'work_date' => now()->subDay()->toDateString(),
        'clock_in' => '16:00',
        'clock_out' => '08:00',
    ])->assertSessionHasErrors('clock_out');

    $this->actingAs($student)->post(route('time-logs.store'), [
        'work_date' => now()->subDay()->toDateString(),
        'clock_in' => '09:00',
        'clock_out' => '10:00',
    ])->assertSessionHasErrors('clock_in');
});

test('supervisor can review only a log in an assigned placement', function () {
    $student = createInternLinkUser('student');
    $coordinator = createInternLinkUser('coordinator');
    $supervisor = createInternLinkUser('supervisor');
    $otherSupervisor = createInternLinkUser('supervisor');
    $placement = createInternLinkPlacement($student, $coordinator, $supervisor);
    $log = TimeLog::create([
        'placement_id' => $placement->id,
        'student_id' => $student->id,
        'work_date' => now()->toDateString(),
        'clock_in' => '08:00',
        'clock_out' => '16:00',
        'hours' => 8,
        'status' => 'pending',
    ]);

    $this->actingAs($otherSupervisor)
        ->patch(route('time-logs.review', $log), ['status' => 'approved'])
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->patch(route('time-logs.review', $log), ['status' => 'returned', 'remarks' => 'Please correct the entry.'])
        ->assertRedirect(route('supervisor.approvals'));

    expect($log->fresh()->status)->toBe('returned')
        ->and($log->fresh()->remarks)->toBe('Please correct the entry.');
});

test('student documents and weekly journals persist for review', function () {
    Storage::fake('local');
    $student = createInternLinkUser('student');
    $coordinator = createInternLinkUser('coordinator');
    $supervisor = createInternLinkUser('supervisor');
    createInternLinkPlacement($student, $coordinator, $supervisor);

    $this->actingAs($student)->post(route('documents.store'), [
        'document_type' => 'Resume',
        'document' => UploadedFile::fake()->create('resume.pdf', 50, 'application/pdf'),
    ])->assertRedirect(route('student.documents'));

    expect(InternshipDocument::count())->toBe(1);
    $document = InternshipDocument::firstOrFail();
    Storage::disk('local')->assertExists($document->file_path);

    $this->actingAs($supervisor)->patch(route('documents.review', $document), [
        'status' => 'returned',
        'remarks' => 'Please upload a signed copy.',
    ])->assertRedirect('/supervisor');
    $this->actingAs($student)->get(route('documents.download', $document))->assertOk();

    $weekStart = now()->startOfWeek()->toDateString();
    $response = $this->actingAs($student)->post(route('journals.store'), [
        'week_start' => $weekStart,
        'content' => 'Worked on the assigned project.',
        'action' => 'submit',
    ]);

    $journal = WeeklyJournal::firstOrFail();
    $response->assertRedirect(route('student.journal', ['journal_id' => $journal->id]));
    expect($journal->status)->toBe('submitted');

    $this->actingAs($supervisor)->patch(route('journals.review', $journal), [
        'status' => 'returned',
        'remarks' => 'Please add more detail.',
    ])->assertRedirect('/supervisor');

    expect($journal->fresh()->status)->toBe('returned');

    $this->actingAs($student)
        ->get('/student/journal?journal_id='.$journal->id)
        ->assertOk()
        ->assertSee('Please add more detail.')
        ->assertSee('Edit');

    $this->actingAs($student)->post(route('journals.store'), [
        'week_start' => $weekStart,
        'content' => 'Added details about the work completed.',
        'action' => 'submit',
    ])->assertRedirect(route('student.journal', ['journal_id' => $journal->id]));

    expect($journal->fresh()->status)->toBe('submitted')
        ->and($journal->fresh()->content)->toBe('Added details about the work completed.');
});

test('students can attach a private picture to a weekly journal for review', function () {
    Storage::fake('local');
    $student = createInternLinkUser('student');
    $coordinator = createInternLinkUser('coordinator');
    $supervisor = createInternLinkUser('supervisor');
    $otherStudent = createInternLinkUser('student');
    createInternLinkPlacement($student, $coordinator, $supervisor);
    $weekStart = now()->startOfWeek()->toDateString();
    $picture = UploadedFile::fake()->image('weekly-note.jfif')->size(51200);

    $this->actingAs($student)
        ->get(route('student.journal'))
        ->assertOk()
        ->assertSee('name="picture"', false)
        ->assertSee('50 MB');

    $this->actingAs($student)->post(route('journals.store'), [
        'week_start' => $weekStart,
        'content' => 'Recorded the project milestones.',
        'action' => 'draft',
        'picture' => $picture,
    ])->assertRedirect();

    $journal = WeeklyJournal::firstOrFail();
    $picturePath = $journal->picture_path;
    Storage::disk('local')->assertExists($picturePath);

    $this->actingAs($student)
        ->get(route('student.journal', ['journal_id' => $journal->id]))
        ->assertOk()
        ->assertSee(route('journals.picture', $journal));

    $this->actingAs($student)->post(route('journals.store'), [
        'week_start' => $weekStart,
        'content' => 'Recorded the project milestones.',
        'action' => 'submit',
    ])->assertRedirect();

    expect($journal->fresh()->picture_path)->toBe($picturePath);

    $pictureUrl = route('journals.picture', $journal);
    $this->actingAs($supervisor)
        ->get($pictureUrl)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('Content-Disposition', 'inline');

    $this->actingAs($coordinator)
        ->get(route('coordinator.ojt-report'))
        ->assertOk()
        ->assertSee($pictureUrl);

    $this->actingAs($otherStudent)->get($pictureUrl)->assertForbidden();
});

test('weekly journal picture uploads reject nonimages and files larger than 50 MB', function () {
    Storage::fake('local');
    $student = createInternLinkUser('student');
    $weekStart = now()->startOfWeek()->toDateString();
    $journalData = [
        'week_start' => $weekStart,
        'content' => 'Weekly work summary.',
        'action' => 'draft',
    ];

    $this->actingAs($student)->post(route('journals.store'), [
        ...$journalData,
        'picture' => UploadedFile::fake()->create('not-a-picture.jpg', 10, 'text/plain'),
    ])->assertSessionHasErrors('picture');

    $this->actingAs($student)->post(route('journals.store'), [
        ...$journalData,
        'picture' => UploadedFile::fake()->image('too-large.png')->size(51201),
    ])->assertSessionHasErrors('picture');

    $this->assertDatabaseCount('weekly_journals', 0);
    Storage::disk('local')->assertDirectoryEmpty('weekly-journal-pictures/'.$student->id);
});

test('authorized document reviewers can preview safe files and separately download them', function () {
    Storage::fake('local');
    $student = createInternLinkUser('student');
    $coordinator = createInternLinkUser('coordinator');
    $supervisor = createInternLinkUser('supervisor');
    $otherStudent = createInternLinkUser('student');
    createInternLinkPlacement($student, $coordinator, $supervisor);

    $this->actingAs($student)->post(route('documents.store'), [
        'document_type' => 'Resume',
        'document' => UploadedFile::fake()->createWithContent('resume.pdf', "%PDF-1.4\n%%EOF"),
    ])->assertRedirect(route('student.documents'));

    $document = InternshipDocument::firstOrFail();

    $this->actingAs($coordinator)
        ->get(route('coordinator.document-review'))
        ->assertOk()
        ->assertSee(route('documents.preview', $document))
        ->assertSee(route('documents.download', $document))
        ->assertSee('Preview')
        ->assertSee('Download');

    $this->actingAs($supervisor)
        ->get(route('documents.preview', $document))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline')
        ->assertHeader('Content-Security-Policy', 'sandbox')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->actingAs($supervisor)
        ->get(route('documents.download', $document))
        ->assertDownload('resume.pdf');

    $this->actingAs($otherStudent)
        ->get(route('documents.preview', $document))
        ->assertForbidden();
});

test('document previews reject Word documents', function () {
    Storage::fake('local');
    $student = createInternLinkUser('student');
    $coordinator = createInternLinkUser('coordinator');
    $supervisor = createInternLinkUser('supervisor');
    createInternLinkPlacement($student, $coordinator, $supervisor);
    $path = 'internship-documents/'.$student->id.'/resume.docx';
    Storage::disk('local')->put($path, 'not a previewable file');
    $document = InternshipDocument::create([
        'student_id' => $student->id,
        'document_type' => 'Resume',
        'original_name' => 'resume.docx',
        'file_path' => $path,
        'status' => 'pending',
    ]);

    $this->actingAs($coordinator)
        ->get(route('documents.preview', $document))
        ->assertUnsupportedMediaType();
});

test('document previews reject files with an unsupported content type', function () {
    Storage::fake('local');
    $student = createInternLinkUser('student');
    $coordinator = createInternLinkUser('coordinator');
    $supervisor = createInternLinkUser('supervisor');
    createInternLinkPlacement($student, $coordinator, $supervisor);
    $path = 'internship-documents/'.$student->id.'/resume.pdf';
    Storage::disk('local')->put($path, 'not a PDF file');
    $document = InternshipDocument::create([
        'student_id' => $student->id,
        'document_type' => 'Resume',
        'original_name' => 'resume.pdf',
        'file_path' => $path,
        'status' => 'pending',
    ]);

    $this->actingAs($coordinator)
        ->get(route('documents.preview', $document))
        ->assertUnsupportedMediaType();
});

test('coordinators can assign students and supervisors only to their own placements', function () {
    $coordinator = createInternLinkUser('coordinator');
    $otherCoordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    createInternLinkClass($coordinator, $student);
    $supervisor = createInternLinkUser('supervisor', [
        'company_name' => 'Northwind Labs',
        'department' => 'Product Engineering',
    ]);

    $this->actingAs($coordinator)->post(route('placements.store'), [
        'student_id' => $student->id,
        'supervisor_id' => $supervisor->id,
        'required_hours' => 320,
    ])->assertRedirect(route('coordinator.required-hours'));

    $placement = Placement::firstOrFail();
    expect($placement->company_name)->toBe('Northwind Labs')
        ->and($placement->company_department)->toBe('Product Engineering')
        ->and($placement->required_hours)->toBe(320);

    $this->actingAs($otherCoordinator)->post(route('placements.store'), [
        'student_id' => $student->id,
        'supervisor_id' => $supervisor->id,
        'required_hours' => 300,
    ])->assertSessionHasErrors('student_id');

    $admin = createInternLinkUser('admin');
    $anotherStudent = createInternLinkUser('student');
    createInternLinkClass($coordinator, $anotherStudent);
    $this->actingAs($admin)->post(route('placements.store'), [
        'student_id' => $anotherStudent->id,
        'supervisor_id' => $supervisor->id,
        'coordinator_id' => $coordinator->id,
        'required_hours' => 300,
    ])->assertRedirect('/admin');

    expect(Placement::where('student_id', $anotherStudent->id)->value('coordinator_id'))->toBe($coordinator->id);
});

test('messages connect classmates and coordinators before deployment', function () {
    $student = createInternLinkUser('student', ['name' => 'Assigned Student']);
    $coordinator = createInternLinkUser('coordinator', ['name' => 'Class Coordinator']);
    $classmate = createInternLinkUser('student', ['name' => 'Classmate Contact']);
    $unrelatedStudent = createInternLinkUser('student', ['name' => 'Unrelated Student']);
    $supervisor = createInternLinkUser('supervisor', ['name' => 'Deployment Supervisor']);
    $coordinatorClass = createInternLinkClass($coordinator, $student);
    $classmate->update(['program_id' => $coordinatorClass->program_id]);
    $coordinatorClass->students()->attach($classmate->id);

    $this->actingAs($student)
        ->get(route('student.messages'))
        ->assertOk()
        ->assertSee($coordinator->name)
        ->assertSee($classmate->name)
        ->assertDontSee($unrelatedStudent->name)
        ->assertDontSee($supervisor->name);

    $this->actingAs($student)
        ->get(route('student.messages', ['contact_search' => 'Classmate Contact']))
        ->assertOk()
        ->assertSee($classmate->name)
        ->assertDontSee($coordinator->name)
        ->assertDontSee($unrelatedStudent->name);

    $this->actingAs($student)
        ->get(route('student.messages', ['contact_search' => 'coordinator']))
        ->assertOk()
        ->assertSee($coordinator->name)
        ->assertDontSee($classmate->name);

    $this->actingAs($student)
        ->get(route('student.messages', ['contact_search' => 'Unknown Contact']))
        ->assertOk()
        ->assertSee('No contacts match your search.')
        ->assertSee('Clear search');

    $this->actingAs($coordinator)
        ->get(route('coordinator.messages', ['contact_search' => 'Assigned Student']))
        ->assertOk()
        ->assertSee($student->name)
        ->assertDontSee($classmate->name)
        ->assertDontSee($unrelatedStudent->name);

    $this->actingAs($student)->post(route('messages.store'), [
        'recipient_id' => $coordinator->id,
        'body' => 'Hello, coordinator.',
    ])->assertRedirect(route('student.messages', ['contact' => $coordinator->id]));

    $this->actingAs($coordinator)->post(route('messages.store'), [
        'recipient_id' => $student->id,
        'body' => 'Hello, student.',
    ])->assertRedirect(route('coordinator.messages', ['contact' => $student->id]));

    $this->actingAs($student)->post(route('messages.store'), [
        'recipient_id' => $classmate->id,
        'body' => 'Hello, classmate.',
    ])->assertRedirect(route('student.messages', ['contact' => $classmate->id]));

    $this->actingAs($classmate)->post(route('messages.store'), [
        'recipient_id' => $student->id,
        'body' => 'Hello back.',
    ])->assertRedirect(route('student.messages', ['contact' => $student->id]));

    $this->actingAs($student)->post(route('messages.store'), [
        'recipient_id' => $unrelatedStudent->id,
        'body' => 'This message should not be sent.',
    ])->assertForbidden();

    $this->actingAs($student)->post(route('messages.store'), [
        'recipient_id' => $supervisor->id,
        'body' => 'This message is too early.',
    ])->assertForbidden();

    expect(Message::count())->toBe(4);
});

test('supervisors become searchable and messageable only after deployment', function () {
    $student = createInternLinkUser('student', ['name' => 'Deployed Student']);
    $coordinator = createInternLinkUser('coordinator', ['name' => 'Placement Coordinator']);
    $supervisor = createInternLinkUser('supervisor', ['name' => 'Assigned Supervisor']);
    $unassignedSupervisor = createInternLinkUser('supervisor', ['name' => 'Unassigned Supervisor']);
    createInternLinkClass($coordinator, $student);
    createInternLinkPlacement($student, $coordinator, $supervisor);

    $this->actingAs($student)
        ->get(route('student.messages', ['contact_search' => 'Assigned Supervisor']))
        ->assertOk()
        ->assertSee($supervisor->name)
        ->assertDontSee($unassignedSupervisor->name);

    $this->actingAs($coordinator)
        ->get(route('coordinator.messages'))
        ->assertOk()
        ->assertSee($supervisor->name);

    $this->actingAs($supervisor)
        ->get(route('supervisor.messages'))
        ->assertOk()
        ->assertSee($student->name)
        ->assertSee($coordinator->name);

    $this->actingAs($student)->post(route('messages.store'), [
        'recipient_id' => $supervisor->id,
        'body' => 'Deployment is active.',
    ])->assertRedirect(route('student.messages', ['contact' => $supervisor->id]));

    $this->actingAs($supervisor)->post(route('messages.store'), [
        'recipient_id' => $student->id,
        'body' => 'I can reach you now.',
    ])->assertRedirect(route('supervisor.messages', ['contact' => $student->id]));

    $this->actingAs($coordinator)->post(route('messages.store'), [
        'recipient_id' => $supervisor->id,
        'body' => 'The placement is active.',
    ])->assertRedirect(route('coordinator.messages', ['contact' => $supervisor->id]));

    $this->actingAs($supervisor)->post(route('messages.store'), [
        'recipient_id' => $unassignedSupervisor->id,
        'body' => 'This contact is not assigned.',
    ])->assertForbidden();

    expect(Message::count())->toBe(3);
});

test('the chat inbox keeps unread counts and marks messages read only when that conversation is opened', function () {
    $coordinator = createInternLinkUser('coordinator', ['name' => 'Message Coordinator']);
    $student = createInternLinkUser('student', ['name' => 'Message Student']);
    $classmate = createInternLinkUser('student', ['name' => 'Classmate Contact']);
    $coordinatorClass = createInternLinkClass($coordinator, $student);
    $classmate->update(['program_id' => $coordinatorClass->program_id]);
    $coordinatorClass->students()->attach($classmate->id);

    $receivedMessage = Message::create([
        'sender_id' => $coordinator->id,
        'recipient_id' => $student->id,
        'body' => 'Coordinator message to read.',
    ]);
    Message::create([
        'sender_id' => $student->id,
        'recipient_id' => $coordinator->id,
        'body' => 'Already read by the coordinator.',
        'read_at' => now(),
    ]);
    Message::create([
        'sender_id' => $classmate->id,
        'recipient_id' => $student->id,
        'body' => 'Unread classmate message.',
    ]);

    $this->actingAs($student)->get(route('student.dashboard'))->assertOk();
    expect($receivedMessage->fresh()->read_at)->toBeNull();

    $this->actingAs($student)
        ->get(route('student.messages', ['contact' => $coordinator->id]))
        ->assertOk()
        ->assertSee('Chats')
        ->assertSee('Classmate Contact')
        ->assertSee('Unread classmate message.')
        ->assertSee('Read')
        ->assertSee('aria-label="1 unread messages"', false);

    expect($receivedMessage->fresh()->read_at)->not->toBeNull();
});

test('messages support private safe attachments and enforce participant-only downloads', function () {
    Storage::fake('local');
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $outsider = createInternLinkUser('student');
    createInternLinkClass($coordinator, $student);

    $this->actingAs($student)->post(route('messages.store'), [
        'recipient_id' => $coordinator->id,
        'body' => 'Please review this weekly plan.',
        'attachment' => UploadedFile::fake()->create('weekly-plan.pdf', 24, 'application/pdf'),
    ])->assertRedirect(route('student.messages', ['contact' => $coordinator->id]));

    $message = Message::firstOrFail();
    expect($message->attachment_name)->toBe('weekly-plan.pdf')
        ->and($message->attachment_mime)->toBe('application/pdf');
    Storage::disk('local')->assertExists($message->attachment_path);

    $this->actingAs($coordinator)
        ->get(route('messages.attachment', $message))
        ->assertDownload('weekly-plan.pdf');

    $this->actingAs($outsider)
        ->get(route('messages.attachment', $message))
        ->assertForbidden();

    $this->actingAs($student)->post(route('messages.store'), [
        'recipient_id' => $coordinator->id,
        'body' => 'This executable must be rejected.',
        'attachment' => UploadedFile::fake()->create('payload.exe', 1, 'application/x-msdownload'),
    ])->assertSessionHasErrors('attachment');

    $this->actingAs($student)->post(route('messages.store'), [
        'recipient_id' => $coordinator->id,
        'body' => 'This file exceeds the chat upload limit.',
        'attachment' => UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf'),
    ])->assertSessionHasErrors('attachment');

    expect(Message::count())->toBe(1);
});

test('message reactions toggle per user and reject unauthorized or unsupported reactions', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    $outsider = createInternLinkUser('student');
    createInternLinkClass($coordinator, $student);
    $message = Message::create([
        'sender_id' => $student->id,
        'recipient_id' => $coordinator->id,
        'body' => 'Thanks for the update.',
    ]);
    $reaction = fn () => $message->reactions()->wherePivot('emoji', '❤️')->count();

    $this->actingAs($coordinator)
        ->post(route('messages.reactions.toggle', $message), ['emoji' => '❤️'])
        ->assertRedirect();

    expect($reaction())->toBe(1);

    $this->actingAs($coordinator)
        ->get(route('coordinator.messages', ['contact' => $student->id]))
        ->assertOk()
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('❤️ <span>1</span>', false);

    $this->actingAs($coordinator)
        ->post(route('messages.reactions.toggle', $message), ['emoji' => '❤️'])
        ->assertRedirect();

    expect($reaction())->toBe(0);

    $this->actingAs($outsider)
        ->post(route('messages.reactions.toggle', $message), ['emoji' => '👏'])
        ->assertForbidden();

    $this->actingAs($student)
        ->post(route('messages.reactions.toggle', $message), ['emoji' => '<script>'])
        ->assertSessionHasErrors('emoji');
});

test('message presence endpoint marks users online for their eligible contacts', function () {
    $coordinator = createInternLinkUser('coordinator');
    $student = createInternLinkUser('student');
    createInternLinkClass($coordinator, $student);
    $coordinator->forceFill(['last_seen_at' => now()->subMinutes(6)])->save();

    $this->actingAs($student)
        ->get(route('student.messages', ['contact' => $coordinator->id]))
        ->assertOk()
        ->assertSee('Offline');

    $this->actingAs($coordinator)
        ->post(route('messages.presence'))
        ->assertNoContent();

    expect($coordinator->fresh()->last_seen_at)->not->toBeNull();

    $this->actingAs($student)
        ->get(route('student.messages', ['contact' => $coordinator->id]))
        ->assertOk()
        ->assertSee('Online');
});

test('the demo seeder creates accounts and a persisted placement workflow', function () {
    $this->seed(InternLinkUserSeeder::class);

    expect(User::where('role', 'student')->count())->toBe(1)
        ->and(Placement::count())->toBe(1)
        ->and(CoordinatorClass::count())->toBe(1)
        ->and(TimeLog::count())->toBe(1)
        ->and(WeeklyJournal::count())->toBe(1);

    TimeLog::firstOrFail()->update(['status' => 'approved']);
    WeeklyJournal::firstOrFail()->update(['status' => 'submitted']);
    $student = User::where('email', 'student@internlink.test')->firstOrFail();
    $student->update(['password' => Hash::make('custom-password')]);
    $this->seed(InternLinkUserSeeder::class);

    expect(TimeLog::count())->toBe(1)
        ->and(TimeLog::firstOrFail()->status)->toBe('approved')
        ->and(WeeklyJournal::count())->toBe(1)
        ->and(WeeklyJournal::firstOrFail()->status)->toBe('submitted')
        ->and(Hash::check('custom-password', $student->fresh()->password))->toBeTrue();
});
