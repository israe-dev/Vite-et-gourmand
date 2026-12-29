#!/bin/bash
set -euo pipefail

client() {
    MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb --protocol=socket -uroot --default-character-set=utf8mb4 "$@"
}

# Protège les caractères \ et ' d'un mot de passe dans une requête SQL.
proteger() {
    local valeur=${1//\\/\\\\}
    printf '%s' "${valeur//\'/\'\'}"
}

creer_base() {
    local base=$1 compte=$2 mot_de_passe fichier total
    mot_de_passe=$(proteger "$3")

    for fichier in 01_schema.sql 02_donnees.sql; do
        sed "s/vite_gourmand_ecf/${base}/g" "/lot1/${fichier}" | client
    done

    client <<SQL
CREATE USER '${compte}'@'%' IDENTIFIED BY '${mot_de_passe}';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`${base//_/\\_}\`.* TO '${compte}'@'%';
SQL

    total=$(client -N -e "SELECT COUNT(*) FROM ${base}.utilisateurs")
    if [ "$total" != 6 ]; then
        echo "ERREUR : ${base} contient ${total} utilisateurs au lieu de 6" >&2
        return 1
    fi
    echo "${base} : ${total} utilisateurs, compte ${compte} créé"
}

creer_base vite_gourmand_ecf vg_app "$VG_APP_PASSWORD"
creer_base vite_gourmand_test vg_test "$VG_TEST_PASSWORD"
