@php($actor = auth()->user())
@php($role = $actor->role)
@php($brand = \App\Support\Hospital::settings())
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>@yield('title', 'Dashboard') | {{ $brand['name'] ?? 'Hospital Portal' }}</title>
@vite(['resources/css/app.css','resources/js/app.js'])
</head><body class="portal">
<a class="skip" href="#main-content">Skip to content</a>
<div class="portal-grid"><aside class="sidebar">
    <a class="brand" href="{{ route('dashboard') }}">@if(!empty($brand['logo']))<img class="logo" src="{{ route('media',basename($brand['logo'])) }}" alt="">@else<span class="brand-icon" aria-hidden="true">✚</span>@endif<span>{{ $brand['name'] ?? 'Hospital Portal' }}<small>{{ ucfirst($role) }} portal</small></span></a>
    <button class="btn secondary nav-toggle" type="button" data-menu aria-controls="portal-nav" aria-expanded="false">Menu</button>
    <nav id="portal-nav" aria-label="Portal navigation">
        <span class="sidebar-label">Workspace</span>
        <a @if(request()->routeIs('dashboard.*')) aria-current="page" @endif href="{{ route('dashboard') }}">Overview</a>
        <a href="{{ route('patients.index') }}">{{ $role === 'patient' ? 'My patient profile' : 'Patients' }}</a>
        @if($role !== 'nurse')<a href="{{ route('appointments.index') }}">Appointments</a>@endif
        @if(in_array($role,['doctor','nurse','patient']))<a href="{{ route('clinical') }}">Records & prescriptions</a>@endif
        @if(in_array($role,['administrator','receptionist','patient']))<a href="{{ route('billing') }}">Billing & payments</a>@endif
        @if($role === 'administrator')
            <span class="sidebar-label">Administration</span>
            <a href="{{ route('staff.index') }}">Staff accounts</a><a href="{{ route('departments.index') }}">Departments</a>
            <a href="{{ route('reports') }}">Reports</a><a href="{{ route('content.index') }}">Website content</a>
            <a href="{{ route('settings') }}">Hospital settings</a><a href="{{ route('inbox') }}">Contact inbox</a>
        @endif
        <span class="sidebar-label">Account</span><a href="{{ route('account') }}">Account settings</a><a href="{{ route('home') }}">Public website</a>
    </nav>
</aside><div class="portal-body">
    <header class="portal-top"><span class="portal-context">Hospital management</span>
        <div class="user-tools"><a class="notification" href="{{ route('notifications') }}" aria-label="Notifications, {{ $unread = $actor->unreadNotifications()->count() }} unread">
            <x-icon name="bell"/><span>{{ $unread }}</span></a>
            <span class="user-name">{{ $actor->name }}</span><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn secondary small">Sign out</button></form>
        </div>
    </header>
    <main id="main-content" class="portal-main">@include('shared.feedback') @yield('content')</main>
</div></div>
</body></html>
