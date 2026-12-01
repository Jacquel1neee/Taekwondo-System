<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\Coach;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CoachController extends Controller
{
    public function index(): View
    {
        return view('admin.coaches.index', [
            'coaches' => Coach::query()->with('club')->withCount('athletes')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.coaches.form', ['coach' => new Coach, 'clubs' => Club::query()->orderBy('name')->get()]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $coach = Coach::query()->create($this->validated($request));
        $audit->log('coach.created', $coach, new: $coach->toArray());

        return redirect()->route('admin.coaches.index')->with('status', 'Coach created.');
    }

    public function edit(Coach $coach): View
    {
        return view('admin.coaches.form', ['coach' => $coach, 'clubs' => Club::query()->orderBy('name')->get()]);
    }

    public function update(Request $request, Coach $coach, AuditLogger $audit): RedirectResponse
    {
        $old = $coach->toArray();
        $coach->update($this->validated($request));
        $audit->log('coach.updated', $coach, old: $old, new: $coach->toArray());

        return redirect()->route('admin.coaches.index')->with('status', 'Coach updated.');
    }

    public function destroy(Coach $coach, AuditLogger $audit): RedirectResponse
    {
        $audit->log('coach.deleted', $coach, old: $coach->toArray());
        $coach->delete();

        return redirect()->route('admin.coaches.index')->with('status', 'Coach deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'club_id' => ['required', 'exists:clubs,id'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'license_no' => ['nullable', 'string', 'max:60'],
        ]);
    }
}
