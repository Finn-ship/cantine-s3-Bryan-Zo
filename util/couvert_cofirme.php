<?php

const CAPACITE_MAX = 120;

/**
 * Réservations confirmées dont la période contient ce jour.
 *
 * @return array<int, array{client: string, couverts: int}>
 */
function reservations_du_jour(PDO $pdo, string $jour): array
{
    $stmt = $pdo->prepare(
        "SELECT client, couverts
         FROM reservations
         WHERE statut = 'confirmee'
           AND date_debut <= :jour
           AND date_fin   >= :jour
         ORDER BY id"
    );
    $stmt->execute(['jour' => $jour]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Nombre de couverts des réservations confirmées ce jour-là.
 */
function couverts_confirmes(PDO $pdo, string $jour): int
{
    return array_sum(array_column(reservations_du_jour($pdo, $jour), 'couverts'));
}