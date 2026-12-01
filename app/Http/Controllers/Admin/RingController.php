<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BracketMatch;
use App\Models\Ring;
use App\Models\Role;
use App\Models\Tournament;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\JudgeRegistryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RingController extends Controller
{
    public const DISCIPLINES = ['sparring' => 'Sparring', 'pattern' => 'Pattern'];

    public function index(): View
    {
        return view('admin.rings.index', [
            'rings' => Ring::query()->with(['tournament', 'chef'])->withCount('bouts')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.rings.form', $this->formData(new Ring));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $ring = Ring::query()->create($this->validated($request));
        $audit->log('ring.created', $ring, new: $ring->toArray());

        return redirect()->route('admin.rings.index')->with('status', 'Ring created.');
    }

    public function show(Ring $ring, JudgeRegistryService $judges): View
    {
        $ring->load(['tournament', 'chef', 'currentBout']);

        return view('admin.rings.show', [
            'ring' => $ring,
            'roster' => $judges->roster($ring),
            'chefs' => $this->formData($ring)['chefs'],
            'pinActive' => $ring->current_pin !== null && $ring->pin_expires_at?->isFuture(),
        ]);
    }

    public function assignChef(Request $request, Ring $ring, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'chef_user_id' => ['nullable', Rule::exists('role_user', 'user_id')->where(
                fn ($q) => $q->whereIn('role_id', Role::query()->where('slug', Role::CHEF)->select('id'))
            )],
        ]);

        $old = $ring->chef_user_id;
        $ring->update(['chef_user_id' => $data['chef_user_id'] ?? null]);
        $audit->log('ring.chef_assigned', $ring, old: ['chef_user_id' => $old], new: ['chef_user_id' => $ring->chef_user_id]);

        return back()->with('status', 'Chef updated.');
    }

    public function edit(Ring $ring): View
    {
        return view('admin.rings.form', $this->formData($ring));
    }

    public function update(Request $request, Ring $ring, AuditLogger $audit): RedirectResponse
    {
        $old = $ring->toArray();
        $data = $this->validated($request);

        if (($ring->bouts()->exists() || BracketMatch::query()->where('ring_id', $ring->id)->exists())
            && (($data['tournament_id'] ?? null) != $ring->tournament_id || ($data['discipline'] ?? null) !== $ring->discipline)) {
            return back()->withErrors(['ring' => 'The tournament and discipline cannot be changed for a ring with matches.']);
        }

        $ring->update($data);
        $audit->log('ring.updated', $ring, old: $old, new: $ring->toArray());

        return redirect()->route('admin.rings.index')->with('status', 'Ring updated.');
    }

    public function destroy(Ring $ring, AuditLogger $audit): RedirectResponse
    {
        // Deleting a ring would cascade to its matches and scores.
        if ($ring->bouts()->exists() || BracketMatch::query()->where('ring_id', $ring->id)->exists()) {
            return back()->withErrors(['delete' => 'This ring has matches or scheduled draw matches and cannot be deleted.']);
        }

        $audit->log('ring.deleted', $ring, old: $ring->toArray());
        $ring->delete();

        return redirect()->route('admin.rings.index')->with('status', 'Ring deleted.');
    }

    private function formData(Ring $ring): array
    {
        return [
            'ring' => $ring,
            'tournaments' => Tournament::query()->orderByDesc('start_date')->get(),
            'chefs' => User::query()->whereHas('roles', fn ($q) => $q->where('slug', Role::CHEF))->orderBy('name')->get(),
            'disciplines' => self::DISCIPLINES,
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tournament_id' => ['nullable', 'exists:tournaments,id'],
            'discipline' => ['nullable', Rule::in(array_keys(self::DISCIPLINES))],
            'chef_user_id' => ['nullable', Rule::exists('users', 'id')],
        ]);
    }
}
