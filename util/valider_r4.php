<?php

/**
 * "A", "A et B", "A, B et C".
 *
 * @param string[] $elements
 */
function lister(array $elements): string
{
    if (count($elements) <= 1) {
        return implode('', $elements);
    }
    $dernier = array_pop($elements);

    return implode(', ', $elements) . ' et ' . $dernier;
}

/**
 * R4 · Disponibilité.
 * À appeler seulement si R1, R2 et R3 n'ont signalé aucune erreur.
 *
 * @param array<string, mixed> $saisie valeurs brutes du formulaire
 * @return string[] messages d'erreur (vide si tout est valide)
 */

function saisie_r4(PDO $pdo, array $saisie): array
{
    $debut = analyser_date(trim((string) ($saisie['date_debut'] ?? '')));
    $fin = analyser_date(trim((string) ($saisie['date_fin'] ?? '')));
    $demandes = (int) trim((string) ($saisie['couverts'] ?? ''));

    if ($debut === null || $fin === null || $fin < $debut) {
        return [];
    }

    for ($jour = $debut; $jour <= $fin; $jour = $jour->modify('+1 day')) {
        $texteJour = $jour->format('Y-m-d');
        $lignes = reservations_du_jour($pdo, $texteJour);
        $reserves = array_sum(array_column($lignes, 'couverts'));

        if ($reserves + $demandes <= CAPACITE_MAX) {
            continue;
        }

        // Qui a déjà réservé ce jour-là : "Collège Andohalo (80 couverts)"
        $occupants = array_map(
            fn (array $l): string => sprintf('%s (%d couverts)', $l['client'], $l['couverts']),
            $lignes
        );

        $restant = max(0, CAPACITE_MAX - $reserves);
        $places = match (true) {
            $restant === 0 => "Il ne reste aucune place",
            $restant === 1 => "Il reste 1 place",
            default => "Il reste $restant places",
        };

        return [
            "Le $texteJour, " . lister($occupants) . " ont déjà réservé, soit $reserves couverts. "
            . "$places : $demandes couverts demandés, "
            . "$reserves + $demandes = " . ($reserves + $demandes)
            . ", au-dessus du maximum de " . CAPACITE_MAX . '.',
        ];
    }

    return [];
}