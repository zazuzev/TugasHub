<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\SubmissionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SubmissionRequest;
use App\Models\Assignment;
use App\Models\Submission;
use App\Services\SubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function __construct(private SubmissionService $service) {}

    public function index(Request $request): View
    {
        return view('student.submissions.index', [
            'submissions' => $request->user()->submissions()
                ->with('assignment.course')->orderByDesc('submitted_at')->paginate(15),
        ]);
    }

    public function show(Submission $submission): View
    {
        Gate::authorize('view', $submission);
        $submission->load('assignment.course');

        return view('student.submissions.show', [
            'submission' => $submission,
            'denyReason' => $this->service->denyReason($submission->assignment, $submission),
        ]);
    }

    public function create(Request $request, Assignment $assignment): View
    {
        Gate::authorize('view', $assignment);
        $existing = $this->service->existingFor($request->user(), $assignment);

        return view('student.submissions.create', [
            'assignment' => $assignment->load('course'),
            'existing' => $existing,
            'denyReason' => $this->service->denyReason($assignment, $existing),
        ]);
    }

    public function store(SubmissionRequest $request, Assignment $assignment): RedirectResponse
    {
        try {
            $submission = $this->service->submit($request->user(), $assignment, $request->file('file'));
        } catch (SubmissionException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $message = $submission->wasRecentlyCreated ? 'Tugas berhasil dikumpulkan.' : 'File tugas berhasil diperbarui.';
        if ($submission->is_late) {
            $message .= ' Pengumpulan ditandai terlambat karena melewati deadline.';
        }

        return redirect()->route('student.submissions.show', $submission)->with('success', $message);
    }
}
