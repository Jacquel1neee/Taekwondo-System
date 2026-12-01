<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach (config('rbac.permissions') as $slug => [$name, $group]) {
                Permission::query()->updateOrCreate(['slug' => $slug], ['name' => $name, 'group' => $group]);
            }

            foreach (config('rbac.roles') as $slug => [$name, $description]) {
                $role = Role::query()->updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description]);

                $permissionIds = Permission::query()
                    ->whereIn('slug', config("rbac.role_permissions.{$slug}", []))
                    ->pluck('id');

                $role->permissions()->sync($permissionIds);
            }

            $this->seedSuperAdmin();
            $this->assignConfiguredChefs();
        });
    }

    private function seedSuperAdmin(): void
    {
        $email = env('ADMIN_EMAIL');

        if (! $email) {
            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::random(24);

        $admin = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => 'Super Admin', 'password' => $password],
        );

        if ($admin->wasRecentlyCreated && ! env('ADMIN_PASSWORD')) {
            $this->command?->info("Super Admin created: {$email} / {$password}");
        }

        $admin->assignRole(Role::SUPER_ADMIN);
    }

    private function assignConfiguredChefs(): void
    {
        User::query()
            ->whereIn('email', (array) config('chef.emails', []))
            ->each(fn (User $user) => $user->assignRole(Role::CHEF));
    }
}
