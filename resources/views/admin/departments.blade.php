@extends('layouts.portal')
@section('title','Departments')
@section('content')
<header class="portal-heading"><div><h1>Departments</h1><p>Manage the public directory and staff departments.</p></div></header>
<details class="card card-content"><summary>Add department</summary>@include('admin.department-form',['department'=>null])</details>
<div class="cards two panel-gap">@foreach($departments as $department)<article class="card card-content">
<h2>{{ $department->name }}</h2><p>{{ $department->doctors_count }} doctors · {{ $department->published ? 'Published' : 'Hidden' }}</p>
<x-image :path="$department->image" alt="" class="profile-image"/>
<details><summary>Edit department</summary>@include('admin.department-form')</details>
<form method="POST" action="{{ route('departments.delete',$department) }}" class="panel-gap">@csrf @method('DELETE')<button class="btn danger small">Delete unused department</button></form></article>@endforeach</div>
@endsection
