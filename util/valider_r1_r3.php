<?php

/**
 * R1 · Saisies correctes.
 *
 * @param array<string, mixed> $saisie valeurs brutes du formulaire
 * @return string[] messages d'erreur (vide si tout est valide)
 */

function saisie_r1(PDO $pdo, array $saisie): array
{
    $erreurs = [];

    // 1. Nom du client : 1 à 40 caractères après trim
    $client = trim((string) ($saisie['client'] ?? ''));
    $longueur = mb_strlen($client);
    if ($longueur < 1 || $longueur > 40) {
        $erreurs[] = 'Le nom du client doit contenir de 1 à 40 caractères.';
    }

    // 2. Couverts : entier de 1 à 50 (refuse 0, 51, "abc", "12,5")
    $couverts = trim((string) ($saisie['couverts'] ?? ''));
    if (!preg_match('/^[0-9]+$/', $couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
        $erreurs[] = 'Le nombre de couverts par jour doit être un entier de 1 à 50.';
    }

    // 3. Menu : doit exister dans la table menus
    $menu = (string) ($saisie['menu'] ?? '');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
    $stmt->execute(['code' => $menu]);
    if ((int) $stmt->fetchColumn() === 0) {
        $erreurs[] = "Ce menu n'existe pas.";
    }

    return $erreurs;
}

function analyser_date(string $texte): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $texte)) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte, new DateTimeZone('UTC'));

    if ($date === false || $date->format('Y-m-d') !== $texte) {
        return null;
    }

    return $date;
}


function saisie_r2(array $saisie): array
{
    $erreurs = [];

    $texteDebut = trim((string) ($saisie['date_debut'] ?? ''));
    $texteFin = trim((string) ($saisie['date_fin'] ?? ''));

    $debut = analyser_date($texteDebut);
    $fin = analyser_date($texteFin);

    if ($debut === null) {
        $erreurs[] = 'Le premier jour doit être une date valide au format AAAA-MM-JJ.';
    }

    if ($fin === null) {
        $erreurs[] = 'Le dernier jour doit être une date valide au format AAAA-MM-JJ.';
    }

    if ($debut === null || $fin === null) {
        return $erreurs;
    }

    if ($fin < $debut) {
        return ['Le dernier jour ne peut pas être avant le premier jour.'];
    }

    // Calcul de la durée, bornes comprises
    $duree = $debut->diff($fin)->days + 1;

    if ($duree <= 5) {
        return [
            "Du {$texteDebut} au {$texteFin}, c'est {$duree} jours : accepté."
        ];
    }

    return [
        "Du {$texteDebut} au {$texteFin}, c'est {$duree} jours : refusé."
    ];
}


function saisie_r3(array $saisie): array
{
    $texteJour = trim((string) ($saisie['date_jour'] ?? ''));
    $texteDebut = trim((string) ($saisie['date_debut'] ?? ''));

    $jour = analyser_date($texteJour);

    if ($jour === null) {
        return ['La date du jour doit être une date valide au format AAAA-MM-JJ.'];
    }

    // Si le premier jour est invalide, R2 le signale déjà
    $debut = analyser_date($texteDebut);

    if ($debut === null) {
        return [];
    }

    // Premier jour autorisé = date du jour + 2 jours
    $minimum = $jour->modify('+2 days');

    if ($debut < $minimum) {
        return [
            "Le premier jour doit être au moins 2 jours après la date du jour (au plus tôt le {$minimum->format('Y-m-d')})."
        ];
    }

    return [];
}