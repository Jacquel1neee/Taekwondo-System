<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\AthleteEntry;
use App\Models\Bout;
use App\Models\BracketMatch;
use App\Models\Club;
use App\Models\Coach;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AthleteController extends Controller
{
    public function index(Request $request): View
    {
        $athletes = Athlete::query()
            ->with(['club', 'coach'])
            ->when($request->query('q'), fn ($q, $term) => $q->where('full_name', 'like', "%{$term}%"))
            ->when($request->query('club'), fn ($q, $club) => $q->where('club_id', $club))
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.athletes.index', ['athletes' => $athletes, 'clubs' => Club::query()->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.athletes.form', $this->formData(new Athlete));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $data['photo_path'] = $request->file('photo')?->store('athletes', 'public');

        $athlete = Athlete::query()->create($data);
        $audit->log('athlete.created', $athlete, new: $athlete->toArray());

        return redirect()->route('admin.athletes.index')->with('status', 'Athlete created.');
    }

    public function edit(Athlete $athlete): View
    {
        return view('admin.athletes.form', $this->formData($athlete));
    }

    public function update(Request $request, Athlete $athlete, AuditLogger $audit): RedirectResponse
    {
        $old = $athlete->toArray();
        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            if ($athlete->photo_path) {
                Storage::disk('public')->delete($athlete->photo_path);
            }

            $data['photo_path'] = $request->file('photo')->store('athletes', 'public');
        }

        $athlete->update($data);
        $audit->log('athlete.updated', $athlete, old: $old, new: $athlete->toArray());

        return redirect()->route('admin.athletes.index')->with('status', 'Athlete updated.');
    }

    public function destroy(Athlete $athlete, AuditLogger $audit): RedirectResponse
    {
        $entries = AthleteEntry::query()->where('athlete_id', $athlete->id)->select('id');

        if (Bout::query()->whereIn('athlete_entry_id', $entries)->exists()
            || BracketMatch::query()
                ->whereIn('red_entry_id', $entries)
                ->orWhereIn('blue_entry_id', $entries)
                ->orWhereIn('winner_entry_id', $entries)
                ->exists()) {
            return back()->withErrors(['delete' => 'This athlete is scheduled for competition and cannot be deleted.']);
        }

        $audit->log('athlete.deleted', $athlete, old: $athlete->toArray());

        if ($athlete->photo_path) {
            Storage::disk('public')->delete($athlete->photo_path);
        }

        $athlete->delete();

        return redirect()->route('admin.athletes.index')->with('status', 'Athlete deleted.');
    }

    private function formData(Athlete $athlete): array
    {
        return [
            'athlete' => $athlete,
            'clubs' => Club::query()->orderBy('name')->get(),
            'coaches' => Coach::query()->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'club_id' => ['required', 'exists:clubs,id'],
            'coach_id' => ['nullable', 'exists:coaches,id'],
            'full_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(array_keys(Athlete::GENDERS))],
            'dob' => ['required', 'date', 'before:today'],
            'nationality' => ['required', 'string', 'max:80'],
            'height' => ['nullable', 'numeric', 'between:50,250'],
            'belt_level' => ['required', Rule::in(Athlete::BELTS)],
            'emergency_contact_name' => ['required', 'string', 'max:255'],
            'emergency_contact_phone' => ['required', 'string', 'max:40'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        unset($data['photo']);

        return $data;
    }
}
