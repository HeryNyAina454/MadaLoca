#!/bin/bash
# Tests de l'API v2 : chaque appel vérifie le code HTTP attendu et un morceau du corps JSON.
#
# Usage : tests/v2.sh
# Prérequis : serveur lancé depuis la racine du projet (php -S localhost:8000 -t public).
# La base est RÉINITIALISÉE au début (php database/init.php). Pour l'éviter : RESET=0 tests/v2.sh

BASE=${BASE:-http://localhost:8000/api/v2}
RACINE=$(cd "$(dirname "$0")/.." && pwd)
if [ "${RESET:-1}" = "1" ]; then
    php "$RACINE/database/init.php" > /dev/null || exit 1
fi

ECHECS=0
# verifier LIBELLE CODE_ATTENDU MOTIF_ATTENDU METHODE CHEMIN [CORPS_JSON]
verifier() {
    local libelle=$1 attendu=$2 motif=$3 methode=$4 chemin=$5 corps=$6 code
    local sortie=/tmp/madaloca_v2_reponse
    if [ -n "$corps" ]; then
        code=$(curl -s -o $sortie -w '%{http_code}' -X "$methode" "$BASE$chemin" -H 'Content-Type: application/json' -d "$corps")
    else
        code=$(curl -s -o $sortie -w '%{http_code}' -X "$methode" "$BASE$chemin")
    fi
    # Motif vide : le corps doit être vide (cas du 204)
    if [ "$code" = "$attendu" ] && { { [ -z "$motif" ] && [ ! -s $sortie ]; } || { [ -n "$motif" ] && grep -qF -- "$motif" $sortie; }; }; then
        echo "OK     $libelle ($methode $chemin -> $code)"
    else
        echo "ÉCHEC  $libelle ($methode $chemin -> $code, attendu $attendu et « $motif »)"
        head -c 300 $sortie; echo
        ECHECS=$((ECHECS + 1))
    fi
}

VALIDE='{"customer_id":2,"start_date":"2030-01-10","end_date":"2030-01-12","line_product":[1,9],"line_qty":[1,2]}'
MODIF='{"customer_id":2,"start_date":"2030-01-10","end_date":"2030-01-14","line_product":[1],"line_qty":[1]}'
INVALIDE='{"customer_id":"","start_date":"2030-01-10","end_date":"2030-01-09","line_product":[],"line_qty":[]}'

verifier "liste : enveloppe data/meta"     200 '"meta":{"page":1,"limite":10,"total":9}' GET "/commandes"
verifier "liste : montant avec devise"     200 '"montant":{"valeur":520000,"devise":"MGA"}' GET "/commandes"
verifier "liste : champ date_commande"     200 '"date_commande":"2026-12-05"'            GET "/commandes"
verifier "pagination"                      200 '"meta":{"page":2,"limite":4,"total":9}'  GET "/commandes?page=2&limite=4"
verifier "pagination : 2e page"            200 '"data":[{"id":5,'                        GET "/commandes?page=2&limite=4"
verifier "filtre par statut"               200 '"meta":{"page":1,"limite":5,"total":3}'  GET "/commandes?page=1&limite=5&statut=reservee"
verifier "page au-delà de la fin"          200 '"data":[]'                               GET "/commandes?page=50"
verifier "paramètres invalides"            400 '"champs":{"page":'                       GET "/commandes?page=0&limite=500&statut=payee"
verifier "lecture avec lignes"             200 '"lignes":[{"produit_id":2'               GET "/commandes/6"
verifier "lecture inexistante"             404 '"code":"INTROUVABLE"'                    GET "/commandes/99999"
verifier "route inconnue"                  404 '"code":"INTROUVABLE"'                    GET "/inconnu"
verifier "création"                        201 '"statut":"brouillon"'                    POST "/commandes" "$VALIDE"
verifier "validation champ par champ"      400 '"code":"VALIDATION"'                     POST "/commandes" "$INVALIDE"
verifier "validation : champ end_date"     400 '"end_date":'                             POST "/commandes" "$INVALIDE"
verifier "corps JSON invalide"             400 '"code":"JSON_INVALIDE"'                  POST "/commandes" "pas du json"
verifier "modification"                    200 '"montant":{"valeur":600000'                        PUT "/commandes/10" "$MODIF"
verifier "modification interdite"          409 '"code":"CONFLIT"'                        PUT "/commandes/1" "$MODIF"
verifier "suppression (sans corps)"        204 ''                                        DELETE "/commandes/10"
verifier "suppression déjà faite"          404 '"code":"INTROUVABLE"'                    DELETE "/commandes/10"
verifier "verbe non autorisé"              405 '"code":"METHODE_NON_AUTORISEE"'          PATCH "/commandes/6"

# La création doit renvoyer l'adresse de la nouvelle ressource
LOC=$(curl -s -i -X POST "$BASE/commandes" -H 'Content-Type: application/json' -d "$VALIDE" | grep -i '^Location:' | tr -d '\r')
if echo "$LOC" | grep -q '/api/v2/commandes/'; then echo "OK     en-tête $LOC"; else echo "ÉCHEC  en-tête Location absent"; ECHECS=$((ECHECS + 1)); fi

# La v2 ne doit PAS porter les en-têtes de dépréciation
if curl -s -D - -o /dev/null "$BASE/commandes" | grep -qi '^Deprecation:'; then
    echo "ÉCHEC  la v2 porte un en-tête Deprecation"; ECHECS=$((ECHECS + 1))
else
    echo "OK     pas d'en-tête Deprecation sur la v2"
fi

echo
if [ $ECHECS -eq 0 ]; then echo "Tous les tests v2 passent."; else echo "$ECHECS test(s) en échec."; exit 1; fi
