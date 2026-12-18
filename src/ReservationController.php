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
        try {
            $pdo = Database::connexion();
            $saisie = Flight::request()->data->getData();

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

            $dateJour = trim((string) ($saisie['date_jour'] ?? ''))
                ?: self::DATE_JOUR_DEFAUT;

            $montant = 0;

            $stmt = $pdo->prepare(
                'INSERT INTO reservations
                    (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
                VALUES
                    (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)'
            );

            $stmt->execute([
                ':client'           => trim((string) $saisie['client']),
                ':menu'             => $saisie['menu'],
                ':couverts'         => (int) $saisie['couverts'],
                ':date_debut'       => $saisie['date_debut'],
                ':date_fin'         => $saisie['date_fin'],
                ':montant'          => $montant,
                ':statut'           => 'confirmee',
                ':date_reservation' => $dateJour,
            ]);

            self::afficher(
                pdo: $pdo,
                message: 'Réservation enregistrée (n° ' . $pdo->lastInsertId() . ').',
                type: 'succes',
            );

        } catch (\PDOException $e) {

            error_log($e->getMessage());

            Flight::halt(500, 'Une erreur est survenue lors de l’enregistrement de la réservation.');

        } catch (\Throwable $e) {
            error_log($e->getMessage());

            Flight::halt(
                500,
                '<pre>'
                . htmlspecialchars(get_class($e) . ' : ' . $e->getMessage()) . "\n"
                . htmlspecialchars($e->getFile() . ':' . $e->getLine()) . "\n\n"
                . htmlspecialchars($e->getTraceAsString())
                . '</pre>'
            );
        }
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