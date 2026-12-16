<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudyProgramRequest;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudyProgramController extends Controller
{
    public function __construct(private ActivityLogger $log) {}

    public function index(): View
    {
        return view('admin.study-programs.index', [
            'programs' => StudyProgram::with('faculty')->withCount('users')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return $this->form(new StudyProgram);
    }

    public function store(StudyProgramRequest $request): RedirectResponse
    {
        $program = StudyProgram::create($request->validated());
        $this->log->record($request->user(), 'study_program.created', $program);

        return redirect()->route('admin.study-programs.index')->with('success', 'Program studi berhasil ditambahkan.');
    }

    public function edit(StudyProgram $studyProgram): View
    {
        return $this->form($studyProgram);
    }

    public function update(StudyProgramRequest $request, StudyProgram $studyProgram): RedirectResponse
    {
        $studyProgram->update($request->validated());
        $this->log->record($request->user(), 'study_program.updated', $studyProgram, ['fields' => $this->log->changedFields($studyProgram)]);

        return redirect()->route('admin.study-programs.index')->with('success', 'Program studi berhasil diperbarui.');
    }

    public function destroy(Request $request, StudyProgram $studyProgram): RedirectResponse
    {
        if ($studyProgram->users()->exists()) {
            return back()->with('error', 'Program studi masih dipakai akun pengguna dan tidak dapat dihapus.');
        }

        $studyProgram->delete();
        $this->log->record($request->user(), 'study_program.deleted', null, ['code' => $studyProgram->code]);

        return redirect()->route('admin.study-programs.index')->with('success', 'Program studi berhasil dihapus.');
    }

    private function form(StudyProgram $program): View
    {
        return view('admin.study-programs.form', [
            'program' => $program,
            'faculties' => Faculty::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
