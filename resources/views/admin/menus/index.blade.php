@extends('layouts.app')
@section('title', 'Menus / pages')

@section('content')
<div class="p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Menus / pages</h4>
    <a href="{{ route('admin.menus.create') }}" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Nouveau menu
    </a>
  </div>

  <div class="card border-0 shadow-sm">
    <table class="table table-sm table-striped align-middle mb-0">
      <thead class="table-light">
        <tr><th>Ordre</th><th>Code</th><th>Libellé</th><th>Route</th><th>Parent</th><th class="text-center">Actif</th><th></th></tr>
      </thead>
      <tbody>
      @foreach($menus as $m)
        <tr>
          <td>{{ $m->ordre }}</td>
          <td><code>{{ $m->code }}</code></td>
          <td>{{ $m->libelle }}</td>
          <td class="small">{{ $m->route }}</td>
          <td>{{ $m->parent?->libelle }}</td>
          <td class="text-center">{!! $m->actif ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle-fill text-danger"></i>' !!}</td>
          <td class="text-end">
            <a href="{{ route('admin.menus.edit', $m) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
            <form method="POST" action="{{ route('admin.menus.destroy', $m) }}" class="d-inline"
                  onsubmit="return confirm('Supprimer ce menu ?')">
              @csrf @method('DELETE')
              <button class="btn btn-sm btn-outline-danger">Supprimer</button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection