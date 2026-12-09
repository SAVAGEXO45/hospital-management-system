<h2>{{ $role === 'nurse' ? 'Care history' : 'Nursing notes' }}</h2>
<ul class="row-list">@forelse($notes as $note)
<li><strong>{{ $note->nurse->user->name }} · <x-hospital-time :value="$note->created_at" /></strong>
<p>{{ $note->vitals }}</p><p class="preserve">{{ $note->notes }}</p></li>
@empty<li>No nursing notes.</li>@endforelse</ul>{{ $notes->links('shared.pagination') }}
