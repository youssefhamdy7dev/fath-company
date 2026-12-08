@props(['label', 'icon' => null, 'color' => 'secondary', 'routes' => []])

@php
    $active = count($routes) > 0 && request()->routeIs(...$routes);
@endphp

<li class="nav-item dropdown nav-dropdown">
    <a class="nav-link dropdown-toggle {{ $active ? 'active fw-bold text-white' : 'text-secondary' }}" href="#"
        role="button" data-bs-toggle="dropdown" aria-expanded="false">

        @if ($icon)
            <i class="bi {{ $icon }} me-1 text-{{ $color }}"></i>
        @endif

        {{ $label }}
    </a>

    <ul class="dropdown-menu dropdown-menu-end">
        {{ $slot }}
    </ul>
</li>

@once
    <style>
        /* Dropdown Menu */
        .nav-dropdown>.dropdown-menu {
            background-color: #212529;
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
            min-width: 190px;
            padding: 0.4rem 0;
            border-radius: 0.65rem;
        }

        /* Smooth Fade Animation */
        @keyframes dropdownFade {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Open on Hover */
        @media (min-width: 992px) {

            .nav-dropdown:hover>.dropdown-menu,
            .nav-dropdown:focus-within>.dropdown-menu {
                display: block;
                animation: dropdownFade 0.25s ease-in-out;
            }
        }

        /* Smooth Link Hover */
        .nav-dropdown .dropdown-menu .nav-link,
        .nav-dropdown .dropdown-menu .dropdown-item {
            transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out;
        }

        .nav-dropdown .dropdown-menu .nav-link:hover,
        .nav-dropdown .dropdown-menu .dropdown-item:hover {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* Dropdown Arrow */
        .nav-dropdown>.dropdown-toggle::after {
            transition: transform 0.25s ease-in-out;
        }

        @media (min-width: 992px) {
            .nav-dropdown:hover>.dropdown-toggle::after {
                transform: rotate(180deg);
            }
        }
    </style>
@endonce
