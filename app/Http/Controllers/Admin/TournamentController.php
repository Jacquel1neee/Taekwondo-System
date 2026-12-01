<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TournamentController extends Controller
{
    public function index(): View
    {
        return view('admin.tournaments.index', [
            'tournaments' => Tournament::query()->withCount(['categories', 'entries', 'rings'])->latest('start_date')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.tournaments.form', ['tournament' => new Tournament(['status' => 'draft'])]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $tournament = Tournament::query()->create($this->validated($request));
        $audit->log('tournament.created', $tournament, new: $tournament->toArray());

        return redirect()->route('admin.tournaments.index')->with('status', 'Tournament created.');
    }

    public function edit(Tournament $tournament): View
    {
        return view('admin.tournaments.form', ['tournament' => $tournament]);
    }

    public function update(Request $request, Tournament $tournament, AuditLogger $audit): RedirectResponse
    {
        $old = $tournament->toArray();
        $tournament->update($this->validated($request));
        $audit->log('tournament.updated', $tournament, old: $old, new: $tournament->toArray());

        return redirect()->route('admin.tournaments.index')->with('status', 'Tournament updated.');
    }

    public function destroy(Tournament $tournament, AuditLogger $audit): RedirectResponse
    {
        if ($tournament->entries()->exists() || $tournament->rings()->exists()) {
            return back()->withErrors(['delete' => 'This tournament has rings or registrations and cannot be deleted.']);
        }

        $audit->log('tournament.deleted', $tournament, old: $tournament->toArray());
        $tournament->delete();

        return redirect()->route('admin.tournaments.index')->with('status', 'Tournament deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'venue' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'organizer' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(Tournament::STATUSES))],
        ]);
    }
}
