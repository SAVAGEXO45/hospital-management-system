<div class="cards three">@forelse($rows as $doctor)<article class="card doctor-card">
    @if($doctor->image)<x-image :path="$doctor->image" :alt="$doctor->user->name"/>@else<div class="doctor-placeholder"><x-icon name="team"/></div>@endif
    <div class="card-content"><p class="kicker">{{ $doctor->department->name }}</p><h3>{{ $doctor->user->name }}</h3><p>{{ $doctor->specialization }} · {{ $doctor->experience }} years’ experience</p>
    <a class="text-link" href="{{ route('site.doctor', $doctor) }}">View profile and availability</a></div>
</article>@empty<p>No doctor profiles match this view. Contact the hospital for help choosing a specialist.</p>@endforelse</div>
