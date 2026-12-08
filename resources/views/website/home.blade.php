@extends('layouts.site')
@section('title', 'Hospital care and appointments')
@section('content')
<section class="hero"><div class="wrap hero-grid">
    <div class="hero-copy">
        <span class="eyebrow"><span></span> Hospital services & appointments</span>
        <h1>{{ $settings['tagline'] ?? 'Find the right care, closer to home.' }}</h1>
        <p>{{ $settings['intro'] ?? 'Explore hospital departments, find a doctor, and manage your appointments in one secure place.' }}</p>
        <div class="actions"><a class="btn primary" href="{{ route('booking') }}"><x-icon name="calendar"/>Book an appointment</a><a class="btn secondary" href="{{ route('site.doctors') }}">Find a doctor</a></div>
    </div>
    <div class="hero-photo">
        <x-image :path="$settings['hero_image'] ?? 'consultation.jpg'" alt="Healthcare professional discussing care with a patient" :eager="true"/>
        <div class="photo-chip"><span class="soft-icon"><x-icon name="health"/></span><span><strong>Plan your next visit</strong><small>Choose a department, doctor and time</small></span></div>
    </div>
</div></section>
<section class="quick-access"><div class="wrap quick-grid">
    @foreach([['team','Find a specialist','Browse the doctor directory','site.doctors'],['health','Explore departments','Find the service you need','site.departments'],['shield','Patient portal','Manage your care and records','login']] as [$icon,$title,$desc,$route])
    <a class="quick-link" href="{{ auth()->check() && $route === 'login' ? route('dashboard') : route($route) }}"><span class="soft-icon"><x-icon :name="$icon"/></span><span><strong>{{ $title }}</strong><small>{{ $desc }}</small></span></a>
    @endforeach
</div></section>
<section class="section wrap">
    <div class="section-head"><div><p class="kicker">Care directory</p><h2>Explore our departments</h2><p>Start with a department to find doctors and appointment options.</p></div><a class="btn secondary" href="{{ route('site.departments') }}">All departments</a></div>
    <div class="cards three">@forelse($departments as $department)
        <article class="card department-card">@if($department->image)<x-image :path="$department->image" alt=""/>@endif<div class="card-content"><span class="soft-icon"><x-icon/></span><h3>{{ $department->name }}</h3><p>{{ \Illuminate\Support\Str::limit($department->description, 150) }}</p><a class="text-link" href="{{ route('site.doctors',['department'=>$department->id]) }}">View doctors</a></div></article>
    @empty<p>Department information will appear here as it is published.</p>@endforelse</div>
</section>
<section class="section soft"><div class="wrap split">
    <x-image path="care.jpg" class="support-photo" alt="A clinician checks a patient’s blood pressure"/>
    <div><p class="kicker">Planning your care</p><h2>Know what to expect before you arrive</h2>
    <p>Look up healthcare services, check doctor availability, and request a visit. Sign in to see appointment updates and the information your care team shares with you.</p>
    <ul class="checklist"><li>Clinic and specialty appointments</li><li>Secure access to shared records and prescriptions</li><li>Invoice and payment history</li></ul><a class="btn primary" href="{{ route('site.about') }}">About the hospital</a></div>
</div></section>
@if($services->isNotEmpty())<section class="section wrap"><div class="section-head"><div><p class="kicker">Healthcare services</p><h2>Services and treatment</h2></div><a class="btn secondary" href="{{ route('site.services') }}">All services</a></div>@include('website.entries',['rows'=>$services])</section>@endif
<section class="section wrap"><div class="section-head"><div><p class="kicker">Healthcare team</p><h2>Find your doctor</h2></div><a class="btn secondary" href="{{ route('site.doctors') }}">Doctor directory</a></div>
@include('website.doctor-grid', ['rows'=>$doctors])</section>

<section class="section soft"><div class="wrap"><p class="kicker">Facilities</p><h2>Plan your time at the hospital</h2>
@if($gallery->isNotEmpty()) @include('website.entries',['rows'=>$gallery])
@else
<div class="split"><x-image path="facility.jpg" class="support-photo" alt="Illustrative photograph of a hospital corridor"/>
<div><h3>Visiting and access</h3><p>Contact the hospital to ask about entrances, accessibility, parking and visiting hours before your appointment.</p><a class="btn secondary" href="{{ route('site.contact') }}">Contact the hospital</a></div></div>
@endif
</div></section>
@if($testimonials->isNotEmpty())<section class="section wrap"><h2>Patient experiences</h2>@include('website.entries',['rows'=>$testimonials])</section>@endif
<section class="section emergency-band"><div class="wrap section-head"><div><p class="kicker">Urgent help</p><h2>Emergency information</h2><p>{{ $settings['emergency'] ?? 'For a medical emergency, call your local emergency service.' }}</p></div><a class="btn white" href="{{ route('site.emergency') }}">Emergency information</a></div></section>
@endsection
