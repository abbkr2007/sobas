@php
    $linkActive = request()->routeIs(...($entry['match'] ?? [$entry['route']]));
@endphp
<a class="nav-link {{ $linkActive ? 'active' : '' }}" href="{{ route($entry['route']) }}"
   @if($linkActive) aria-current="page" @endif>
    <x-portal-icon :name="$entry['icon']" size="19" />
    <span class="item-name">{{ $entry['label'] }}</span>
</a>
