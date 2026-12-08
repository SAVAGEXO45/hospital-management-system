@extends('layouts.portal')
@section('title', 'Patients')
@section('content')
@php($role = auth()->user()->role)
<header class="portal-heading"><div><h1>{{ $role === 'patient' ? 'My patient profile' : 'Patients' }}</h1><p>{{ $role === 'nurse' ? 'Patients assigned to your nursing team.' : 'Open a patient profile to see permitted information.' }}</p></div>
@if(in_array($role,['administrator','receptionist']))<a class="btn primary" href="{{ route('patients.create') }}">Register patient</a>@endif</header>
@if($role !== 'patient')<form method="GET" class="filters"><label>Name or patient number<input name="q" value="{{ request('q') }}" maxlength="150"></label>
<label>Gender<select name="gender"><option value="">All</option>@foreach(['Female','Male','Other','Prefer not to say'] as $option)<option @selected(request('gender') === $option)>{{ $option }}</option>@endforeach</select></label><button class="btn secondary">Search</button></form>@endif
<div class="card table-wrap"><table><thead><tr><th>Patient</th><th>Patient number</th><th>Profile</th></tr></thead><tbody>
@forelse($patients as $patient)<tr><td>{{ $patient->name }}</td><td>{{ $patient->number }}</td><td><a href="{{ route('patients.show',$patient) }}">Open profile</a></td></tr>
@empty<tr><td colspan="3">No matching patients.</td></tr>@endforelse
</tbody></table></div>{{ $patients->links('shared.pagination') }}
@endsection
