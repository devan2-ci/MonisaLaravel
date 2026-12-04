<header class="navbar navbar-expand-md d-print-none app-header">
    <div class="container-fluid">
        <div class="d-flex align-items-center gap-3">
            <button
                type="button"
                class="btn btn-icon btn-ghost-secondary app-menu-toggle"
                @click="window.innerWidth < 992 ? mobileSidebarOpen = !mobileSidebarOpen : sidebarCollapsed = !sidebarCollapsed"
                :aria-expanded="(window.innerWidth < 992 ? mobileSidebarOpen : !sidebarCollapsed).toString()"
                aria-controls="sidebar-menu"
                aria-label="Toggle navigation"
            >
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <a class="app-brand" href="{{ auth()->user()->hasRole('admin') ? route('my-school.index') : route('dashboard.index') }}">
                Monisa
            </a>
        </div>

        <div class="navbar-nav flex-row align-items-center gap-3 ms-auto">
            <button type="button" class="btn btn-icon btn-ghost-secondary app-notification" aria-label="Notifications">
                <i class="fa-regular fa-bell" aria-hidden="true"></i>
                <span class="app-notification-indicator" aria-hidden="true"></span>
            </button>

            <div class="nav-item dropdown">
                <a
                    href="#"
                    class="nav-link d-flex align-items-center lh-1 text-reset p-0 app-profile-toggle"
                    data-bs-toggle="dropdown"
                    aria-label="Open account menu"
                    aria-expanded="false"
                >
                    <span class="avatar avatar-sm">
                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <div class="d-none d-xl-block ps-2">
                        <div>{{ auth()->user()->name }}</div>
                        <div class="mt-1 small text-secondary">{{ auth()->user()->email }}</div>
                    </div>
                    <i class="fa-solid fa-chevron-down ms-2 small" aria-hidden="true"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                    <div class="app-profile-details">
                        <div class="fw-semibold">{{ auth()->user()->name }}</div>
                        <div class="small text-secondary">{{ auth()->user()->email }}</div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <form action="{{ route('auth.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item">
                            <i class="fa-solid fa-right-from-bracket me-2" aria-hidden="true"></i>
                            Sign out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
