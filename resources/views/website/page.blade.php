@extends('layouts.site')
@php($titles = ['about'=>'About the hospital','departments'=>'Medical departments','doctors'=>'Find a doctor','services'=>'Services and treatments','contact'=>'Contact the hospital','faq'=>'Frequently asked questions','privacy'=>'Privacy policy','terms'=>'Terms and conditions','emergency'=>'Emergency information'])
@section('title', $titles[$page])
@section('content')
<header class="page-banner"><div class="wrap"><a href="{{ route('home') }}">Home</a><h1>{{ $titles[$page] }}</h1>
@if($page === 'doctors')<p>Browse the directory by department and check availability.</p>@endif</div></header>
<section class="section wrap">
@switch($page)
@case('about')
<div class="split"><x-image path="consultation.jpg" class="support-photo" alt="Hospital consultation"/><div><h2>Our hospital</h2><p class="preserve">{{ $settings['about'] ?? 'Explore available services and choose the right department for your visit.' }}</p>
@foreach(['mission'=>'Mission','vision'=>'Vision','values'=>'Core values'] as $key=>$label)@if(!empty($settings[$key]))<h3>{{ $label }}</h3><p class="preserve">{{ $settings[$key] }}</p>@endif @endforeach</div></div>

<h2 class="space-top">Hospital facilities</h2>
@if($rows->isNotEmpty())@include('website.entries')@else<p>Ask the hospital about access, parking and facilities for your visit.</p><a href="{{ route('site.contact') }}">Contact the hospital</a>@endif
<h2 class="space-top">Healthcare team</h2>@include('website.doctor-grid', ['rows'=>$doctors])
@break
@case('departments')
<div class="cards three">@forelse($rows as $department)<article class="card"><x-image :path="$department->image" alt=""/><div class="card-content"><span class="soft-icon"><x-icon/></span><h2>{{ $department->name }}</h2><p>{{ $department->description }}</p><a class="text-link" href="{{ route('site.doctors',['department'=>$department->id]) }}">Find a doctor</a></div></article>@empty<p>Departments will appear here as they are published.</p>@endforelse</div>
{{ $rows->links('shared.pagination') }} @break
@case('doctors')
<form class="filters" method="GET"><label>Department<select name="department"><option value="">All departments</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>@endforeach</select></label><button class="btn secondary">Apply filter</button></form>
@include('website.doctor-grid') {{ $rows->links('shared.pagination') }} @break
@case('services') @include('website.entries') {{ $rows->links('shared.pagination') }} @break
@case('contact')
<div class="split aligned"><div class="card card-content"><h2>Send a message</h2><p>Use this form for general enquiries. For clinical details, use your secure portal or contact your care team.</p>
<form method="POST" action="{{ route('contact.send') }}" class="stack">@csrf
<label>Name<input name="name" value="{{ old('name') }}" required maxlength="150" autocomplete="name"></label>
<label>Email<input name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></label>
<label>Message<textarea name="message" rows="5" required maxlength="3000">{{ old('message') }}</textarea></label><button class="btn primary">Send message</button></form></div>
<div><h2>Address and opening hours</h2>@foreach(['address','phone','email','hours'] as $key)@if(!empty($settings[$key]))<p>{{ $settings[$key] }}</p>@endif @endforeach
@if(!empty($settings['map_url']))<a class="btn secondary" href="{{ $settings['map_url'] }}" rel="noopener noreferrer">Open location map</a>@endif</div></div>
@break
@case('faq')
<div class="narrow">@forelse($rows as $row)<details class="card faq"><summary>{{ $row->title }}</summary><p>{{ $row->body }}</p></details>@empty<p>Contact the hospital for help with your visit.</p>@endforelse</div>@break
@case('emergency')
<div class="narrow"><p class="lead preserve">{{ $settings['emergency_text'] ?? 'For a medical emergency, call your local emergency service. The appointment form is for routine visits.' }}</p>
@if(!empty($settings['emergency']))<a class="btn primary" href="tel:{{ preg_replace('/[^+0-9]/','',$settings['emergency']) }}">{{ $settings['emergency'] }}</a>@endif</div>@break
@default
<div class="narrow"><p class="lead preserve">{{ $settings[$page] ?? 'Please contact the hospital for its current approved policy.' }}</p><a class="text-link" href="{{ route('site.contact') }}">Contact the hospital</a></div>
@endswitch
</section>
@endsection
