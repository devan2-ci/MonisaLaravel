<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use Illuminate\Database\Seeder;

class MenuRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $superadmin = Role::where('name', 'superadmin')->firstOrFail();
        $admin = Role::where('name', 'admin')->firstOrFail();

        $roleAssignments = [
            'menus.index' => [$superadmin],
            'roles.index' => [$superadmin],
            'schools.index' => [$superadmin],
            'admins.index' => [$superadmin],
            'mapels.index' => [$superadmin],
            'majors.index' => [$superadmin],
            'my-school.index' => [$admin],
            'facilities.index' => [$admin],
            'galleries.index' => [$admin],
            'students.index' => [$admin],
            'teachers.index' => [$admin],
            'school_mapel.index' => [$admin],
            'school_majors.index' => [$admin],
            'rombels.index' => [$admin],
            'attendances.index' => [$admin],
            'lesson-periods.index' => [$admin],
            'teacher-schedules.index' => [$admin],
            'guardians.index' => [$admin],
        ];

        foreach ($roleAssignments as $route => $roles) {
            Menu::where('route', $route)->firstOrFail()->roles()->sync(
                collect($roles)->pluck('id')->all()
            );
        }

        Menu::where('route', 'fasilities.index')->delete();

        $groupAssignments = [
            'Settings' => [$superadmin],
            'User Management' => [$superadmin],
            'School Management' => [$admin],
        ];

        foreach ($groupAssignments as $name => $roles) {
            Menu::whereNull('route')
                ->whereNull('parent_id')
                ->where('name', $name)
                ->firstOrFail()
                ->roles()
                ->sync(collect($roles)->pluck('id')->all());
        }
    }
}
