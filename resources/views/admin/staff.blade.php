@extends('layouts.portal')
@section('title','Staff accounts')
@section('content')
<header class="portal-heading"><div><h1>Staff accounts</h1><p>Manage doctor, nurse and reception access.</p></div><a href="{{ route('staff.create') }}" class="btn primary">Add staff member</a></header>
<div class="card table-wrap"><table><thead><tr><th>Name</th><th>Role</th><th>Department</th><th>Account</th><th>Manage</th></tr></thead><tbody>
@forelse($staff as $member)<tr><td>{{ $member->name }}<br><small>{{ $member->email }}</small></td><td>{{ ucfirst($member->role) }}</td><td>{{ $member->doctor?->department->name ?? $member->nurse?->department->name ?? '—' }}</td><td>{{ $member->active ? 'Active' : 'Disabled' }}</td><td><a href="{{ route('staff.edit',$member) }}">Edit account</a></td></tr>
@empty<tr><td colspan="5">No staff accounts yet.</td></tr>@endforelse</tbody></table></div>{{ $staff->links('shared.pagination') }}
@endsection
