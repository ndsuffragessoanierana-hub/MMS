@extends('layouts.app')
@section('title', $role->exists ? 'Modifier rôle' : 'Nouveau rôle')

@section('content')
@php $edit = $role->exists; @endphp
<div class="p-3">
  <h4 class="mb-3">{{ $edit ? 'Modifier' : 'Nouveau' }} rôle</h4>

  <form method="POST"
        action="{{ $edit ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
        class="card border-0 shadow-sm p-3" style="max-width:520px">
    @csrf
    @if($edit) @method('PUT') @endif

    <div class="mb-3">
      <label class="form-label">Nom</label>
      <input name="nom" class="form-control" value="{{ old('nom', $role->nom) }}" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Description</label>
      <input name="description" class="form-control" value="{{ old('description', $role->description) }}">
    </div>

    <div>
      <button class="btn btn-primary">Enregistrer</button>
      <a href="{{ route('admin.roles.index') }}" class="btn btn-link">Annuler</a>
    </div>
  </form>
</div>
@endsection