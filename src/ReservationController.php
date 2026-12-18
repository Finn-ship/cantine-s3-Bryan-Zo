<?php

declare(strict_types=1);

namespace App;

use Flight;

final class ReservationController
{
    private const DATE_JOUR_DEFAUT = '2026-03-02';

    /**
     * GET / : formulaire vide et liste des réservations.
     */
    public static function accueil(): void
    {
        self::afficher(pdo: Database::connexion());
    }

    /**
     * POST /reserver : valide la saisie, puis ré-affiche la page avec le résultat.
     */
    public static function reserver(): void
    {
        $pdo = Database::connexion();
        $saisie = Flight::request()->data->getData();

        // saisie() est la fonction de validation globale (R1 à R4)
        $erreurs = saisie($pdo, $saisie);

        if ($erreurs !== []) {
            self::afficher(
                pdo: $pdo,
                message: implode(' ', $erreurs),
                type: 'erreur',
                saisie: $saisie,
            );
            return;
        }

        // Saisie valide : le calcul du montant (R5) et l'INSERT viendront ici.
        self::afficher(
            pdo: $pdo,
            message: 'La saisie est valide.',
            type: 'succes',
        );
    }

    /**
     * Affiche la vue d'accueil avec les données communes aux deux routes.
     *
     * @param array<string, mixed> $saisie valeurs à remettre dans le formulaire
     */
    
    private static function afficher(
        \PDO $pdo,
        ?string $message = null,
        string $type = 'succes',
        array $saisie = [],
    ): void {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $message,
            'type' => $type,
            'saisie' => $saisie,
            'dateJour' => $saisie['date_jour'] ?? self::DATE_JOUR_DEFAUT,
        ]);
    }
}