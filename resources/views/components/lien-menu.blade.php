@props(['route'])

<a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $slot }}</a>
