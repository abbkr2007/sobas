@props(['href', 'caption' => 'Usmanu Danfodiyo University, Sokoto'])

<a class="portal-brand" href="{{ $href }}">
    <img class="portal-brand__crest" src="{{ asset('images/favicon.png') }}" alt="" width="44" height="44">
    <span>
        <strong>SOBAS Admissions</strong>
        <small>{{ $caption }}</small>
    </span>
</a>
