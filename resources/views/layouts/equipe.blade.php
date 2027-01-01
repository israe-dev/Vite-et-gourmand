{{-- Pages de l'équipe : gabarit du site, plus un second menu selon le rôle. --}}
@use('App\Enums\RoleUtilisateur')
@extends('layouts.public')

@php
    $liens = [
        'employe.commandes' => 'Commandes',
        'employe.avis' => 'Avis',
        'employe.menus' => 'Menus',
        'employe.plats' => 'Plats',
        'employe.horaires' => 'Horaires',
    ];

    if (auth()->user()->aRole(RoleUtilisateur::Administrateur)) {
        $liens += ['admin.employes' => 'Employés', 'admin.statistiques' => 'Statistiques'];
    }
@endphp

@section('contenu')
    <div class="container section-equipe">
        <nav class="menu-equipe" aria-label="Espace de l'équipe">
            <ul class="list-unstyled">
                @foreach ($liens as $route => $texte)
                    <li><a href="{{ route($route) }}" @if (request()->routeIs($route, $route.'.*')) aria-current="{{ request()->routeIs($route) ? 'page' : 'true' }}" @endif>{{ $texte }}</a></li>
                @endforeach
            </ul>
        </nav>
        @yield('page')
    </div>
@endsection
