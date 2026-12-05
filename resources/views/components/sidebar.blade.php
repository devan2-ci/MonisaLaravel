@php
    $roleIds = auth()->user()->roles->modelKeys();

    $hasAccessibleChildren = function ($query) use ($roleIds) {
        $query->where('is_active', true)
            ->whereHas('roles', fn ($roles) => $roles->whereKey($roleIds));
    };

    $menus = \App\Models\Menu::query()
        ->whereNull('parent_id')
        ->where('is_active', true)
        ->where(function ($query) {
            $query->whereNull('route')
                ->orWhere('route', '!=', 'dashboard.index');
        })
        ->where(function ($query) use ($roleIds, $hasAccessibleChildren) {
            $query->where(function ($directMenu) use ($roleIds) {
                $directMenu->whereNotNull('route')
                    ->whereHas('roles', fn ($roles) => $roles->whereKey($roleIds));
            })->orWhereHas('children', $hasAccessibleChildren);
        })
        ->with([
            'children' => function ($query) use ($hasAccessibleChildren) {
                $hasAccessibleChildren($query);
                $query->orderBy('order')->orderBy('id');
            },
        ])
        ->orderBy('order')
        ->orderBy('id')
        ->get();
@endphp

<aside
    class="navbar navbar-vertical navbar-expand-lg"
    data-bs-theme="light"
    :class="{ 'sidebar-mobile-open': mobileSidebarOpen }"
>
    <div class="container-fluid">
        <h1 class="navbar-brand navbar-brand-autodark">
            <a
                href="{{ auth()->user()->hasRole('admin') ? route('my-school.index') : route('dashboard.index') }}"
                class="d-flex align-items-center gap-2"
            >
                <img src="{{ asset('assets/media/logos/monisa-logo.svg') }}" height="32" alt="Monisa">
            </a>
        </h1>

        <div class="navbar-collapse" id="sidebar-menu">
            <div class="navbar-nav pt-lg-3">
                @foreach($menus as $menu)
                    <x-menu-item :menu="$menu" />
                @endforeach
            </div>

            <div class="mt-auto py-3">
                <form action="{{ route('auth.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-light w-100">
                        <i class="fa-solid fa-right-from-bracket me-2" aria-hidden="true"></i>
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>
