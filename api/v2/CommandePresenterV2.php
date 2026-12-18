<?php

class CommandePresenterV2
{
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],
            'membre_id' => (int) $commande['membre_id'],
            'montant' => [
                'valeur' => (int) $commande['total_ar'],
                'devise' => 'MGA',
            ],
            'statut' => $commande['statut'],
            'date_commande' => $commande['created_at'],
        ];
    }
}
