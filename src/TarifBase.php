<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class TarifBase
{
    public function saisonPourcent(string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            return 100;
        }

        $md = $date->format('m-d');

        if ($md >= '12-15' || $md <= '01-05' || ($md >= '07-15' && $md <= '09-15')) {
            return 150;
        }

        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return 120;
        }

        return 100;
    }

    public function weekendPourcent(string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            return 100;
        }

        $jourSemaine = (int) $date->format('N');
        return ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;
    }

    public function prixNuit(int $prixBase, string $nuit): int
    {
        $saisonPct = $this->saisonPourcent($nuit);
        $weekendPct = $this->weekendPourcent($nuit);

        return intdiv($prixBase * $saisonPct * $weekendPct + 5000, 10000);
    }

    public function remiseLongueDuree(int $nbNuits): int
    {
        if ($nbNuits >= 14) {
            return 15;
        }
        if ($nbNuits >= 7) {
            return 10;
        }

        return 0;
    }

    /** Pourcentage fidélité, nul si une nuit du séjour est en haute saison. */
    public function remiseFidelite(PDO $db, string $email, string $jour, string $arrivee, string $depart): int
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if ($this->saisonPourcent($nuit) === 150) {
                return 0;
            }
        }

        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE lower(trim(email)) = lower(trim(?))
               AND statut = 'CONFIRMEE' AND depart <= ?"
        );
        $stmt->execute([$email, $jour]);
        $sejoursTermines = (int) $stmt->fetchColumn();

        if ($sejoursTermines >= 5) {
            return 8;
        }
        if ($sejoursTermines >= 2) {
            return 5;
        }

        return 0;
    }

    public function calculerNuits(int $prixBase,string $arrivee,string $depart,int $remiseFidelitePct = 0
    ): array {
        $nuits = Dates::nuits($arrivee, $depart);
        $detail = [];
        $total = 0;

        foreach ($nuits as $nuit) {
            $prix = $this->prixNuit($prixBase, $nuit);
            $detail[] = [
                'date' => $nuit,
                'saison_pct' => $this->saisonPourcent($nuit),
                'weekend_pct' => $this->weekendPourcent($nuit),
                'prix' => $prix,
            ];
            $total += $prix;
        }

        $remiseDureePct = $this->remiseLongueDuree(count($nuits));

        // R10 — applique la plus forte, sans cumul, égalité → longue durée
        $choix = $this->remiseAppliquee($remiseDureePct, $remiseFidelitePct);
        $remisePct = $choix['pourcentage'];

        // Arrondi à l'ariary le plus proche, 0,5 vers le haut
        $remise = intdiv($total * $remisePct + 50, 100);

        return [
            'nb_nuits' => count($nuits),
            'total_brut' => $total,
            'remise_pct' => $remisePct,
            'remise_type' => $choix['type'],
            'remise' => $remise,
            'net' => $total - $remise,
            'detail' => $detail,
        ];
    }

    public function nuitsMinimum(string $arrivee, string $depart): int
    {
        $nuits = Dates::nuits($arrivee, $depart);

        foreach ($nuits as $nuit) {
            $date = Dates::lire($nuit);
            if ($date === null) {
                continue;
            }
            $md = $date->format('m-d');
            if ($md >= '12-24' || $md <= '01-01') {
                return 5;
            }
        }

        foreach ($nuits as $nuit) {
            if ($this->saisonPourcent($nuit) === 150) {
                return 3;
            }
        }

        return 1;
    }

    public function remiseAppliquee(
    int $remiseDureePct,
    int $remiseFidelitePct
): array {
    if ($remiseDureePct >= $remiseFidelitePct) {
        return [
            'pourcentage' => $remiseDureePct,
            'type' => $remiseDureePct === 0 ? 'aucune' : 'longue durée',
        ];
    }

    return [
        'pourcentage' => $remiseFidelitePct,
        'type' => 'fidélité',
    ];
}
public function taxeSejour(int $adultes, int $nbNuits): int
{
    $nuitsTaxables = min($nbNuits, 7);
    return $adultes * $nuitsTaxables * 2000;
}
public function acompte(int $net, string $jour, string $arrivee): int
{
    $dateJour = Dates::lire($jour);
    $dateArrivee = Dates::lire($arrivee);

    if ($dateJour !== null && $dateArrivee !== null) {
        $diff = (int) $dateJour->diff($dateArrivee)->format('%r%a');
        if ($diff < 7) {
            return $net;
        }
    }

    // 30 % arrondi au millier supérieur
    $brut = $net * 30 / 100;
    $arrondi = (int) (ceil($brut / 1000) * 1000);

    return min($arrondi, $net);
}
}
