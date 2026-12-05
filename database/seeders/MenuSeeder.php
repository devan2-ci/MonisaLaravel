<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $dashboard = Menu::withTrashed()->where('route', 'dashboard.index')->first();

        if ($dashboard) {
            $dashboard->roles()->detach();
            $dashboard->delete();
        }

        $saveMenu = function (array $attributes, ?Menu $parent = null): Menu {
            $query = Menu::withTrashed();

            if ($attributes['route']) {
                $query->where('route', $attributes['route']);
            } else {
                $query->whereNull('route')
                    ->whereNull('parent_id')
                    ->where('name', $attributes['name']);
            }

            $menu = $query->first() ?? new Menu;
            $menu->fill($attributes);
            $menu->parent_id = $parent?->id;
            $menu->deleted_at = null;
            $menu->save();

            return $menu;
        };

        $settings = $saveMenu([
            'name' => 'Settings',
            'route' => null,
            'icon' => 'fa-solid fa-gear',
            'order' => 2,
            'is_active' => true,
        ]);

        $users = $saveMenu([
            'name' => 'User Management',
            'route' => null,
            'icon' => 'fa-solid fa-users',
            'order' => 3,
            'is_active' => true,
        ]);

        $school = $saveMenu([
            'name' => 'School Management',
            'route' => null,
            'icon' => 'fa-solid fa-school',
            'order' => 4,
            'is_active' => true,
        ]);

        $platformLinks = [
            ['Menus', 'menus.index', 'fa-solid fa-list'],
            ['Roles', 'roles.index', 'fa-solid fa-user-shield'],
        ];

        foreach ($platformLinks as $index => [$name, $route, $icon]) {
            $saveMenu([
                'name' => $name,
                'route' => $route,
                'icon' => $icon,
                'order' => $index + 1,
                'is_active' => true,
            ], $settings);
        }

        $userLinks = [
            ['Schools', 'schools.index', 'fa-solid fa-school'],
            ['Admins', 'admins.index', 'fa-solid fa-user-tie'],
            ['Subjects', 'mapels.index', 'fa-solid fa-book'],
            ['Majors', 'majors.index', 'fa-solid fa-graduation-cap'],
        ];

        foreach ($userLinks as $index => [$name, $route, $icon]) {
            $saveMenu([
                'name' => $name,
                'route' => $route,
                'icon' => $icon,
                'order' => $index + 1,
                'is_active' => true,
            ], $users);
        }

        $schoolLinks = [
            ['School Profile', 'my-school.index', 'fa-solid fa-building'],
            ['Facilities', 'facilities.index', 'fa-solid fa-house-chimney'],
            ['Galleries', 'galleries.index', 'fa-solid fa-images'],
            ['Students', 'students.index', 'fa-solid fa-user-graduate'],
            ['Teachers', 'teachers.index', 'fa-solid fa-chalkboard-user'],
            ['Subjects', 'school_mapel.index', 'fa-solid fa-book-open'],
            ['School Majors', 'school_majors.index', 'fa-solid fa-layer-group'],
            ['Classes', 'rombels.index', 'fa-solid fa-people-roof'],
            ['Attendance', 'attendances.index', 'fa-solid fa-calendar-check'],
            ['Lesson Periods', 'lesson-periods.index', 'fa-solid fa-clock'],
            ['Teacher Schedules', 'teacher-schedules.index', 'fa-solid fa-calendar-days'],
            ['Guardians', 'guardians.index', 'fa-solid fa-people-group'],
        ];

        foreach ($schoolLinks as $index => [$name, $route, $icon]) {
            $saveMenu([
                'name' => $name,
                'route' => $route,
                'icon' => $icon,
                'order' => $index + 1,
                'is_active' => true,
            ], $school);
        }
    }
}
