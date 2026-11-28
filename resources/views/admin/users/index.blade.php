

// =============================================================================
// ECAR Masina Maria Mpanampy — Model User
// FICHIER : app/Models/User.php
// =============================================================================

@extends('layouts.app')
@section('title', 'Utilisateurs')

@section('content')
<div class="p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Utilisateurs</h4>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Nouvel utilisateur
    </a>
  </div>

  <div class="card border-0 shadow-sm">
    <table class="table table-sm table-striped align-middle mb-0">
      <thead class="table-light">
        <tr><th>Nom</th><th>Email</th><th>Rôles</th><th class="text-center">Actif</th><th></th></tr>
      </thead>
      <tbody>
      @foreach($users as $u)
        <tr>
          <td>{{ $u->name }}</td>
          <td>{{ $u->email }}</td>
          <td>
            @forelse($u->roles as $r)
              <span class="badge bg-secondary">{{ $r->nom }}</span>
            @empty
              <span class="text-muted small">aucun</span>
            @endforelse
          </td>
          <td class="text-center">{!! $u->actif ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle-fill text-danger"></i>' !!}</td>
          <td class="text-end">
            <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
            @if($u->id !== auth()->id())
            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="d-inline"
                  onsubmit="return confirm('Supprimer cet utilisateur ?')">
              @csrf @method('DELETE')
              <button class="btn btn-sm btn-outline-danger">Supprimer</button>
            </form>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>

  <div class="mt-3">{{ $users->links() }}</div>
</div>
@endsection