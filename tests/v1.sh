#!/bin/bash
# Test de non-régression de l'API v1.
#
# Usage :
#   tests/v1.sh --reference   enregistre les réponses actuelles comme référence (tests/reference/v1)
#   tests/v1.sh               rejoue les appels et compare avec la référence (diff)
#
# Prérequis : serveur lancé depuis la racine du projet (php -S localhost:8000 -t public).
# La base est RÉINITIALISÉE au début (php database/init.php) pour que les numéros de location soient
# toujours les mêmes. Pour ne pas la réinitialiser : RESET=0 tests/v1.sh
#
# Seul le CORPS (et le code HTTP) est comparé : les en-têtes de dépréciation de la partie 8 ne cassent pas le test.
# Les horodatages d'une location créée pendant le test (created_at, updated_at) sont masqués.

BASE=${BASE:-http://localhost:8000/api/v1}
RACINE=$(cd "$(dirname "$0")/.." && pwd)
REF="$RACINE/tests/reference/v1"
OUT=${OUT:-/tmp/madaloca_v1}

if [ "${RESET:-1}" = "1" ]; then
    php "$RACINE/database/init.php" > /dev/null || exit 1
fi
rm -rf "$OUT" && mkdir -p "$OUT"

# appel NOM METHODE CHEMIN [CORPS_JSON]
appel() {
    local nom=$1 methode=$2 chemin=$3 corps=$4 code
    if [ -n "$corps" ]; then
        code=$(curl -s -o "$OUT/$nom.corps" -w '%{http_code}' -X "$methode" "$BASE$chemin" \
               -H 'Content-Type: application/json' -d "$corps")
    else
        code=$(curl -s -o "$OUT/$nom.corps" -w '%{http_code}' -X "$methode" "$BASE$chemin")
    fi
    { echo "HTTP $code"; sed -E 's/"(created_at|updated_at)":"[^"]*"/"\1":"(horodatage)"/g' "$OUT/$nom.corps"; echo; } > "$OUT/$nom.txt"
    rm -f "$OUT/$nom.corps"
    echo "$methode $chemin -> $code"
}

VALIDE='{"customer_id":2,"start_date":"2030-01-10","end_date":"2030-01-12","line_product":[1,9],"line_qty":[1,2]}'
MODIF='{"customer_id":2,"start_date":"2030-01-10","end_date":"2030-01-14","line_product":[1],"line_qty":[1]}'
INVALIDE='{"customer_id":"","start_date":"2030-01-10","end_date":"2030-01-09","line_product":[],"line_qty":[]}'

appel 01_liste               GET    /commandes
appel 02_une                 GET    /commandes/6
appel 03_inexistante         GET    /commandes/99999
appel 04_route_inconnue      GET    /inconnu
appel 05_creation            POST   /commandes "$VALIDE"
appel 06_validation          POST   /commandes "$INVALIDE"
appel 07_json_invalide       POST   /commandes "pas du json"
appel 08_modification        PUT    /commandes/10 "$MODIF"
appel 09_modif_interdite     PUT    /commandes/1 "$MODIF"
appel 10_modif_inexistante   PUT    /commandes/99999 "$MODIF"
appel 11_suppression         DELETE /commandes/10
appel 12_suppr_inexistante   DELETE /commandes/10
appel 13_suppr_interdite     DELETE /commandes/6
appel 14_verbe_interdit      PATCH  /commandes/6
appel 15_liste_apres         GET    /commandes

if [ "$1" = "--reference" ]; then
    rm -rf "$REF" && mkdir -p "$REF" && cp "$OUT"/*.txt "$REF"/
    echo "Référence enregistrée dans $REF"
    exit 0
fi

if diff -r "$REF" "$OUT"; then
    echo "OK : la v1 n'a pas changé (corps et codes identiques à la référence)."
else
    echo "ÉCHEC : la v1 a changé (voir les différences ci-dessus)."
    exit 1
fi
