<?php

declare(strict_types=1);

namespace App\Models;

/** Ressort les trajets nécessaires à l'application. */
final class TripRepository extends AbstractRepository
{
    /**
     * @return list<array{
     *     date_depart: string,
     *     date_arrivee: string,
     *     places_disponibles: int|string,
     *     agence_depart: string,
     *     agence_arrivee: string
     * }>
     */
    public function findUpcomingWithAvailableSeats(): array
    {
        $statement = $this->run(
            'SELECT
                trajet.date_depart,
                trajet.date_arrivee,
                trajet.places_disponibles,
                agence_depart.nom AS agence_depart,
                agence_arrivee.nom AS agence_arrivee
             FROM trajet
             INNER JOIN agence AS agence_depart
                ON agence_depart.id_agence = trajet.id_agence_depart
             INNER JOIN agence AS agence_arrivee
                ON agence_arrivee.id_agence = trajet.id_agence_arrivee
             WHERE trajet.date_depart >= CURRENT_TIMESTAMP
                AND trajet.places_disponibles > 0
             ORDER BY trajet.date_depart ASC'
        );

        return $statement->fetchAll();
    }

    /**
     * @return list<array{
     *     id_trajet: int|string,
     *     id_auteur: int|string,
     *     date_depart: string,
     *     date_arrivee: string,
     *     places_disponibles: int|string,
     *     places_total: int|string,
     *     agence_depart: string,
     *     agence_arrivee: string,
     *     auteur_nom: string,
     *     auteur_prenom: string,
     *     auteur_email: string,
     *     auteur_telephone: string
     * }>
     */
    public function findUpcomingWithDetails(): array
    {
        $statement = $this->run(
            'SELECT
                trajet.id_trajet,
                trajet.id_auteur,
                trajet.date_depart,
                trajet.date_arrivee,
                trajet.places_disponibles,
                trajet.places_total,
                agence_depart.nom AS agence_depart,
                agence_arrivee.nom AS agence_arrivee,
                utilisateur.nom AS auteur_nom,
                utilisateur.prenom AS auteur_prenom,
                utilisateur.email AS auteur_email,
                utilisateur.telephone AS auteur_telephone
             FROM trajet
             INNER JOIN agence AS agence_depart
                ON agence_depart.id_agence = trajet.id_agence_depart
             INNER JOIN agence AS agence_arrivee
                ON agence_arrivee.id_agence = trajet.id_agence_arrivee
             INNER JOIN utilisateur
                ON utilisateur.id_utilisateur = trajet.id_auteur
             WHERE trajet.date_depart >= CURRENT_TIMESTAMP
                AND trajet.places_disponibles > 0
             ORDER BY trajet.date_depart ASC'
        );

        return $statement->fetchAll();
    }

    /** Enregistre un trajet et retourne son identifiant. */
    public function create(
        int $authorId,
        int $departureAgencyId,
        int $arrivalAgencyId,
        string $departure,
        string $arrival,
        int $seatsTotal,
        int $seatsAvailable
    ): int {
        $statement = $this->run(
            'INSERT INTO trajet
                (date_depart, date_arrivee, places_total, places_disponibles,
                 id_auteur, id_agence_depart, id_agence_arrivee)
             VALUES
                (:date_depart, :date_arrivee, :places_total, :places_disponibles,
                 :id_auteur, :id_agence_depart, :id_agence_arrivee)',
            [
                'date_depart' => $departure,
                'date_arrivee' => $arrival,
                'places_total' => $seatsTotal,
                'places_disponibles' => $seatsAvailable,
                'id_auteur' => $authorId,
                'id_agence_depart' => $departureAgencyId,
                'id_agence_arrivee' => $arrivalAgencyId,
            ]
        );

        return (int) $this->pdo->lastInsertId();
    }
    /**
     * @return array<string, int|string>|null
     */
    public function findById(int $id): ?array
    {
        $statement = $this->run(
            'SELECT id_trajet, id_auteur, id_agence_depart, id_agence_arrivee,
                    date_depart, date_arrivee, places_total, places_disponibles
             FROM trajet
             WHERE id_trajet = :id
             LIMIT 1',
            ['id' => $id]
        );
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /** Met à jour un trajet, uniquement s'il appartient à l'auteur indiqué. */
    public function update(
        int $tripId,
        int $authorId,
        int $departureAgencyId,
        int $arrivalAgencyId,
        string $departure,
        string $arrival,
        int $seatsTotal,
        int $seatsAvailable
    ): void {
        $statement = $this->run(
            'UPDATE trajet
             SET date_depart = :date_depart,
                 date_arrivee = :date_arrivee,
                 places_total = :places_total,
                 places_disponibles = :places_disponibles,
                 id_agence_depart = :id_agence_depart,
                 id_agence_arrivee = :id_agence_arrivee
             WHERE id_trajet = :id_trajet
               AND id_auteur = :id_auteur',
            [
                'date_depart' => $departure,
                'date_arrivee' => $arrival,
                'places_total' => $seatsTotal,
                'places_disponibles' => $seatsAvailable,
                'id_agence_depart' => $departureAgencyId,
                'id_agence_arrivee' => $arrivalAgencyId,
                'id_trajet' => $tripId,
                'id_auteur' => $authorId,
            ]
        );
    }

    /** Supprime un trajet, uniquement s'il appartient à l'auteur ; retourne true si une ligne a été supprimée. */
    public function delete(int $tripId, int $authorId): bool
    {
        $statement = $this->run(
            'DELETE FROM trajet WHERE id_trajet = :id_trajet AND id_auteur = :id_auteur',
            ['id_trajet' => $tripId, 'id_auteur' => $authorId]
        );

        return $statement->rowCount() > 0;
    }

    /**
     * Tous les trajets (passés compris) pour l'administration.
     *
     * @return list<array{id_trajet: int|string, date_depart: string, date_arrivee: string, places_total: int|string, places_disponibles: int|string, agence_depart: string, agence_arrivee: string, auteur_nom: string, auteur_prenom: string}>
     */
    public function findAllForAdmin(): array
    {
        $statement = $this->run(
            'SELECT trajet.id_trajet, trajet.date_depart, trajet.date_arrivee,
                    trajet.places_total, trajet.places_disponibles,
                    agence_depart.nom AS agence_depart, agence_arrivee.nom AS agence_arrivee,
                    utilisateur.nom AS auteur_nom, utilisateur.prenom AS auteur_prenom
             FROM trajet
             INNER JOIN agence AS agence_depart ON agence_depart.id_agence = trajet.id_agence_depart
             INNER JOIN agence AS agence_arrivee ON agence_arrivee.id_agence = trajet.id_agence_arrivee
             INNER JOIN utilisateur ON utilisateur.id_utilisateur = trajet.id_auteur
             ORDER BY trajet.date_depart DESC'
        );

        return $statement->fetchAll();
    }

    /** Supprime un trajet sans condition d'auteur (réservé à l'administrateur). */
    public function deleteAsAdmin(int $tripId): bool
    {
        $statement = $this->run('DELETE FROM trajet WHERE id_trajet = :id_trajet', ['id_trajet' => $tripId]);

        return $statement->rowCount() > 0;
    }
}
