<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class DemandeValidation
{
    public function valider(
        string $arrivee,
        string $depart,
        string $dateDuJour,
        int $adultes,
        int $enfants,
        ?int $capaciteBungalow
    ): array {
        $erreurs = [];

        if (
            Dates::lire($arrivee) === null
            || Dates::lire($depart) === null
            || Dates::lire($dateDuJour) === null
        ) {
            return ['Date invalide. Format attendu : AAAA-MM-JJ.'];
        }

        if ($arrivee < $dateDuJour) {
            $erreurs[] = 'La date d\'arrivée ne peut pas être dans le passé.';
        }

        if ($depart <= $arrivee) {
            $erreurs[] = 'La date de départ doit être strictement après la date d\'arrivée.';
        }

        if ($erreurs === []) {
            $nuits = Dates::ecartJours($arrivee, $depart);
            if ($nuits > 30) {
                $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
            }
        }

        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }

        if ($capaciteBungalow === null) {
            $erreurs[] = 'Bungalow inexistant.';
        } else {
            $placesRequises = $adultes + intdiv(max(0, $enfants) + 1, 2);
            if ($placesRequises > $capaciteBungalow) {
                $erreurs[] = 'Capacité du bungalow dépassée.';
            }
        }

        return $erreurs;
    }

    public function disponibilite(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart
    ): array {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['Date invalide. Format attendu : AAAA-MM-JJ.'];
        }

        if ($depart <= $arrivee) {
            return ['La date de départ doit être strictement après la date d\'arrivée.'];
        }

        $stmt = $db->prepare(
            "SELECT EXISTS (
                SELECT 1 FROM reservation
                WHERE id_bungalow = :id AND statut = 'CONFIRMEE'
                  AND arrivee < :depart AND depart > :arrivee
                UNION ALL
                SELECT 1 FROM fermeture
                WHERE id_bungalow = :id AND debut < :depart AND fin > :arrivee
            )"
        );
        $stmt->execute([
            ':id' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
        ]);

        if ((bool) $stmt->fetchColumn()) {
            return ['Le bungalow est indisponible pour ces dates.'];
        }

        return [];
    }
}
