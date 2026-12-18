<?php
// Format v2 d'une location : noms en français, montant avec sa devise, date de commande sans l'heure.
// Les données brutes viennent du même modèle Order que la v1 : seule la mise en forme change.
class CommandePresenterV2
{
    public const DEVISE = 'MGA';

    /** Une location dans une liste. */
    public static function presenter(array $c): array
    {
        return [
            'id'            => (int) $c['id'],
            'client'        => trim($c['first_name'] . ' ' . $c['last_name']),
            'montant'       => self::montant($c['total']),
            'statut'        => $c['status'],
            'date_commande' => substr((string) $c['created_at'], 0, 10),
            'date_debut'    => $c['start_date'],
            'date_fin'      => $c['end_date'],
        ];
    }

    /** Une location seule : les mêmes champs, plus ses lignes (véhicules et options). */
    public static function detail(array $c, array $lignes): array
    {
        $out = self::presenter($c);
        $out['lignes'] = array_map(fn (array $l) => [
            'produit_id'    => (int) $l['product_id'],
            'produit'       => $l['product_name'],
            'quantite'      => (int) $l['quantity'],
            'prix_unitaire' => self::montant($l['unit_price']),
        ], $lignes);
        return $out;
    }

    private static function montant($valeur): array
    {
        return ['valeur' => (int) $valeur, 'devise' => self::DEVISE];
    }
}
