<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ICT Inventory')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/ict-inventory-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
</head>
<body class="@yield('body-class') @auth has-sidebar @endauth">
@if (request()->routeIs('dashboard', 'equipment.*', 'notifications.*', 'preventive-maintenance.*') && (session()->has('success') || session()->has('warning') || $errors->any()))
    <div class="toast-container" role="region" aria-label="Notifications">
        @if (session()->has('success'))
            <div class="toast toast-success" role="status" data-toast data-toast-autohide="true">
                <p>{{ session('success') }}</p>
                <button class="toast-close" type="button" aria-label="Dismiss notification" data-toast-dismiss>&times;</button>
            </div>
        @endif
        @if (session()->has('warning'))
            <div class="toast toast-warning" role="status" data-toast>
                <p>{{ session('warning') }}</p>
                <button class="toast-close" type="button" aria-label="Dismiss notification" data-toast-dismiss>&times;</button>
            </div>
        @endif
        @if ($errors->any())
            <div class="toast toast-error" role="alert" data-toast>
                <div>
                    <strong>Please check the form and try again.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button class="toast-close" type="button" aria-label="Dismiss notification" data-toast-dismiss>&times;</button>
            </div>
        @endif
    </div>
@endif
@auth
    <button class="sidebar-toggle" type="button" aria-controls="app-sidebar" aria-expanded="false" aria-label="Open navigation menu" data-sidebar-toggle>
        <span aria-hidden="true">☰</span>
        <span>Menu</span>
    </button>
    <button class="sidebar-backdrop" type="button" aria-label="Close navigation menu" data-sidebar-close hidden></button>
    <aside id="app-sidebar" data-sidebar>
        <h2>BWC ICT Inventory</h2>
        <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
        <a class="{{ request()->routeIs('equipment.index') ? 'active' : '' }}" href="{{ route('equipment.index') }}">Assets Directory</a>
        <button type="button" class="sidebar-modal-button" data-modal-url="{{ route('equipment.create') }}" data-modal-title="Add Asset">＋ Add Asset</button>
        <a class="{{ request()->routeIs('maintenance') ? 'active' : '' }}" href="{{ route('maintenance') }}">🔧 Maintenance &amp; Repairs</a>
        <details class="sidebar-dropdown"{{ request()->routeIs('preventive-maintenance.*') ? ' open' : '' }}>
            <summary>Preventive Maintenance</summary>
            <div class="sidebar-dropdown-items">
                <a class="{{ request()->routeIs('preventive-maintenance.*') && request()->route('type') === 'desktop' ? 'active' : '' }}" href="{{ route('preventive-maintenance.index', 'desktop') }}">Desktop Checklist</a>
                <a class="{{ request()->routeIs('preventive-maintenance.*') && request()->route('type') === 'printer-scanner' ? 'active' : '' }}" href="{{ route('preventive-maintenance.index', 'printer-scanner') }}">Printer &amp; Scanner Checklist</a>
                <a class="{{ request()->routeIs('preventive-maintenance.*') && request()->route('type') === 'laptop' ? 'active' : '' }}" href="{{ route('preventive-maintenance.index', 'laptop') }}">Laptop Checklist</a>
            </div>
        </details>
        <a class="notification-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">
            <span>🔔 Notifications</span>
            @if ($unreadNotificationCount > 0)
                <span class="notification-count" aria-label="{{ $unreadNotificationCount }} unread notifications">
                    {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                </span>
            @endif
        </a>
        <a class="{{ request()->routeIs('profile','profile.edit') ? 'active' : '' }}" href="{{ route('profile') }}">◎ My Profile</a>
        <form method="POST" action="{{ route('logout') }}" class="logout">
            @csrf
            <button type="submit">Logout</button>
        </form>
    </aside>
@endauth
<main>
    @yield('content')
</main>
@auth
    <dialog class="form-modal" data-form-modal aria-labelledby="form-modal-title">
        <div class="form-modal-header">
            <h2 id="form-modal-title" data-form-modal-title>Form</h2>
            <button type="button" class="form-modal-close" data-form-modal-close aria-label="Close">&times;</button>
        </div>
        <div class="form-modal-content" data-form-modal-content>
            <p>Loading...</p>
        </div>
    </dialog>
@endauth
@auth
    <dialog
        class="confirm-dialog"
        data-confirm-dialog
        aria-labelledby="confirm-dialog-title"
        aria-describedby="confirm-dialog-message"
    >
        <div class="confirm-dialog-heading">
            <span class="confirm-dialog-icon" aria-hidden="true">!</span>
            <h2 id="confirm-dialog-title" data-confirm-title>Confirm deletion</h2>
        </div>
        <p id="confirm-dialog-message" data-confirm-message></p>
        <div class="confirm-dialog-actions">
            <button class="btn" type="button" data-confirm-cancel>Cancel</button>
            <button class="btn danger" type="button" data-confirm-submit>Delete</button>
        </div>
    </dialog>
@endauth
<script src="{{ asset('js/toasts.js') }}" defer></script>
<script src="{{ asset('js/sidebar.js') }}" defer></script>
<script src="{{ asset('js/confirmations.js') }}" defer></script>
<script src="{{ asset('js/modal-forms.js') }}" defer></script>
<script src="{{ asset('js/equipment-form.js') }}" defer></script>
<script src="{{ asset('js/preventive-maintenance-form.js') }}" defer></script>
</body>
</html>
