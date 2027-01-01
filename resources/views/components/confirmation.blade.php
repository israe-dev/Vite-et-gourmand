{{-- Demande une confirmation sans JavaScript : le premier clic ouvre la question, le second envoie. --}}
@props(['action', 'titre', 'precision' => '', 'bouton', 'methode' => 'POST', 'ouvert' => false])

<details class="annulation" @if ($ouvert) open @endif>
    <summary>{{ $titre }}@if ($precision)<span class="visually-hidden"> : {{ $precision }}</span>@endif</summary>
    <form class="confirmation" method="post" action="{{ $action }}">
        @csrf
        @method($methode)
        {{ $slot }}
        <button class="btn bouton-principal" type="submit">{{ $bouton }}@if ($precision)<span class="visually-hidden"> : {{ $precision }}</span>@endif</button>
    </form>
</details>
