<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Services\SubmissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    private const FILTERS = ['upcoming', 'past', 'all'];

    public function __construct(private SubmissionService $submissions) {}

    public function index(Request $request): View
    {
        $filter = in_array($request->input('filter'), self::FILTERS, true) ? $request->input('filter') : 'upcoming';

        $assignments = Assignment::visibleToStudent($request->user())
            ->with('course')
            ->when($filter === 'upcoming', fn ($q) => $q->where('deadline', '>', now()))
            ->when($filter === 'past', fn ($q) => $q->where('deadline', '<=', now()))
            ->orderBy('deadline', $filter === 'past' ? 'desc' : 'asc')
            ->paginate(15)->withQueryString();

        return view('student.assignments.index', ['assignments' => $assignments, 'filter' => $filter]);
    }

    public function show(Request $request, Assignment $assignment): View
    {
        Gate::authorize('view', $assignment);
        $submission = $this->submissions->existingFor($request->user(), $assignment);

        return view('student.assignments.show', [
            'assignment' => $assignment->load('course.lecturer'),
            'submission' => $submission,
            'denyReason' => $this->submissions->denyReason($assignment, $submission),
            'deadlineChange' => ActivityLog::where('action', 'assignment.deadline_changed')
                ->where('subject_type', Assignment::class)
                ->where('subject_id', $assignment->id)
                ->latest('id')->first(),
        ]);
    }
}
