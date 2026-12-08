<div class="cards three">@forelse($rows as $row)<article class="card">
    <x-image :path="$row->image" alt=""/><div class="card-content"><h3>{{ $row->title }}</h3><p class="preserve">{{ $row->body }}</p></div>
</article>@empty<p>Information will appear here as it is published.</p>@endforelse</div>
