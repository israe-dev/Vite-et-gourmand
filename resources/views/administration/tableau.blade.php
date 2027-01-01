{{-- Le graphique est dessiné à partir de ce tableau : les chiffres sont donc toujours les mêmes. --}}
@use('App\Support\Affichage')

@if ($resultat === null)
    <p class="message message-erreur" data-annonce="Les statistiques sont indisponibles pour le moment.">Les statistiques sont indisponibles pour le moment. Le reste du site fonctionne : réessayez dans quelques minutes.</p>
@elseif ($resultat['lignes'] === [])
    <p data-annonce="Aucune commande pour ces filtres.">Aucune commande pour ces filtres.</p>
@else
    <table class="table tableau" data-annonce="Nombre de commandes : {{ $resultat['nombre'] }}. Chiffre d'affaires : {{ Affichage::centimes($resultat['ca']) }}.">
        <caption>Commandes et chiffre d'affaires par menu</caption>
        <thead>
            <tr><th scope="col">Menu</th><th scope="col">Commandes</th><th scope="col">Chiffre d'affaires</th></tr>
        </thead>
        <tbody>
            @foreach ($resultat['lignes'] as $ligne)
                <tr data-menu="{{ $ligne['titre'] }}" data-nombre="{{ $ligne['nombre'] }}" data-ca="{{ $ligne['ca'] / 100 }}">
                    <th scope="row">{{ $ligne['titre'] }}</th><td>{{ $ligne['nombre'] }}</td><td>{{ Affichage::centimes($ligne['ca']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><th scope="row">Total</th><td>{{ $resultat['nombre'] }}</td><td>{{ Affichage::centimes($resultat['ca']) }}</td></tr>
        </tfoot>
    </table>
@endif
