<?php

/**
 * Valide la saisie du formulaire en appliquant R1 à R4 dans l'ordre.
 * S'arrête dès qu'une règle détecte une erreur.
 *
 * @param array<string, mixed> $saisie valeurs brutes du formulaire
 * @return string[] erreurs de la première règle en échec (vide si tout est valide)
 */

function saisie(PDO $pdo, array $saisie): array
{
    $regles = [
        fn (): array => saisie_r1($pdo, $saisie),
        fn (): array => saisie_r2($saisie),
        fn (): array => saisie_r3($saisie),
        fn (): array => saisie_r4($pdo, $saisie),
    ];

    foreach ($regles as $regle) {
        $erreurs = $regle();

        if ($erreurs !== []) {
            return $erreurs; // on s'arrête ici : les règles suivantes ne sont pas exécutées
        }
    }

    return [];
}