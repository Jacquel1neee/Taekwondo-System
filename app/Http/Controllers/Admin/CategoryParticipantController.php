<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\AthleteEntry;
use App\Models\Category;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CategoryParticipantController extends Controller
{
    public function store(Request $request, Category $category, AuditLogger $audit): RedirectResponse
    {
        if ($category->bracket()->exists() || $category->patternBouts()->exists()) {
            return back()->withErrors(['athlete_id' => 'This category already has scheduled competition; participants cannot be added.']);
        }

        $data = $request->validate([
            'athlete_id' => ['required', 'exists:athletes,id'],
            'registered_weight' => ['nullable', 'numeric', 'between:10,250'],
        ]);

        $athlete = Athlete::query()->findOrFail($data['athlete_id']);

        if ($category->entries()->where('athlete_id', $athlete->id)->exists()) {
            return back()->withErrors(['athlete_id' => 'This athlete is already in the category.']);
        }

        // Staff who may review registrations add athletes as already approved.
        $approved = Gate::allows('registrations.review');

        $entry = AthleteEntry::query()->create([
            'tournament_id' => $category->tournament_id,
            'athlete_id' => $athlete->id,
            'category_id' => $category->id,
            'registered_weight' => $data['registered_weight'] ?? null,
            'status' => $approved ? 'approved' : 'pending',
            'reviewed_by' => $approved ? $request->user()->id : null,
        ]);

        $audit->log('category.participant_added', $entry, new: $entry->toArray());

        $redirect = back()->with('status', "{$athlete->full_name} added to {$category->name}.");
        $issues = $category->mismatchesFor($athlete);

        return $issues
            ? $redirect->with('warning', 'Added, but the athlete does not match the category '.implode(' and ', $issues).' rule.')
            : $redirect;
    }

    public function destroy(Category $category, AthleteEntry $entry, AuditLogger $audit): RedirectResponse
    {
        abort_unless($entry->category_id === $category->id, 404);

        if ($entry->isInDraw()) {
            return back()->withErrors(['delete' => 'This participant is scheduled for competition and cannot be removed.']);
        }

        $audit->log('category.participant_removed', $entry, old: $entry->toArray());
        $entry->delete();

        return back()->with('status', 'Participant removed.');
    }
}
