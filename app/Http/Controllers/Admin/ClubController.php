<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function index(): View
    {
        return view('admin.clubs.index', [
            'clubs' => Club::query()->withCount(['coaches', 'athletes'])->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.clubs.form', ['club' => new Club(['status' => 'active'])]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $club = Club::query()->create($this->validated($request));
        $audit->log('club.created', $club, new: $club->toArray());

        return redirect()->route('admin.clubs.index')->with('status', 'Club created.');
    }

    public function edit(Club $club): View
    {
        return view('admin.clubs.form', ['club' => $club]);
    }

    public function update(Request $request, Club $club, AuditLogger $audit): RedirectResponse
    {
        $old = $club->toArray();
        $club->update($this->validated($request));
        $audit->log('club.updated', $club, old: $old, new: $club->toArray());

        return redirect()->route('admin.clubs.index')->with('status', 'Club updated.');
    }

    public function destroy(Club $club, AuditLogger $audit): RedirectResponse
    {
        if ($club->athletes()->exists()) {
            return back()->withErrors(['delete' => 'This club still has athletes. Move or remove them first.']);
        }

        $audit->log('club.deleted', $club, old: $club->toArray());
        $club->delete();

        return redirect()->route('admin.clubs.index')->with('status', 'Club deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:80'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'status' => ['required', Rule::in(array_keys(Club::STATUSES))],
        ]);
    }
}
