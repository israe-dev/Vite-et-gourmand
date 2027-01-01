@use('App\Support\Affichage')

<dl class="faits">
    <div><dt>Menu : {{ $devis->nombrePersonnes }} × {{ Affichage::centimes($devis->prixUnitaire) }}</dt><dd>{{ Affichage::centimes($devis->prixAvantRemise) }}</dd></div>
    @if ($devis->remise > 0)
        <div><dt>Remise de {{ $devis->tauxRemise }} %</dt><dd>− {{ Affichage::centimes($devis->remise) }}</dd></div>
    @endif
    <div><dt>{{ $devis->distanceKm > 0 ? 'Livraison ('.number_format($devis->distanceKm, 2, ',', '').' km)' : 'Livraison à Bordeaux' }}</dt><dd>{{ Affichage::centimes($devis->prixLivraison) }}</dd></div>
    <div class="total"><dt>Total</dt><dd>{{ Affichage::centimes($devis->total()) }}</dd></div>
</dl>
