{{-- resources/views/layouts/_sidebar.blade.php --}}
@php
  $menus = \App\Models\Menu::where('actif', true)->whereNull('parent_id')
              ->with(['children' => fn($q) => $q->where('actif', true)])->orderBy('ordre')->get();
@endphp
<ul class="nav flex-column">
@foreach($menus as $m)
  @php $enfants = $m->children->filter(fn($c) => auth()->user()->canView($c->code)); @endphp
  @if(auth()->user()->canView($m->code) || $enfants->isNotEmpty())
    <li class="nav-item">
      @if($m->route && auth()->user()->canView($m->code))
        <a class="nav-link" href="{{ route($m->route) }}">{{ $m->libelle }}</a>
      @else
        <span class="nav-link fw-bold">{{ $m->libelle }}</span>
      @endif
      @foreach($enfants as $c)
        <a class="nav-link ps-4" href="{{ route($c->route) }}">{{ $c->libelle }}</a>
      @endforeach
    </li>
  @endif
@endforeach

@if(auth()->user()->isAdmin())
  <li class="nav-item mt-3"><span class="nav-link fw-bold">Administration</span>
    <a class="nav-link ps-4" href="{{ route('admin.users.index') }}">Utilisateurs</a>
    <a class="nav-link ps-4" href="{{ route('admin.roles.index') }}">Rôles</a>
    <a class="nav-link ps-4" href="{{ route('admin.menus.index') }}">Menus / pages</a>
  </li>
@endif
</ul>