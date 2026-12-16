<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FacultyRequest;
use App\Models\Faculty;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function __construct(private ActivityLogger $log) {}

    public function index(): View
    {
        return view('admin.faculties.index', [
            'faculties' => Faculty::withCount('studyPrograms')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.faculties.form', ['faculty' => new Faculty]);
    }

    public function store(FacultyRequest $request): RedirectResponse
    {
        $faculty = Faculty::create($request->validated());
        $this->log->record($request->user(), 'faculty.created', $faculty);

        return redirect()->route('admin.faculties.index')->with('success', 'Fakultas berhasil ditambahkan.');
    }

    public function edit(Faculty $faculty): View
    {
        return view('admin.faculties.form', ['faculty' => $faculty]);
    }

    public function update(FacultyRequest $request, Faculty $faculty): RedirectResponse
    {
        $faculty->update($request->validated());
        $this->log->record($request->user(), 'faculty.updated', $faculty, ['fields' => $this->log->changedFields($faculty)]);

        return redirect()->route('admin.faculties.index')->with('success', 'Fakultas berhasil diperbarui.');
    }

    public function destroy(Request $request, Faculty $faculty): RedirectResponse
    {
        if ($faculty->studyPrograms()->exists()) {
            return back()->with('error', 'Fakultas masih memiliki program studi dan tidak dapat dihapus.');
        }

        $faculty->delete();
        $this->log->record($request->user(), 'faculty.deleted', null, ['code' => $faculty->code]);

        return redirect()->route('admin.faculties.index')->with('success', 'Fakultas berhasil dihapus.');
    }
}
