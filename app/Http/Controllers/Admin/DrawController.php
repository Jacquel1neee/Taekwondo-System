<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\BracketService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DrawController extends Controller
{
    public function index(BracketService $brackets): View
    {
        $categories = Category::query()
            ->with(['tournament', 'bracket'])
            ->where('type', 'sparring')
            ->orderBy('tournament_id')
            ->orderBy('name')
            ->get()
            ->each(fn (Category $c) => $c->setAttribute('eligible_count', $brackets->eligibleEntries($c)->count()));

        return view('admin.draws.index', ['categories' => $categories]);
    }

    public function show(Category $category, BracketService $brackets): View
    {
        $bracket = $category->bracket;

        $matches = $bracket
            ? $bracket->matches()->with(['red.athlete.club', 'blue.athlete.club', 'winner.athlete', 'ring'])->get()->groupBy('round')
            : collect();

        return view('admin.draws.show', [
            'category' => $category->load('tournament'),
            'bracket' => $bracket,
            'rounds' => $matches,
            'eligible' => $brackets->eligibleEntries($category),
        ]);
    }

    public function store(Request $request, Category $category, BracketService $brackets): RedirectResponse
    {
        $data = $request->validate([
            'start_at' => ['nullable', 'date'],
            'minutes_per_match' => ['required', 'integer', 'between:1,60'],
        ]);

        try {
            $brackets->generate(
                $category,
                $request->user(),
                isset($data['start_at']) ? Carbon::parse($data['start_at']) : null,
                (int) $data['minutes_per_match'],
            );
        } catch (DomainException $e) {
            return back()->withErrors(['draw' => $e->getMessage()]);
        }

        return redirect()->route('admin.draws.show', $category)->with('status', 'Draw generated.');
    }
}
