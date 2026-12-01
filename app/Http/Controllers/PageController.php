<?php

namespace App\Http\Controllers;

use App\Models\CoordinatorClass;
use App\Models\InternshipDocument;
use App\Models\Message;
use App\Models\Placement;
use App\Models\Program;
use App\Models\TimeLog;
use App\Models\User;
use App\Models\WeeklyJournal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    public function student()
    {
        $user = $this->authorizeRole('student');
        $placement = $user->placement()->with(['coordinator', 'supervisor'])->first();

        $view = match (request()->route()?->getName()) {
            'student.time-logs' => 'internlink.student-time-logs',
            'student.journal' => 'internlink.student-journal',
            'student.documents' => 'internlink.student-documents',
            'student.messages' => 'internlink.student-messages',
            default => 'internlink.student',
        };

        $viewData = [
            'user' => $user,
            'placement' => $placement,
            'program' => $user->program,
            'enrolledClass' => $user->classes()
                ->with(['program', 'schedules' => fn ($query) => $query
                    ->orderBy('weekday')
                    ->orderBy('start_time')])
                ->first(),
            'timeLogs' => $user->timeLogs()->latest('work_date')->get(),
            'approvedHours' => $user->timeLogs()->where('status', 'approved')->sum('hours'),
            'documents' => $user->internshipDocuments()->latest()->get(),
            'journals' => $user->weeklyJournals()->latest('week_start')->get(),
            'journal' => $this->studentJournal($user),
            ...$this->messageData($user),
        ];

        if ($view === 'internlink.student') {
            $weekValidator = validator(
                ['week' => request()->query('week')],
                ['week' => ['nullable', 'date_format:Y-m-d']]
            );
            abort_if($weekValidator->fails(), 422, 'The schedule week must use YYYY-MM-DD format.');
            $weekData = $weekValidator->validated();
            $today = now();
            $currentWeekStart = $today->copy()->startOfWeek();
            $scheduleWeekStart = isset($weekData['week'])
                ? Carbon::parse($weekData['week'])->startOfWeek()
                : $currentWeekStart->copy();
            $scheduleWeekEnd = $scheduleWeekStart->copy()->addDays(6);
            $calendarStartHour = 8;
            $calendarEndHour = 21;
            $scheduleNotes = $user->scheduleNotes()
                ->whereDate('scheduled_for', '>=', $scheduleWeekStart->toDateString())
                ->whereDate('scheduled_for', '<=', $scheduleWeekEnd->toDateString())
                ->get();

            foreach ($viewData['enrolledClass']?->schedules ?? collect() as $classSchedule) {
                $calendarStartHour = min($calendarStartHour, (int) substr($classSchedule->start_time, 0, 2));
                $classEndHour = (int) substr($classSchedule->end_time, 0, 2);

                if ((int) substr($classSchedule->end_time, 3, 2) > 0) {
                    $classEndHour++;
                }

                $calendarEndHour = max($calendarEndHour, min(24, $classEndHour));
            }

            foreach ($scheduleNotes as $scheduleNote) {
                if ($scheduleNote->scheduled_time === 'all-day') {
                    continue;
                }

                $noteHour = (int) substr($scheduleNote->scheduled_time, 0, 2);
                $calendarStartHour = min($calendarStartHour, $noteHour);
                $calendarEndHour = max($calendarEndHour, $noteHour + 1);
            }

            $viewData += [
                'today' => $today,
                'currentWeekStart' => $currentWeekStart,
                'scheduleWeekStart' => $scheduleWeekStart,
                'scheduleWeekEnd' => $scheduleWeekEnd,
                'calendarHours' => range($calendarStartHour, max($calendarStartHour + 1, $calendarEndHour) - 1),
                'scheduleNotes' => $scheduleNotes->keyBy(
                    fn ($note) => $note->scheduled_for->toDateString().'|'.$note->scheduled_time
                ),
            ];
        }

        return view($view, $viewData);
    }

    public function coordinator()
    {
        $user = $this->authorizeRole('coordinator');
        $programIds = $user->programs()->pluck('programs.id');
        $documents = InternshipDocument::query()
            ->whereNull('placement_id')
            ->orWhereHas('placement', fn ($query) => $query->where('coordinator_id', $user->id))
            ->with('student')
            ->latest()
            ->get();
        $today = Carbon::today();
        $documentsByDate = $documents->groupBy(
            fn (InternshipDocument $document) => $document->created_at->toDateString()
        );
        $documentActivity = collect(range(6, 0))
            ->map(function (int $daysAgo) use ($today, $documentsByDate): array {
                $date = $today->copy()->subDays($daysAgo);
                $count = $documentsByDate->get($date->toDateString(), collect())->count();

                return [
                    'date' => $date,
                    'count' => $count,
                    'is_today' => $daysAgo === 0,
                    'aria_label' => sprintf(
                        '%s: %d %s received',
                        $date->format('l, F j, Y'),
                        $count,
                        $count === 1 ? 'document' : 'documents'
                    ),
                ];
            });

        $view = match (request()->route()?->getName()) {
            'coordinator.students' => 'internlink.coordinator-students',
            'coordinator.required-hours' => 'internlink.coordinator-required-hours',
            'coordinator.document-review' => 'internlink.coordinator-document-review',
            'coordinator.ojt-report' => 'internlink.coordinator-ojt-report',
            'coordinator.messages' => 'internlink.coordinator-messages',
            default => 'internlink.coordinator',
        };

        return view($view, [
            'user' => $user,
            'students' => User::query()
                ->where('role', 'student')
                ->whereIn('program_id', $programIds)
                ->orderBy('name')
                ->with(['program', 'classes', 'placement.supervisor'])
                ->get(['id', 'name', 'email', 'department', 'section', 'program_id']),
            'assignableStudents' => User::query()
                ->where('role', 'student')
                ->whereIn('program_id', $programIds)
                ->whereHas('classes', fn ($query) => $query->where('coordinator_id', $user->id))
                ->where(function ($query) use ($user) {
                    $query->whereDoesntHave('placement')
                        ->orWhereHas('placement', fn ($placement) => $placement->where('coordinator_id', $user->id));
                })
                ->orderBy('name')
                ->with('program')
                ->get(),
            'classCandidates' => User::query()
                ->where('role', 'student')
                ->whereIn('program_id', $programIds)
                ->whereDoesntHave('classes')
                ->where(function ($query) use ($user) {
                    $query->whereDoesntHave('placement')
                        ->orWhereHas('placement', fn ($placement) => $placement->where('coordinator_id', $user->id));
                })
                ->with('program')
                ->orderBy('name')
                ->get(),
            'supervisors' => User::query()
                ->where('role', 'supervisor')
                ->whereNotNull('company_name')
                ->whereNotNull('department')
                ->orderBy('company_name')
                ->orderBy('department')
                ->orderBy('name')
                ->get(),
            'programs' => $user->programs()->orderBy('programs.sort_order')->get(),
            'classes' => $user->coordinatorClasses()
                ->with(['program', 'students.program'])
                ->orderBy('name')
                ->get(),
            'placements' => Placement::query()
                ->where('coordinator_id', $user->id)
                ->with(['student', 'supervisor'])
                ->latest()
                ->get(),
            'documents' => $documents,
            'documentActivity' => $documentActivity,
            'journals' => WeeklyJournal::query()
                ->whereNull('placement_id')
                ->orWhereHas('placement', fn ($query) => $query->where('coordinator_id', $user->id))
                ->with('student')
                ->latest('week_start')
                ->get(),
            'timeLogs' => TimeLog::query()
                ->whereHas('placement', fn ($query) => $query->where('coordinator_id', $user->id))
                ->with('student')
                ->latest('work_date')
                ->get(),
            ...$this->messageData($user),
        ]);
    }

    public function showCoordinatorClass(CoordinatorClass $coordinatorClass)
    {
        $user = $this->authorizeRole('coordinator');
        $coordinatorClass = $user->coordinatorClasses()
            ->with([
                'program',
                'students.placement.supervisor',
                'schedules' => fn ($query) => $query
                    ->orderBy('weekday')
                    ->orderBy('start_time'),
            ])
            ->findOrFail($coordinatorClass->getKey());
        $classCandidates = User::query()
            ->where('role', 'student')
            ->where('program_id', $coordinatorClass->program_id)
            ->whereDoesntHave('classes')
            ->where(function ($query) use ($user) {
                $query->whereDoesntHave('placement')
                    ->orWhereHas('placement', fn ($placement) => $placement->where('coordinator_id', $user->id));
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'program_id']);

        return view('internlink.coordinator-class', [
            'user' => $user,
            'coordinatorClass' => $coordinatorClass,
            'classCandidates' => $classCandidates,
        ]);
    }

    public function editCoordinatorClass(CoordinatorClass $coordinatorClass)
    {
        $user = $this->authorizeRole('coordinator');
        $coordinatorClass = $user->coordinatorClasses()
            ->with(['program', 'students'])
            ->findOrFail($coordinatorClass->getKey());
        $classCandidates = User::query()
            ->where('role', 'student')
            ->where('program_id', $coordinatorClass->program_id)
            ->where(function ($query) use ($coordinatorClass) {
                $query->whereDoesntHave('classes')
                    ->orWhereHas('classes', fn ($classes) => $classes->whereKey($coordinatorClass->id));
            })
            ->where(function ($query) use ($user) {
                $query->whereDoesntHave('placement')
                    ->orWhereHas('placement', fn ($placement) => $placement->where('coordinator_id', $user->id));
            })
            ->orderBy('name')
            ->get(['id', 'name', 'program_id']);

        return view('internlink.coordinator-class-edit', [
            'user' => $user,
            'coordinatorClass' => $coordinatorClass,
            'classCandidates' => $classCandidates,
        ]);
    }

    public function supervisor()
    {
        $user = $this->authorizeRole('supervisor');

        $view = match (request()->route()?->getName()) {
            'supervisor.approvals' => 'internlink.supervisor-approvals',
            'supervisor.company' => 'internlink.supervisor-company',
            'supervisor.messages' => 'internlink.supervisor-messages',
            default => 'internlink.supervisor',
        };

        return view($view, [
            'user' => $user,
            'placements' => $user->supervisedPlacements()
                ->with(['student', 'coordinator', 'timeLogs', 'documents', 'journals'])
                ->latest()
                ->get(),
            'documents' => InternshipDocument::query()
                ->whereHas('placement', fn ($query) => $query->where('supervisor_id', $user->id))
                ->with('student')
                ->latest()
                ->get(),
            'journals' => WeeklyJournal::query()
                ->whereHas('placement', fn ($query) => $query->where('supervisor_id', $user->id))
                ->with('student')
                ->latest('week_start')
                ->get(),
            ...$this->messageData($user),
        ]);
    }

    public function admin()
    {
        $user = $this->authorizeRole('admin');

        return view('internlink.admin', [
            'user' => $user,
            'users' => User::query()
                ->orderBy('role')
                ->orderBy('name')
                ->with(['program', 'programs', 'classes'])
                ->get(['id', 'name', 'email', 'role', 'department', 'section', 'company_name']),
            'students' => User::query()
                ->where('role', 'student')
                ->whereHas('classes')
                ->with(['program', 'classes'])
                ->orderBy('name')
                ->get(),
            'coordinators' => User::query()->where('role', 'coordinator')->orderBy('name')->get(),
            'supervisors' => User::query()->where('role', 'supervisor')->whereNotNull('company_name')->whereNotNull('department')->orderBy('company_name')->orderBy('department')->get(),
            'placements' => Placement::query()->with(['student', 'supervisor', 'coordinator'])->latest()->get(),
            'timeLogs' => TimeLog::query()->with(['student', 'placement'])->latest('work_date')->get(),
            'documents' => InternshipDocument::query()->with(['student', 'placement'])->latest()->get(),
            'journals' => WeeklyJournal::query()->with(['student', 'placement'])->latest('week_start')->get(),
            ...$this->messageData($user),
        ]);
    }

    public function editProfile()
    {
        $user = Auth::user();

        return view('internlink.profile', [
            'user' => $user,
            'programs' => in_array($user->role, ['student', 'coordinator'], true)
                ? Program::query()->orderBy('sort_order')->get()
                : collect(),
            'selectedProgramIds' => $user->role === 'coordinator'
                ? $user->programs()->pluck('programs.id')->all()
                : [],
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $rules = [
            'name' => ['required', 'string', 'max:255'],
        ];

        if ($user->role === 'student') {
            $rules['program_id'] = ['required', 'integer', 'exists:programs,id'];
        } elseif ($user->role === 'supervisor') {
            $rules['department'] = ['required', 'string', 'max:100'];
            $rules['company_name'] = ['required', 'string', 'max:255'];
        } elseif ($user->role === 'coordinator') {
            $rules['program_ids'] = ['required', 'array', 'min:1'];
            $rules['program_ids.*'] = ['required', 'integer', 'distinct:strict', 'exists:programs,id'];
        }

        $data = $request->validate($rules);

        if (
            $user->role === 'student'
            && $user->classes()->exists()
            && (int) $data['program_id'] !== $user->program_id
        ) {
            return back()
                ->withErrors(['program_id' => 'Your program cannot be changed after you have joined a class.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        if ($user->role === 'coordinator') {
            $classProgramIds = $user->coordinatorClasses()->distinct()->pluck('program_id')->all();
            if (array_diff($classProgramIds, $data['program_ids']) !== []) {
                return back()
                    ->withErrors(['program_ids' => 'Programs with existing classes cannot be removed from your coordination list.'])
                    ->withInput($request->except(['password', 'password_confirmation']));
            }
        }

        DB::transaction(function () use ($user, $data): void {
            $user->fill([
                'name' => $data['name'],
                'department' => $data['department'] ?? $user->department,
                'company_name' => $data['company_name'] ?? $user->company_name,
                'program_id' => $data['program_id'] ?? $user->program_id,
            ])->save();

            if ($user->role === 'coordinator') {
                $user->programs()->sync($data['program_ids']);
            }
        });

        return redirect()->route('profile.edit')->with('status', 'Profile updated.');
    }

    private function show(string $role)
    {
        $user = $this->authorizeRole($role);

        return view("internlink.$role", ['user' => $user]);
    }

    private function authorizeRole(string $role): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->role === $role, 403);

        return $user;
    }

    private function messageData(User $user): array
    {
        $contacts = $user->messageContacts();
        $hasMessageContacts = $contacts->isNotEmpty();
        $validatedSearch = validator(
            ['contact_search' => request()->query('contact_search')],
            ['contact_search' => ['nullable', 'string', 'max:100']]
        )->validate();
        $contactSearch = trim($validatedSearch['contact_search'] ?? '');

        if ($contactSearch !== '') {
            $contacts = $contacts
                ->filter(fn (User $contact) => mb_stripos($contact->name, $contactSearch) !== false
                    || mb_stripos($contact->role, $contactSearch) !== false)
                ->values();
        }

        $validatedFilter = validator(
            ['filter' => request()->query('filter')],
            ['filter' => ['nullable', 'in:all,unread']]
        )->validate();
        $filter = $validatedFilter['filter'] ?? 'all';
        $messageSummaries = $this->messageSummaries($user, $contacts);

        if ($filter === 'unread') {
            $contacts = $contacts
                ->filter(fn (User $contact) => $messageSummaries[$contact->id]['unread_count'] > 0)
                ->values();
        }

        $contact = $contacts->firstWhere('id', (int) request('contact')) ?? $contacts->first();
        $markAsRead = request()->routeIs('student.messages', 'coordinator.messages', 'supervisor.messages')
            || request()->is('admin');
        $messages = $this->conversation($user, $contact, $markAsRead);

        if ($markAsRead) {
            $messageSummaries = $this->messageSummaries($user, $contacts);
        }

        return [
            'contacts' => $contacts,
            'hasMessageContacts' => $hasMessageContacts,
            'contactSearch' => $contactSearch,
            'messageFilter' => $filter,
            'messageSummaries' => $messageSummaries,
            'activeContact' => $contact,
            'messages' => $messages,
            'gmailConnection' => $user->role === 'supervisor' ? $user->gmailConnection : null,
        ];
    }

    /**
     * @param  Collection<int, User>  $contacts
     * @return array<int, array{last_message: string, last_message_at: ?Carbon, unread_count: int}>
     */
    private function messageSummaries(User $user, Collection $contacts): array
    {
        $contactIds = $contacts->modelKeys();

        if ($contactIds === []) {
            return [];
        }

        $messagesByContact = Message::query()
            ->where(function ($query) use ($user, $contactIds) {
                $query->where('sender_id', $user->id)->whereIn('recipient_id', $contactIds);
            })
            ->orWhere(function ($query) use ($user, $contactIds) {
                $query->where('recipient_id', $user->id)->whereIn('sender_id', $contactIds);
            })
            ->latest('created_at')
            ->get()
            ->groupBy(fn (Message $message) => $message->sender_id === $user->id
                ? $message->recipient_id
                : $message->sender_id);

        $summaries = [];

        foreach ($contacts as $contact) {
            $threadMessages = $messagesByContact->get($contact->id, collect());
            $lastMessage = $threadMessages->first();

            $summaries[$contact->id] = [
                'last_message' => $lastMessage
                    ? ($lastMessage->body ?: 'Attachment: '.$lastMessage->attachment_name)
                    : 'Start a conversation',
                'last_message_at' => $lastMessage?->created_at,
                'unread_count' => $threadMessages
                    ->where('recipient_id', $user->id)
                    ->whereNull('read_at')
                    ->count(),
            ];
        }

        return $summaries;
    }

    private function studentJournal(User $user): ?WeeklyJournal
    {
        $journalId = request()->integer('journal_id');

        if ($journalId > 0) {
            $journal = $user->weeklyJournals()->whereKey($journalId)->first();

            if ($journal) {
                return $journal;
            }
        }

        return $user->weeklyJournals()->whereDate('week_start', now()->startOfWeek()->toDateString())->first();
    }

    private function conversation(User $user, ?User $contact, bool $markAsRead)
    {
        if (! $contact) {
            return collect();
        }

        if ($markAsRead) {
            Message::query()
                ->where('sender_id', $contact->id)
                ->where('recipient_id', $user->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        return Message::query()
            ->where(function ($query) use ($user, $contact) {
                $query->where('sender_id', $user->id)->where('recipient_id', $contact->id);
            })
            ->orWhere(function ($query) use ($user, $contact) {
                $query->where('sender_id', $contact->id)->where('recipient_id', $user->id);
            })
            ->with(['sender', 'recipient', 'reactions'])
            ->oldest()
            ->get();
    }
}
