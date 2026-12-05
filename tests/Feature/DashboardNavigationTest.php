<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MenuRoleSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_the_admin_navigation(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(MenuSeeder::class);
        $this->seed(MenuRoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->actingAs($user)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('School Management')
            ->assertSee('Students')
            ->assertSee('Attendance')
            ->assertDontSee('Dashboard')
            ->assertSee('x-data="{ open: false }"', false);
    }

    public function test_seeded_navigation_is_assigned_to_the_correct_roles(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(MenuSeeder::class);
        $this->seed(MenuRoleSeeder::class);
        $this->seed(MenuSeeder::class);
        $this->seed(MenuRoleSeeder::class);

        $adminRoutes = $this->routesForRole('admin');
        $superadminRoutes = $this->routesForRole('superadmin');

        $this->assertEqualsCanonicalizing([
            'my-school.index',
            'facilities.index',
            'galleries.index',
            'students.index',
            'teachers.index',
            'school_mapel.index',
            'school_majors.index',
            'rombels.index',
            'attendances.index',
            'lesson-periods.index',
            'teacher-schedules.index',
            'guardians.index',
        ], $adminRoutes);

        $this->assertEqualsCanonicalizing([
            'menus.index',
            'roles.index',
            'schools.index',
            'admins.index',
            'mapels.index',
            'majors.index',
        ], $superadminRoutes);

        $this->assertDatabaseMissing('menus', ['route' => 'dashboard.index']);
    }

    public function test_admin_login_redirects_to_school_profile(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
        ]);
        $user->assignRole('admin');

        $this->post(route('auth.login'), [
            'email' => 'admin@example.test',
            'password' => 'password',
        ])->assertRedirect(route('my-school.index'));
    }

    private function routesForRole(string $roleName): array
    {
        $roleId = Role::where('name', $roleName)->value('id');

        return Menu::whereNotNull('route')
            ->whereHas('roles', fn ($query) => $query->whereKey($roleId))
            ->pluck('route')
            ->all();
    }
}
