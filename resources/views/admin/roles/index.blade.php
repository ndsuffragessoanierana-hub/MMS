@extends('layouts.app')
@section('title', 'Rôles & accès')

@section('content')
<div class="p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Rôles</h4>
    <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Nouveau rôle
    </a>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
    <table class="table table-sm table-striped align-middle mb-0">
      <thead class="table-light">
        <tr><th>Rôle</th><th>Description</th><th>Utilisateurs</th><th>Menus</th><th></th></tr>
      </thead>
      <tbody>
      @foreach($roles as $r)
        @php $isAdminRole = strcasecmp($r->nom, 'admin') === 0; @endphp
        <tr>
          <td>
            <strong>{{ $r->nom }}</strong>
            @if($r->systeme || $isAdminRole)<span class="badge bg-dark">système</span>@endif
          </td>
          <td>{{ $r->description }}</td>
          <td>{{ $r->users_count }}</td>
          <td>{{ $isAdminRole ? 'Tous' : $r->menus_count }}</td>
          <td class="text-end text-nowrap">
            @unless($isAdminRole)
              <a href="{{ route('admin.roles.menus', $r) }}" class="btn btn-sm btn-success">
                <i class="bi bi-key-fill"></i> Accès
              </a>
              <a href="{{ route('admin.roles.edit', $r) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
              <form method="POST" action="{{ route('admin.roles.destroy', $r) }}" class="d-inline"
                    onsubmit="return confirm('Supprimer ce rôle ?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">Supprimer</button>
              </form>
            @endunless
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
    </div>
  </div>
</div>
@endsection