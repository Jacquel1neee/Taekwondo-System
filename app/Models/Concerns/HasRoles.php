<?php

namespace App\Models\Concerns;

use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

trait HasRoles
{
    /** @var Collection<int, string>|null */
    private ?Collection $permissionSlugs = null;

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot('tournament_id')->withTimestamps();
    }

    public function hasRole(string|array $slugs): bool
    {
        $slugs = (array) $slugs;

        return $this->roles->contains(fn (Role $role) => in_array($role->slug, $slugs, true));
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    public function hasPermission(string $slug): bool
    {
        return $this->permissionSlugs()->contains($slug);
    }

    public function assignRole(string $slug, ?int $tournamentId = null): void
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();

        $this->roles()->wherePivot('tournament_id', $tournamentId)->syncWithoutDetaching([
            $role->id => ['tournament_id' => $tournamentId],
        ]);

        $this->unsetRelation('roles');
        $this->permissionSlugs = null;
    }

    /** @return Collection<int, string> */
    private function permissionSlugs(): Collection
    {
        return $this->permissionSlugs ??= $this->roles()
            ->with('permissions:id,slug')
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values();
    }
}
