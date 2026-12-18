<?php

declare(strict_types=1);

namespace Bungalows;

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

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['Date invalide. Format attendu : AAAA-MM-JJ.'];
        }

        if (Dates::lire($dateDuJour) !== null && $arrivee < $dateDuJour) {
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
        string $arrivee,
        string $depart,
        array $reservations
    ): array {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['Date invalide. Format attendu : AAAA-MM-JJ.'];
        }

        if ($depart <= $arrivee) {
            return ['La date de départ doit être strictement après la date d\'arrivée.'];
        }

        foreach ($reservations as $reservation) {
            if (isset($reservation['arrivee'], $reservation['depart'])) {
                if (($reservation['statut'] ?? null) !== 'CONFIRMEE') {
                    continue;
                }
                $debutOccupe = (string) $reservation['arrivee'];
                $finOccupe = (string) $reservation['depart'];
            } elseif (isset($reservation['debut'], $reservation['fin'])) {
                $debutOccupe = (string) $reservation['debut'];
                $finOccupe = (string) $reservation['fin'];
            } else {
                continue;
            }

            if ($finOccupe <= $debutOccupe) {
                continue;
            }

            if ($debutOccupe < $depart && $finOccupe > $arrivee) {
                return ['Le bungalow est indisponible pour ces dates.'];
            }
        }

        return [];
    }
}