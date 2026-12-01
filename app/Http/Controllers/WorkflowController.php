<?php

namespace App\Http\Controllers;

use App\Models\CoordinatorClass;
use App\Models\CoordinatorClassSchedule;
use App\Models\InternshipDocument;
use App\Models\Message;
use App\Models\Placement;
use App\Models\TimeLog;
use App\Models\User;
use App\Models\WeeklyJournal;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class WorkflowController extends Controller
{
    public function storeCoordinatorClass(Request $request)
    {
        $coordinator = $this->requireRole($request, ['coordinator']);
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('coordinator_classes', 'name')
                    ->where(fn ($query) => $query
                        ->where('coordinator_id', $coordinator->id)
                        ->where('program_id', $request->input('program_id'))),
            ],
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct:strict', 'exists:users,id'],
        ]);

        $program = $coordinator->programs()->whereKey($data['program_id'])->first();
        abort_unless($program, 403, 'You are not assigned to coordinate this program.');

        $studentIds = array_map('intval', $data['student_ids']);
        $eligibleStudentIds = User::query()
            ->whereIn('id', $studentIds)
            ->where('role', 'student')
            ->where('program_id', $program->id)
            ->whereDoesntHave('classes')
            ->where(function ($query) use ($coordinator) {
                $query->whereDoesntHave('placement')
                    ->orWhereHas('placement', fn ($placement) => $placement->where('coordinator_id', $coordinator->id));
            })
            ->pluck('id')
            ->map(fn (int $id) => (int) $id)
            ->all();

        if (count($eligibleStudentIds) !== count(array_unique($studentIds))) {
            throw ValidationException::withMessages([
                'student_ids' => 'Choose only students enrolled in the selected program who are not already in a class or assigned to another coordinator.',
            ]);
        }

        DB::transaction(function () use ($coordinator, $program, $data, $eligibleStudentIds): void {
            $class = CoordinatorClass::create([
                'coordinator_id' => $coordinator->id,
                'program_id' => $program->id,
                'name' => $data['name'],
            ]);

            $class->students()->attach($eligibleStudentIds);
        });

        return redirect()->route('coordinator.students')->with('status', 'Class created and students enrolled.');
    }

    public function updateCoordinatorClass(Request $request, CoordinatorClass $coordinatorClass)
    {
        $coordinator = $this->requireRole($request, ['coordinator']);
        $coordinatorClass = $coordinator->coordinatorClasses()->findOrFail($coordinatorClass->getKey());
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('coordinator_classes', 'name')
                    ->where(fn ($query) => $query
                        ->where('coordinator_id', $coordinator->id)
                        ->where('program_id', $coordinatorClass->program_id))
                    ->ignore($coordinatorClass->id),
            ],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct:strict', 'exists:users,id'],
        ]);

        $studentIds = array_map('intval', $data['student_ids']);
        $eligibleStudentIds = User::query()
            ->whereIn('id', $studentIds)
            ->where('role', 'student')
            ->where('program_id', $coordinatorClass->program_id)
            ->where(function ($query) use ($coordinatorClass) {
                $query->whereDoesntHave('classes')
                    ->orWhereHas('classes', fn ($classes) => $classes->whereKey($coordinatorClass->id));
            })
            ->where(function ($query) use ($coordinator) {
                $query->whereDoesntHave('placement')
                    ->orWhereHas('placement', fn ($placement) => $placement->where('coordinator_id', $coordinator->id));
            })
            ->pluck('id')
            ->map(fn (int $id) => (int) $id)
            ->all();

        if (count($eligibleStudentIds) !== count(array_unique($studentIds))) {
            throw ValidationException::withMessages([
                'student_ids' => 'Choose only students enrolled in the class program who are not already in another class or assigned to another coordinator.',
            ]);
        }

        DB::transaction(function () use ($coordinatorClass, $data, $studentIds): void {
            $coordinatorClass->update(['name' => $data['name']]);
            $coordinatorClass->students()->sync($studentIds);
        });

        return redirect()
            ->route('coordinator.classes.show', $coordinatorClass)
            ->with('status', 'Class updated.');
    }

    public function assignCoordinatorClassStudent(Request $request, CoordinatorClass $coordinatorClass)
    {
        $coordinator = $this->requireRole($request, ['coordinator']);
        $coordinatorClass = $coordinator->coordinatorClasses()->findOrFail($coordinatorClass->getKey());
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $student = User::query()
            ->whereKey($data['student_id'])
            ->where('role', 'student')
            ->where('program_id', $coordinatorClass->program_id)
            ->whereDoesntHave('classes')
            ->where(function ($query) use ($coordinator) {
                $query->whereDoesntHave('placement')
                    ->orWhereHas('placement', fn ($placement) => $placement->where('coordinator_id', $coordinator->id));
            })
            ->first();

        if (! $student) {
            throw ValidationException::withMessages([
                'student_id' => 'Choose an unassigned student from this class program and your coordination scope.',
            ]);
        }

        DB::transaction(function () use ($coordinatorClass, $student): void {
            $coordinatorClass->students()->attach($student->id);
        });

        return redirect()
            ->route('coordinator.classes.show', $coordinatorClass)
            ->with('status', 'Student assigned to class.');
    }

    public function destroyCoordinatorClass(Request $request, CoordinatorClass $coordinatorClass)
    {
        $coordinator = $this->requireRole($request, ['coordinator']);
        $coordinator->coordinatorClasses()->findOrFail($coordinatorClass->getKey())->delete();

        return redirect()
            ->route('coordinator.students')
            ->with('status', 'Class deleted. Student accounts and records were retained.');
    }

    public function storeCoordinatorClassSchedule(Request $request, CoordinatorClass $coordinatorClass)
    {
        $coordinator = $this->requireRole($request, ['coordinator']);
        $coordinatorClass = $coordinator->coordinatorClasses()->findOrFail($coordinatorClass->getKey());
        $data = $this->validateCoordinatorClassSchedule($request, $coordinatorClass);

        $coordinatorClass->schedules()->create($data);

        return redirect()
            ->route('coordinator.classes.show', $coordinatorClass)
            ->with('status', 'Weekly class schedule saved.');
    }

    public function updateCoordinatorClassSchedule(
        Request $request,
        CoordinatorClass $coordinatorClass,
        CoordinatorClassSchedule $classSchedule
    ) {
        $coordinator = $this->requireRole($request, ['coordinator']);
        $coordinatorClass = $coordinator->coordinatorClasses()->findOrFail($coordinatorClass->getKey());
        $classSchedule = $coordinatorClass->schedules()->findOrFail($classSchedule->getKey());
        $data = $this->validateCoordinatorClassSchedule($request, $coordinatorClass, $classSchedule);

        $classSchedule->update($data);

        return redirect()
            ->route('coordinator.classes.show', $coordinatorClass)
            ->with('status', 'Weekly class schedule updated.');
    }

    public function destroyCoordinatorClassSchedule(
        Request $request,
        CoordinatorClass $coordinatorClass,
        CoordinatorClassSchedule $classSchedule
    ) {
        $coordinator = $this->requireRole($request, ['coordinator']);
        $coordinatorClass = $coordinator->coordinatorClasses()->findOrFail($coordinatorClass->getKey());
        $coordinatorClass->schedules()->findOrFail($classSchedule->getKey())->delete();

        return redirect()
            ->route('coordinator.classes.show', $coordinatorClass)
            ->with('status', 'Weekly class schedule removed.');
    }

    /**
     * @return array{title: string, weekday: int, start_time: string, end_time: string, location: ?string}
     */
    private function validateCoordinatorClassSchedule(
        Request $request,
        CoordinatorClass $coordinatorClass,
        ?CoordinatorClassSchedule $classSchedule = null
    ): array {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:150'],
        ]);
        $data['weekday'] = (int) $data['weekday'];
        $data['location'] = $data['location'] ?? null;

        $startTime = Carbon::createFromFormat('H:i', $data['start_time']);
        $endTime = Carbon::createFromFormat('H:i', $data['end_time']);

        $invalidTimeErrors = [];
        if ($startTime->hour < 6 || $startTime->hour >= 21) {
            $invalidTimeErrors['start_time'] = 'Session times must be between 6:00 AM and 8:59 PM.';
        }
        if ($endTime->hour < 6 || $endTime->hour >= 21) {
            $invalidTimeErrors['end_time'] = 'Session times must be between 6:00 AM and 8:59 PM.';
        }

        if ($invalidTimeErrors !== []) {
            throw ValidationException::withMessages($invalidTimeErrors);
        }

        if ($endTime->lessThanOrEqualTo($startTime)) {
            throw ValidationException::withMessages([
                'end_time' => 'The end time must be later than the start time.',
            ]);
        }

        foreach ($coordinatorClass->schedules()->where('weekday', $data['weekday'])->get() as $existingSchedule) {
            if ($classSchedule && $existingSchedule->is($classSchedule)) {
                continue;
            }

            $existingStart = Carbon::parse($existingSchedule->start_time);
            $existingEnd = Carbon::parse($existingSchedule->end_time);
            if ($startTime->lessThan($existingEnd) && $endTime->greaterThan($existingStart)) {
                throw ValidationException::withMessages([
                    'start_time' => 'This time overlaps another schedule for the class on that day.',
                ]);
            }
        }

        return $data;
    }

    public function storePlacement(Request $request)
    {
        $coordinator = $this->requireRole($request, ['coordinator', 'admin']);
        $rules = [
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'supervisor_id' => ['required', 'integer', 'exists:users,id'],
            'required_hours' => ['required', 'integer', 'min:1', 'max:65535'],
        ];

        if ($coordinator->role === 'admin') {
            $rules['coordinator_id'] = ['required', 'integer', 'exists:users,id'];
        }

        $data = $request->validate($rules);

        $student = User::query()->whereKey($data['student_id'])->where('role', 'student')->firstOrFail();
        $supervisor = User::query()->whereKey($data['supervisor_id'])->where('role', 'supervisor')->firstOrFail();
        $placementCoordinator = $coordinator->role === 'admin'
            ? User::query()->whereKey($data['coordinator_id'])->where('role', 'coordinator')->firstOrFail()
            : $coordinator;
        $studentIsInCoordinatorClass = $student->classes()
            ->where('coordinator_id', $placementCoordinator->id)
            ->where('program_id', $student->program_id)
            ->exists();

        if (! $studentIsInCoordinatorClass) {
            throw ValidationException::withMessages([
                'student_id' => 'The student must belong to one of your classes for their registered program before placement.',
            ]);
        }

        $existingPlacement = Placement::query()->where('student_id', $student->id)->first();

        abort_unless(
            ! $existingPlacement || $coordinator->role === 'admin' || $existingPlacement->coordinator_id === $coordinator->id,
            403,
            'Only the coordinator assigned to this placement can change it.'
        );

        $companyName = trim((string) $supervisor->company_name);

        if ($companyName === '') {
            throw ValidationException::withMessages([
                'supervisor_id' => 'The selected supervisor must add a company name to their profile before assignment.',
            ]);
        }

        if ($existingPlacement && $existingPlacement->supervisor_id !== $supervisor->id) {
            $hasHistory = $existingPlacement->timeLogs()->exists()
                || $existingPlacement->documents()->exists()
                || $existingPlacement->journals()->exists();

            if ($hasHistory) {
                throw ValidationException::withMessages([
                    'supervisor_id' => 'The supervisor cannot be changed after time logs, documents, or journals have been recorded.',
                ]);
            }
        } elseif ($existingPlacement) {
            $companyName = $existingPlacement->company_name;
        }

        Placement::updateOrCreate(
            ['student_id' => $student->id],
            [
                'coordinator_id' => $placementCoordinator->id,
                'supervisor_id' => $supervisor->id,
                'company_name' => $companyName,
                'company_department' => $existingPlacement && $existingPlacement->supervisor_id === $supervisor->id
                    ? $existingPlacement->company_department
                    : $supervisor->department,
                'required_hours' => $data['required_hours'],
                'status' => 'active',
            ]
        );

        return $coordinator->role === 'admin'
            ? redirect('/admin')->with('status', 'Placement saved.')
            : redirect()->route('coordinator.required-hours')->with('status', 'Placement saved.');
    }

    public function storeTimeLog(Request $request)
    {
        $student = $this->requireRole($request, ['student']);
        $placement = $student->placement;

        abort_unless($placement && $placement->status === 'active', 403, 'An active placement is required to submit time logs.');

        $data = $request->validate([
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'clock_in' => ['required', 'date_format:H:i'],
            'clock_out' => ['required', 'date_format:H:i'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'image', 'max:10240'],
        ]);

        $clockIn = Carbon::createFromFormat('H:i', $data['clock_in']);
        $clockOut = Carbon::createFromFormat('H:i', $data['clock_out']);

        if ($clockOut->lessThanOrEqualTo($clockIn)) {
            throw ValidationException::withMessages([
                'clock_out' => 'The clock-out time must be later than the clock-in time.',
            ]);
        }

        if ($data['work_date'] === now()->toDateString() && $clockOut->format('H:i') > now()->format('H:i')) {
            throw ValidationException::withMessages([
                'clock_out' => 'The clock-out time cannot be in the future.',
            ]);
        }

        $overlapExists = TimeLog::query()
            ->where('student_id', $student->id)
            ->whereDate('work_date', $data['work_date'])
            ->where('status', '!=', 'returned')
            ->where('clock_in', '<', $data['clock_out'])
            ->where('clock_out', '>', $data['clock_in'])
            ->exists();

        if ($overlapExists) {
            throw ValidationException::withMessages([
                'clock_in' => 'This time range overlaps another submitted time log.',
            ]);
        }

        $photoPath = $request->file('photo')?->store('time-log-evidence/'.$student->id, 'local');

        $student->timeLogs()->create([
            'placement_id' => $placement->id,
            'work_date' => $data['work_date'],
            'clock_in' => $data['clock_in'],
            'clock_out' => $data['clock_out'],
            'hours' => round($clockIn->diffInMinutes($clockOut) / 60, 2),
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'photo_path' => $photoPath,
            'status' => 'pending',
        ]);

        return redirect()->route('student.time-logs')->with('status', 'Time log submitted for review.');
    }

    public function storeScheduleNote(Request $request)
    {
        $student = $this->requireRole($request, ['student']);
        $scheduleTimes = array_merge(
            ['all-day'],
            array_map(fn (int $hour): string => sprintf('%02d:00', $hour), range(0, 23))
        );
        $data = $request->validate([
            'scheduled_for' => ['required', 'date_format:Y-m-d'],
            'week_start' => ['required', 'date_format:Y-m-d'],
            'scheduled_time' => ['nullable', Rule::in($scheduleTimes)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $weekStart = Carbon::createFromFormat('Y-m-d', $data['week_start'])->startOfDay();
        $scheduledFor = Carbon::createFromFormat('Y-m-d', $data['scheduled_for'])->startOfDay();

        if ($weekStart->copy()->startOfWeek()->toDateString() !== $weekStart->toDateString()) {
            throw ValidationException::withMessages([
                'week_start' => 'Choose the Monday at the start of the displayed week.',
            ]);
        }

        $weekEnd = $weekStart->copy()->addDays(6);
        if ($scheduledFor->lessThan($weekStart) || $scheduledFor->greaterThan($weekEnd)) {
            throw ValidationException::withMessages([
                'scheduled_for' => 'Choose a date in the displayed week.',
            ]);
        }

        $noteText = trim((string) ($data['note'] ?? ''));
        $scheduledTime = $data['scheduled_time'] ?? 'all-day';
        $scheduleNoteQuery = $student->scheduleNotes()
            ->whereDate('scheduled_for', $scheduledFor->toDateString())
            ->where('scheduled_time', $scheduledTime);

        if ($noteText === '') {
            $scheduleNoteQuery->delete();
            $status = $scheduledTime === 'all-day' ? 'Day note cleared.' : 'Schedule note cleared.';
        } else {
            $scheduleNote = $scheduleNoteQuery->first();

            if ($scheduleNote) {
                $scheduleNote->update(['note' => $noteText]);
            } else {
                $student->scheduleNotes()->create([
                    'scheduled_for' => $scheduledFor->toDateString(),
                    'scheduled_time' => $scheduledTime,
                    'note' => $noteText,
                ]);
            }

            $status = $scheduledTime === 'all-day' ? 'Day note saved.' : 'Schedule note saved.';
        }

        return redirect()
            ->route('student.dashboard', ['week' => $weekStart->toDateString()])
            ->with('status', $status);
    }

    public function reviewTimeLog(Request $request, TimeLog $timeLog)
    {
        $reviewer = $this->requireRole($request, ['supervisor', 'coordinator', 'admin']);
        $this->authorizeReview($timeLog->placement, $reviewer);
        abort_unless($timeLog->status === 'pending', 409, 'This time log has already been reviewed.');

        $data = $request->validate([
            'status' => ['required', 'in:approved,returned'],
            'remarks' => ['nullable', 'string', 'max:2000', 'required_if:status,returned'],
        ]);

        $timeLog->update([
            'status' => $data['status'],
            'remarks' => $data['remarks'] ?? null,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        $redirect = match ($reviewer->role) {
            'supervisor' => redirect()->route('supervisor.approvals'),
            'coordinator' => redirect()->route('coordinator.required-hours'),
            default => redirect('/'.$reviewer->role),
        };

        return $redirect->with('status', 'Time log review saved.');
    }

    public function storeDocument(Request $request)
    {
        $student = $this->requireRole($request, ['student']);
        $data = $request->validate([
            'document_type' => ['required', 'string', 'in:MOA,Liability waiver,Resume,SIT clearance,Endorsement letter,Other'],
            'document' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);

        $file = $request->file('document');
        $path = $file->store('internship-documents/'.$student->id, 'local');

        $student->internshipDocuments()->create([
            'placement_id' => $student->placement?->id,
            'document_type' => $data['document_type'],
            'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
            'file_path' => $path,
            'status' => 'pending',
        ]);

        return redirect()->route('student.documents')->with('status', 'Document uploaded for review.');
    }

    public function downloadDocument(Request $request, InternshipDocument $document)
    {
        $user = $request->user();
        $this->authorizeDocumentAccess($document, $user);

        abort_unless(Storage::disk('local')->exists($document->file_path), 404, 'The document file could not be found.');

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function previewDocument(Request $request, InternshipDocument $document)
    {
        $user = $request->user();
        $this->authorizeDocumentAccess($document, $user);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->file_path), 404, 'The document file could not be found.');

        $extension = strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION));
        $previewTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
        ];
        $filePath = $disk->path($document->file_path);
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($filePath);

        abort_unless(
            isset($previewTypes[$extension]) && $mimeType === $previewTypes[$extension],
            415,
            'Preview is available only for PDF and image files.'
        );

        $response = response()->file($filePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline',
            'Content-Security-Policy' => 'sandbox',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function downloadTimeLogEvidence(Request $request, TimeLog $timeLog)
    {
        $user = $request->user();
        abort_unless($timeLog->photo_path, 404, 'No photo evidence was attached to this time log.');

        if ($user->role !== 'admin' && $timeLog->student_id !== $user->id) {
            $this->authorizeReview($timeLog->placement, $user);
        }

        abort_unless(Storage::disk('local')->exists($timeLog->photo_path), 404, 'The evidence file could not be found.');

        return Storage::disk('local')->download($timeLog->photo_path);
    }

    public function reviewDocument(Request $request, InternshipDocument $document)
    {
        $reviewer = $this->requireRole($request, ['supervisor', 'coordinator', 'admin']);
        $this->authorizeReview($document->placement, $reviewer);
        abort_unless($document->status === 'pending', 409, 'This document has already been reviewed.');

        $data = $request->validate([
            'status' => ['required', 'in:approved,returned'],
            'remarks' => ['nullable', 'string', 'max:2000', 'required_if:status,returned'],
        ]);

        $document->update([
            'status' => $data['status'],
            'remarks' => $data['remarks'] ?? null,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        $redirect = $reviewer->role === 'coordinator'
            ? redirect()->route('coordinator.document-review')
            : redirect('/'.$reviewer->role);

        return $redirect->with('status', 'Document review saved.');
    }

    public function storeJournal(Request $request)
    {
        $student = $this->requireRole($request, ['student']);
        $data = $request->validate([
            'week_start' => ['required', 'date', 'before_or_equal:today'],
            'content' => ['required', 'string', 'max:20000'],
            'action' => ['required', 'in:draft,submit'],
            'picture' => [
                'nullable',
                File::image()->max(51200),
                'extensions:jpg,jpeg,jfif,png,bmp,gif,webp,avif,heic,heif',
            ],
        ]);

        if (Carbon::parse($data['week_start'])->startOfWeek()->toDateString() !== $data['week_start']) {
            throw ValidationException::withMessages([
                'week_start' => 'Choose the first day of the journal week.',
            ]);
        }

        $journal = $student->weeklyJournals()
            ->whereDate('week_start', $data['week_start'])
            ->first();

        if (! $journal) {
            $journal = new WeeklyJournal([
                'student_id' => $student->id,
                'week_start' => $data['week_start'],
            ]);
        }

        if (in_array($journal->status, ['submitted', 'approved'], true)) {
            throw ValidationException::withMessages([
                'week_start' => 'This journal has already been submitted and cannot be edited unless it is returned.',
            ]);
        }

        $previousPicturePath = $journal->picture_path;
        $picturePath = null;
        if ($request->hasFile('picture')) {
            $picturePath = $request->file('picture')->store('weekly-journal-pictures/'.$student->id, 'local');
            if (! $picturePath) {
                throw new RuntimeException('Unable to store the uploaded weekly journal picture.');
            }
        }

        $journal->fill([
            'placement_id' => $student->placement?->id,
            'content' => $data['content'],
            'picture_path' => $picturePath ?? $journal->picture_path,
            'status' => $data['action'] === 'submit' ? 'submitted' : 'draft',
            'remarks' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ])->save();

        if ($picturePath && $previousPicturePath && ! Storage::disk('local')->delete($previousPicturePath)) {
            throw new RuntimeException('Unable to remove the replaced weekly journal picture.');
        }

        return redirect()->route('student.journal', ['journal_id' => $journal->id])->with('status', 'Journal saved.');
    }

    public function previewJournalPicture(Request $request, WeeklyJournal $journal)
    {
        $viewer = $request->user();

        if ($viewer->role === 'student') {
            abort_unless($journal->student_id === $viewer->id, 403);
        } else {
            $reviewer = $this->requireRole($request, ['supervisor', 'coordinator', 'admin']);
            $this->authorizeReview($journal->placement, $reviewer);
        }

        abort_unless($journal->picture_path, 404, 'No picture is attached to this journal.');

        $disk = Storage::disk('local');
        abort_unless($disk->exists($journal->picture_path), 404, 'The journal picture could not be found.');

        $filePath = $disk->path($journal->picture_path);
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($filePath);
        $allowedImageMimes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/bmp',
            'image/x-ms-bmp',
            'image/webp',
            'image/avif',
            'image/heic',
            'image/heif',
        ];
        abort_unless(in_array($mimeType, $allowedImageMimes, true), 415, 'The journal attachment is not a supported image.');

        $response = response()->file($filePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline',
            'Content-Security-Policy' => 'sandbox',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function reviewJournal(Request $request, WeeklyJournal $journal)
    {
        $reviewer = $this->requireRole($request, ['supervisor', 'coordinator', 'admin']);
        $this->authorizeReview($journal->placement, $reviewer);
        abort_unless($journal->status === 'submitted', 409, 'Only submitted journals can be reviewed.');

        $data = $request->validate([
            'status' => ['required', 'in:approved,returned'],
            'remarks' => ['nullable', 'string', 'max:2000', 'required_if:status,returned'],
        ]);

        $journal->update([
            'status' => $data['status'],
            'remarks' => $data['remarks'] ?? null,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        $redirect = $reviewer->role === 'coordinator'
            ? redirect()->route('coordinator.ojt-report')
            : redirect('/'.$reviewer->role);

        return $redirect->with('status', 'Journal review saved.');
    }

    public function storeMessage(Request $request)
    {
        $sender = $request->user();
        $data = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id'],
            'body' => ['required', 'string', 'max:5000'],
            'attachment' => [
                'nullable',
                'file',
                File::types(['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'png', 'jpg', 'jpeg', 'jfif', 'gif', 'webp'])
                    ->max(10 * 1024),
                'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,png,jpg,jpeg,jfif,gif,webp',
            ],
        ]);

        $contact = $sender->messageContacts()->firstWhere('id', (int) $data['recipient_id']);

        abort_unless($contact, 403, 'You cannot message this account.');

        $attachment = $request->file('attachment');
        $attachmentPath = $attachment?->store('message-attachments/'.$sender->id, 'local');

        if ($attachment && ! $attachmentPath) {
            throw new RuntimeException('Unable to store the message attachment.');
        }

        $attachmentName = null;

        if ($attachment) {
            $safeName = str_replace(['/', '\\'], '_', $attachment->getClientOriginalName());
            $safeName = preg_replace('/[\x00-\x1F\x7F]/', '', $safeName) ?: 'attachment';
            $attachmentName = Str::limit($safeName, 255, '');
        }

        Message::create([
            'sender_id' => $sender->id,
            'recipient_id' => $contact->id,
            'body' => $data['body'],
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'attachment_mime' => $attachment?->getMimeType(),
        ]);

        $redirect = match ($sender->role) {
            'student' => redirect()->route('student.messages', ['contact' => $contact->id]),
            'coordinator' => redirect()->route('coordinator.messages', ['contact' => $contact->id]),
            'supervisor' => redirect()->route('supervisor.messages', ['contact' => $contact->id]),
            default => redirect('/'.$sender->role),
        };

        return $redirect->with('status', 'Message sent.');
    }

    public function downloadMessageAttachment(Request $request, Message $message)
    {
        $user = $request->user();
        abort_unless(
            (int) $user->id === (int) $message->sender_id
                || (int) $user->id === (int) $message->recipient_id,
            403
        );
        abort_unless($message->attachment_path, 404, 'This message has no attachment.');

        $disk = Storage::disk('local');
        abort_unless($disk->exists($message->attachment_path), 404, 'The message attachment could not be found.');

        return $disk->download($message->attachment_path, $message->attachment_name);
    }

    public function toggleMessageReaction(Request $request, Message $message)
    {
        $user = $request->user();
        abort_unless(
            (int) $user->id === (int) $message->sender_id
                || (int) $user->id === (int) $message->recipient_id,
            403
        );

        $data = $request->validate([
            'emoji' => ['required', 'string', Rule::in(['👍', '❤️', '😂', '😮', '👏'])],
        ]);

        $reaction = DB::table('message_reactions')
            ->where('message_id', $message->id)
            ->where('user_id', $user->id)
            ->where('emoji', $data['emoji']);

        if ($reaction->exists()) {
            $reaction->delete();
        } else {
            DB::table('message_reactions')->insert([
                'message_id' => $message->id,
                'user_id' => $user->id,
                'emoji' => $data['emoji'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->back();
    }

    public function updateMessagePresence(Request $request)
    {
        DB::table('users')
            ->where('id', $request->user()->id)
            ->update(['last_seen_at' => now()]);

        return response()->noContent();
    }

    private function authorizeReview(?Placement $placement, User $reviewer): void
    {
        if ($reviewer->role === 'admin') {
            return;
        }

        if (! $placement && $reviewer->role === 'coordinator') {
            return;
        }

        abort_unless($placement, 403, 'This record is not linked to a placement.');

        $authorized = match ($reviewer->role) {
            'supervisor' => $placement->supervisor_id === $reviewer->id,
            'coordinator' => $placement->coordinator_id === $reviewer->id,
            default => false,
        };

        abort_unless($authorized, 403);
    }

    private function authorizeDocumentAccess(InternshipDocument $document, User $user): void
    {
        if ($user->role === 'admin' || $document->student_id === $user->id) {
            return;
        }

        if ($user->role === 'coordinator' && (
            ! $document->placement || $document->placement->coordinator_id === $user->id
        )) {
            return;
        }

        $this->authorizeReview($document->placement, $user);
    }

    private function requireRole(Request $request, array $roles): User
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, $roles, true), 403);

        return $user;
    }

    private function dashboardRedirect(User $user, array $query = [])
    {
        $url = url('/'.$user->role);

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return redirect($url);
    }
}
