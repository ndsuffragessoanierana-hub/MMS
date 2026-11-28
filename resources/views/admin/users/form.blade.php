@extends('layouts.app')
@section('title', $user->exists ? 'Modifier utilisateur' : 'Nouvel utilisateur')

@section('content')
@php
  $edit = $user->exists;
  $userRoles = old('roles', $user->roles->pluck('id')->toArray());
@endphp
<div class="p-3">
  <h4 class="mb-3">{{ $edit ? 'Modifier' : 'Nouvel' }} utilisateur</h4>

  <form method="POST"
        action="{{ $edit ? route('admin.users.update', $user) : route('admin.users.store') }}"
        class="card border-0 shadow-sm p-3" style="max-width:600px">
    @csrf
    @if($edit) @method('PUT') @endif

    <div class="mb-3">
      <label class="form-label">Nom</label>
      <input name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Mot de passe {{ $edit ? '(laisser vide pour ne pas changer)' : '' }}</label>
      <input type="password" name="password" class="form-control" {{ $edit ? '' : 'required' }}>
    </div>

    <div class="mb-3">
      <label class="form-label">Confirmation du mot de passe</label>
      <input type="password" name="password_confirmation" class="form-control">
    </div>

    <div class="mb-3">
      <label class="form-label d-block">Rôles</label>
      @foreach($roles as $r)
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $r->id }}"
                 id="role{{ $r->id }}" @checked(in_array($r->id, $userRoles))>
          <label class="form-check-label" for="role{{ $r->id }}">
            {{ $r->nom }} <small class="text-muted">{{ $r->description }}</small>
          </label>
        </div>
      @endforeach
    </div>

    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" name="actif" value="1" id="actif"
             @checked(old('actif', $edit ? $user->actif : true))>
      <label class="form-check-label" for="actif">Compte actif</label>
    </div>

    <div>
      <button class="btn btn-primary">Enregistrer</button>
      <a href="{{ route('admin.users.index') }}" class="btn btn-link">Annuler</a>
    </div>
  </form>
</div>
@endsection