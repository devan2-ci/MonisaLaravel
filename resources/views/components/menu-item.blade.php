@props([
    'menu'
])

@php
    $hasChildren = $menu->children->isNotEmpty();
    $isActive = $menu->route && request()->routeIs($menu->route);
    $isActive = $isActive || $menu->children->contains(
        fn ($child) => $child->route && request()->routeIs($child->route)
    );
@endphp

@if($hasChildren)
    <div class="nav-item" x-data="{ open: @js($isActive) }">
        <button
            type="button"
            class="nav-link {{ $isActive ? 'active' : '' }}"
            @click="open = !open"
            :aria-expanded="open.toString()"
            aria-controls="menu-children-{{ $menu->id }}"
        >
            @if($menu->icon)
                <span class="nav-link-icon">
                    <i class="{{ $menu->icon }}" aria-hidden="true"></i>
                </span>
            @endif
            <span class="nav-link-title">{{ $menu->name }}</span>
            <span class="nav-link-icon ms-auto">
                <i class="fa-solid fa-chevron-down nav-link-chevron" :class="{ 'rotate-180': open }" aria-hidden="true"></i>
            </span>
        </button>

        <div
            x-cloak
            x-show="open"
            x-transition
            id="menu-children-{{ $menu->id }}"
            class="menu-children"
        >
            <div class="nav nav-sm flex-column">
                @foreach($menu->children as $child)
                    @php
                        $href = $child->route && Route::has($child->route)
                            ? route($child->route)
                            : '#';
                        $childIsActive = $child->route && request()->routeIs($child->route);
                    @endphp

                    <a
                        href="{{ $href }}"
                        class="nav-link {{ $childIsActive ? 'active' : '' }}"
                        @if($childIsActive) aria-current="page" @endif
                    >
                        @if($child->icon)
                            <span class="nav-link-icon">
                                <i class="{{ $child->icon }}" aria-hidden="true"></i>
                            </span>
                        @endif
                        <span class="nav-link-title">{{ $child->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@else
    @php
        $href = $menu->route && Route::has($menu->route)
            ? route($menu->route)
            : '#';
    @endphp

    <a
        href="{{ $href }}"
        class="nav-link {{ $isActive ? 'active' : '' }}"
        @if($isActive) aria-current="page" @endif
    >
        @if($menu->icon)
            <span class="nav-link-icon">
                <i class="{{ $menu->icon }}" aria-hidden="true"></i>
            </span>
        @endif
        <span class="nav-link-title">{{ $menu->name }}</span>
    </a>
@endif
