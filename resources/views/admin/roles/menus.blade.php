@extends('layouts.app')
@section('title', 'Accès du rôle ' . $role->nom)

@section('content')
<div class="p-3">
  <h4 class="mb-1">Accès du rôle : {{ $role->nom }}</h4>
  <p class="text-muted small">
    <strong>Voir</strong> : le menu apparaît et la page est consultable.
    <strong>Modifier</strong> : création, modification et suppression autorisées (sinon lecture seule).
  </p>

  <form method="POST" action="{{ route('admin.roles.menus.update', $role) }}">
    @csrf @method('PUT')

    <div class="card border-0 shadow-sm" style="max-width:720px">
      <table class="table table-sm align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Menu / page</th>
            <th class="text-center" style="width:100px">Voir</th>
            <th class="text-center" style="width:100px">Modifier</th>
          </tr>
        </thead>
        <tbody>
        @foreach($menus as $m)
          <tr>
            <td><strong>{{ $m->libelle }}</strong> <code class="small text-muted">{{ $m->code }}</code></td>
            <td class="text-center">
              <input type="checkbox" class="form-check-input chk-view" name="view[]" value="{{ $m->id }}"
                     @checked(array_key_exists($m->id, $access))>
            </td>
            <td class="text-center">
              <input type="checkbox" class="form-check-input chk-write" name="write[]" value="{{ $m->id }}"
                     @checked(!empty($access[$m->id]))>
            </td>
          </tr>
          @foreach($m->children as $c)
            <tr>
              <td class="ps-4">└ {{ $c->libelle }} <code class="small text-muted">{{ $c->code }}</code></td>
              <td class="text-center">
                <input type="checkbox" class="form-check-input chk-view" name="view[]" value="{{ $c->id }}"
                       @checked(array_key_exists($c->id, $access))>
              </td>
              <td class="text-center">
                <input type="checkbox" class="form-check-input chk-write" name="write[]" value="{{ $c->id }}"
                       @checked(!empty($access[$c->id]))>
              </td>
            </tr>
          @endforeach
        @endforeach
        </tbody>
      </table>
    </div>

    <div class="mt-3">
      <button class="btn btn-primary">Enregistrer</button>
      <a href="{{ route('admin.roles.index') }}" class="btn btn-link">Retour</a>
    </div>
  </form>
</div>

@push('scripts')
<script>
  // Cocher « Modifier » coche aussi « Voir » ; décocher « Voir » décoche « Modifier »
  document.querySelectorAll('tbody tr').forEach(function (tr) {
    var v = tr.querySelector('.chk-view'), w = tr.querySelector('.chk-write');
    if (!v || !w) return;
    w.addEventListener('change', function () { if (w.checked) v.checked = true; });
    v.addEventListener('change', function () { if (!v.checked) w.checked = false; });
  });
</script>
@endpush
@endsection