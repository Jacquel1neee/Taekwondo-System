<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\Category;
use App\Models\Ring;
use App\Models\Tournament;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->with('tournament')
            ->withCount('entries')
            ->when($request->query('tournament'), fn ($q, $id) => $q->where('tournament_id', $id))
            ->orderBy('tournament_id')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', ['categories' => $categories, 'tournaments' => Tournament::query()->orderByDesc('start_date')->get()]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category(['type' => 'sparring', 'gender' => 'male']), 'tournaments' => $this->tournaments()]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $category = Category::query()->create($this->validated($request));
        $audit->log('category.created', $category, new: $category->toArray());

        return redirect()->route('admin.categories.show', $category)->with('status', 'Category created.');
    }

    public function show(Category $category): View
    {
        $category->load('tournament');

        $entries = $category->entries()->with(['athlete.club', 'reviewer'])->get()->sortBy('athlete.full_name');

        $available = Athlete::query()
            ->with('club')
            ->whereNotIn('id', $entries->pluck('athlete_id'))
            ->orderBy('full_name')
            ->get();

        $patternRings = $category->type === 'pattern'
            ? Ring::query()->where('tournament_id', $category->tournament_id)
                ->where(fn ($query) => $query->where('discipline', 'pattern')->orWhereNull('discipline'))
                ->orderBy('name')->get()
            : collect();

        return view('admin.categories.show', [
            'category' => $category, 'entries' => $entries, 'available' => $available,
            'patternRings' => $patternRings,
            'patternBouts' => $category->type === 'pattern'
                ? $category->patternBouts()->with(['redCompetitor', 'ring'])->orderBy('sequence_no')->get()
                : collect(),
        ]);
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category, 'tournaments' => $this->tournaments()]);
    }

    public function update(Request $request, Category $category, AuditLogger $audit): RedirectResponse
    {
        $old = $category->toArray();
        $data = $this->validated($request);

        if (($category->bracket()->exists() || $category->patternBouts()->exists()) && (
            (int) $data['tournament_id'] !== $category->tournament_id || $data['type'] !== $category->type
        )) {
            return back()->withErrors(['category' => 'The tournament and discipline cannot be changed after competition is scheduled.']);
        }

        $category->update($data);
        $audit->log('category.updated', $category, old: $old, new: $category->toArray());

        return redirect()->route('admin.categories.show', $category)->with('status', 'Category updated.');
    }

    public function destroy(Category $category, AuditLogger $audit): RedirectResponse
    {
        if ($category->entries()->exists()) {
            return back()->withErrors(['delete' => 'Remove the participants from this category before deleting it.']);
        }

        $audit->log('category.deleted', $category, old: $category->toArray());
        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted.');
    }

    private function tournaments()
    {
        return Tournament::query()->orderByDesc('start_date')->get();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'tournament_id' => ['required', 'exists:tournaments,id'],
            'type' => ['required', Rule::in(array_keys(Category::TYPES))],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(array_keys(Category::GENDERS))],
            'age_min' => ['nullable', 'integer', 'between:1,99'],
            'age_max' => ['nullable', 'integer', 'between:1,99', 'gte:age_min'],
            'weight_min' => ['nullable', 'numeric', 'min:0'],
            'weight_max' => ['nullable', 'numeric', 'min:0', 'gte:weight_min'],
            'division' => ['nullable', 'string', 'max:60'],
        ]);
    }
}
