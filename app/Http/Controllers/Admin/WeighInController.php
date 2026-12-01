<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AthleteEntry;
use App\Models\Category;
use App\Services\WeighInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WeighInController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->with('tournament')
            ->where('type', 'sparring')
            ->withCount(['entries as approved_count' => fn ($q) => $q->where('status', 'approved')])
            ->orderBy('tournament_id')
            ->orderBy('name')
            ->get();

        return view('admin.weighin.index', ['categories' => $categories]);
    }

    public function show(Category $category): View
    {
        $entries = $category->entries()
            ->with(['athlete.club', 'latestWeight'])
            ->withCount('weights')
            ->where('status', 'approved')
            ->get()
            ->sortBy('athlete.full_name');

        return view('admin.weighin.show', ['category' => $category->load('tournament'), 'entries' => $entries]);
    }

    public function store(Request $request, AthleteEntry $entry, WeighInService $weighIn): RedirectResponse
    {
        $data = $request->validate([
            'official_weight' => ['required', 'numeric', 'between:10,250'],
            'approve' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $weighIn->record($entry, (float) $data['official_weight'], $request->boolean('approve'), $data['note'] ?? null, $request->user());

        return back()->with('status', "Weight recorded for {$entry->athlete->full_name}.");
    }

    public function history(AthleteEntry $entry): View
    {
        return view('admin.weighin.history', ['entry' => $entry->load(['athlete', 'category', 'weights.officer'])]);
    }
}
