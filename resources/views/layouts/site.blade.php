@php($brand = $settings ?? \App\Support\Hospital::settings())
@php($name = $brand['name'] ?? 'Hospital & Patient Care')
@php($nav = ['about'=>'About', 'departments'=>'Departments', 'doctors'=>'Doctors', 'services'=>'Services', 'contact'=>'Contact'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore hospital services, find a doctor, and book appointments online.">
    <title>@yield('title', 'Care and appointments') | {{ $name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a class="skip" href="#main-content">Skip to content</a>
<div class="utility"><div class="wrap utility-inner">
    <a href="{{ route('site.emergency') }}"><span aria-hidden="true">✚</span> Emergency information</a>
    <span>{{ $brand['hours'] ?? 'Plan your hospital visit' }}</span>
    <x-hospital-clock />
</div></div>
<header class="site-header">
    <div class="wrap site-nav">
        <a class="brand site-brand" href="{{ route('home') }}">
            @if(!empty($brand['logo']))
                <img class="logo" src="{{ route('media', basename($brand['logo'])) }}" alt="">
            @else
                <span class="brand-icon hospital-mark" aria-hidden="true"></span>
            @endif
            <span>{{ $name }}<small>Patient care & services</small></span>
        </a>
        <button type="button" class="btn secondary nav-toggle" aria-expanded="false" aria-controls="site-links" data-menu>
            <span class="menu-icon" aria-hidden="true"></span><span data-menu-label>Menu</span>
        </button>
        <nav id="site-links" aria-label="Main navigation">
            <ul class="site-nav-links">
                @foreach($nav as $slug => $label)
                    <li><a @if(request()->routeIs('site.'.$slug)) aria-current="page" @endif href="{{ route('site.'.$slug) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
            <div class="site-nav-actions">
                <a class="btn secondary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'My portal' : 'Login' }}</a>
                <a class="btn primary" href="{{ route('booking') }}">Book appointment</a>
            </div>
        </nav>
    </div>
</header>
<main id="main-content">
    @unless(request()->routeIs('register'))
        @include('shared.feedback')
    @endunless
    @yield('content')
</main>
<footer class="site-footer"><div class="wrap footer-grid">
    <section><a class="brand" href="{{ route('home') }}"><span class="brand-icon" aria-hidden="true">✚</span>{{ $name }}</a>
    <p>{{ $brand['address'] ?? 'Use the portal to manage appointments and access your care information.' }}</p></section>
    <section><h2>Plan a visit</h2><a href="{{ route('booking') }}">Book an appointment</a><a href="{{ route('site.doctors') }}">Find a doctor</a><a href="{{ route('site.faq') }}">Frequently asked questions</a></section>
    <section><h2>Contact</h2>@if(!empty($brand['phone']))<p>{{ $brand['phone'] }}</p>@endif
    @if(!empty($brand['email']))<a href="mailto:{{ $brand['email'] }}">{{ $brand['email'] }}</a>@endif
    <a href="{{ route('site.contact') }}">Send a message</a>
    @foreach(['facebook'=>'Facebook','instagram'=>'Instagram'] as $key=>$label)@if(!empty($brand[$key]))<a href="{{ $brand[$key] }}" rel="noopener noreferrer">{{ $label }}</a>@endif @endforeach
    </section>
</div><div class="wrap footer-bottom"><span>© {{ now()->year }} {{ $name }}</span><div><a href="{{ route('site.privacy') }}">Privacy</a><a href="{{ route('site.terms') }}">Terms</a></div></div></footer>
</body>
</html>
