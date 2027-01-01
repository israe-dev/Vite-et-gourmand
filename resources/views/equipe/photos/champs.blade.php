<x-champ nom="photo" :libelle="$photo ? 'Nouvelle photo' : 'Photo'" type="file" accept="image/jpeg,image/png,image/webp" :obligatoire="! $photo" aide="JPEG, PNG ou WebP, 2 Mo maximum." />
<x-champ nom="texte_alternatif" libelle="Texte alternatif" maxlength="255" :valeur="$photo?->texte_alternatif" aide="Décrivez ce que montre la photo. Ce texte est lu aux personnes qui ne la voient pas." />
