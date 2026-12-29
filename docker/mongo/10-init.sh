#!/bin/bash
# Ce script est chargé par celui de l'image officielle, qui s'arrête à la première erreur.

for base in vite_gourmand_ecf vite_gourmand_test; do
    sed "s/vite_gourmand_ecf/${base}/g" /lot1/01_collection.js > "/tmp/${base}.js"
    mongosh "mongodb://127.0.0.1:27017" --quiet --file "/tmp/${base}.js"
    mongoimport --host 127.0.0.1 --port 27017 --db "$base" --collection commandes_stats \
        --file /lot1/commandes_stats.json --jsonArray --stopOnError

    total=$(mongosh "mongodb://127.0.0.1:27017/${base}" --quiet --eval 'db.commandes_stats.countDocuments()')
    if [ "$total" != 12 ]; then
        echo "ERREUR : ${base} contient ${total} documents au lieu de 12" >&2
        exit 1
    fi
    echo "${base} : ${total} documents"
done
