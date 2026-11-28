@extends('layouts.app')
@section('title', $menu->exists ? 'Modifier menu' : 'Nouveau menu')

@section('content')
@php $edit = $menu->exists; @endphp
<div class="p-3">
  <h4 class="mb-3">{{ $edit ? 'Modifier' : 'Nouveau' }} menu</h4>

  <form method="POST"
        action="{{ $edit ? route('admin.menus.update', $menu) : route('admin.menus.store') }}"
        class="card border-0 shadow-sm p-3" style="max-width:600px">
    @csrf
    @if($edit) @method('PUT') @endif

    <div class="mb-3">
      <label class="form-label">Code <small class="text-muted">(utilisé dans les routes : menu:code)</small></label>
      <input name="code" class="form-control" value="{{ old('code', $menu->code) }}" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Libellé</label>
      <input name="libelle" class="form-control" value="{{ old('libelle', $menu->libelle) }}" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Nom de la route Laravel</label>
      <input name="route" class="form-control" value="{{ old('route', $menu->route) }}"
             placeholder="finances.journals.index">
    </div>

    <div class="mb-3">
      <label class="form-label">Icône</label>
      <input name="icone" class="form-control" value="{{ old('icone', $menu->icone) }}" placeholder="bi-journal-text">
    </div>

    <div class="mb-3">
      <label class="form-label">Ordre</label>
      <input type="number" name="ordre" class="form-control" value="{{ old('ordre', $menu->ordre) }}">
    </div>

    <div class="mb-3">
      <label class="form-label">Menu parent</label>
      <select name="parent_id" class="form-select">
        <option value="">— aucun —</option>
        @foreach($parents as $p)
          <option value="{{ $p->id }}" @selected(old('parent_id', $menu->parent_id) == $p->id)>{{ $p->libelle }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" name="actif" value="1" id="actif"
             @checked(old('actif', $menu->actif))>
      <label class="form-check-label" for="actif">Actif</label>
    </div>

    <div>
      <button class="btn btn-primary">Enregistrer</button>
      <a href="{{ route('admin.menus.index') }}" class="btn btn-link">Annuler</a>
    </div>
  </form>
</div>
@endsection