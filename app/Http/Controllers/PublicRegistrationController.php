<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\AthleteEntry;
use App\Models\Category;
use App\Models\Club;
use App\Models\Tournament;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicRegistrationController extends Controller
{
    public function index(): View
    {
        return view('registration.index', [
            'tournaments' => Tournament::query()->where('status', 'registration_open')->orderBy('start_date')->get(),
        ]);
    }

    public function create(Tournament $tournament): View
    {
        abort_unless($tournament->status === 'registration_open', 404);

        return view('registration.create', [
            'tournament' => $tournament,
            'categories' => $tournament->categories()->whereDoesntHave('bracket')->whereDoesntHave('patternBouts')->orderBy('name')->get(),
            'clubs' => Club::query()->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Tournament $tournament, AuditLogger $audit): RedirectResponse
    {
        abort_unless($tournament->status === 'registration_open', 404);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(array_keys(Athlete::GENDERS))],
            'dob' => ['required', 'date', 'before:today'],
            'nationality' => ['required', 'string', 'max:80'],
            'belt_level' => ['required', Rule::in(Athlete::BELTS)],
            'club_id' => ['required', Rule::exists('clubs', 'id')->where('status', 'active')],
            'emergency_contact_name' => ['required', 'string', 'max:255'],
            'emergency_contact_phone' => ['required', 'string', 'max:40'],
            'registered_weight' => ['nullable', 'numeric', 'between:10,250'],
            'categories' => ['required', 'array', 'min:1', 'max:20'],
            'categories.*' => ['required', 'integer', 'distinct'],
        ]);

        $isMinor = Carbon::parse($data['dob'])->age < 18;
        if ($isMinor) {
            $data += $request->validate([
                'guardian_name' => ['required', 'string', 'max:255'],
                'guardian_consent' => ['accepted'],
            ]);
        }

        DB::transaction(function () use ($data, $isMinor, $tournament, $audit) {
            $tournament = Tournament::query()->lockForUpdate()->findOrFail($tournament->id);
            abort_unless($tournament->status === 'registration_open', 404);

            $categories = Category::query()->where('tournament_id', $tournament->id)
                ->whereIn('id', $data['categories'])->lockForUpdate()->get();

            if ($categories->count() !== count($data['categories'])
                || $categories->contains(fn (Category $category) => $category->bracket()->exists() || $category->patternBouts()->exists())) {
                throw ValidationException::withMessages(['categories' => 'A selected category is unavailable.']);
            }

            $athlete = new Athlete(collect($data)->only([
                'full_name', 'gender', 'dob', 'nationality', 'belt_level', 'club_id',
                'emergency_contact_name', 'emergency_contact_phone',
            ])->all());

            if ($categories->contains(fn (Category $category) => $category->mismatchesFor($athlete) !== [])) {
                throw ValidationException::withMessages(['categories' => 'The athlete does not meet the age or gender requirements of a selected category.']);
            }

            $duplicate = Athlete::query()->where('club_id', $athlete->club_id)
                ->where('full_name', $athlete->full_name)->whereDate('dob', $athlete->dob)
                ->whereHas('entries', fn ($query) => $query->where('tournament_id', $tournament->id))->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['full_name' => 'This application cannot be submitted. Please contact the organizer.']);
            }

            $athlete->save();
            foreach ($categories as $category) {
                $entry = AthleteEntry::query()->create([
                    'tournament_id' => $tournament->id,
                    'category_id' => $category->id,
                    'athlete_id' => $athlete->id,
                    'status' => 'pending',
                    'registered_weight' => $category->type === 'sparring' ? ($data['registered_weight'] ?? null) : null,
                    'guardian_name' => $isMinor ? $data['guardian_name'] : null,
                    'guardian_consented_at' => $isMinor ? now() : null,
                ]);
                $audit->log('registration.submitted', $entry, new: ['tournament_id' => $tournament->id, 'category_id' => $category->id]);
            }
        });

        return redirect()->route('registration.create', $tournament)->with('status', 'Registration submitted for review. Contact the organizer for updates.');
    }
}
