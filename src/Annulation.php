<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Annulation
{
    public function pourcentagePenalite(string $dateAnnulation, string $arrivee, TarifBase $tarif): int
    {
        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $hauteSaisonArrivee = $tarif->saisonPourcent($arrivee) === 150;

        $seuil1 = $hauteSaisonArrivee ? 28 : 14;
        $seuil2 = $hauteSaisonArrivee ? 14 : 7;
        $seuil3 = $hauteSaisonArrivee ? 4 : 2;

        if ($joursAvant >= $seuil1) {
            return 0;
        }
        if ($joursAvant >= $seuil2) {
            return 30;
        }
        if ($joursAvant >= $seuil3) {
            return 70;
        }

        return 100;
    }

    /**
     * @return array{ok: bool, erreurs?: list<string>, penalite?: int, remboursement?: int, reste_du?: int, pct?: int}
     */
    public function annuler(PDO $db, int $idReservation, string $dateAnnulation, TarifBase $tarif): array
    {
        if (Dates::lire($dateAnnulation) === null) {
            return ['ok' => false, 'erreurs' => ['Date d\'annulation invalide. Format attendu : AAAA-MM-JJ.']];
        }

        $db->exec('BEGIN IMMEDIATE');
        try {
            $stmt = $db->prepare('SELECT * FROM reservation WHERE id = ?');
            $stmt->execute([$idReservation]);
            $res = $stmt->fetch();

            if ($res === false) {
                $db->exec('ROLLBACK');
                return ['ok' => false, 'erreurs' => ['Réservation inconnue.']];
            }

            if (($res['statut'] ?? '') === 'ANNULEE') {
                $db->exec('ROLLBACK');
                return ['ok' => false, 'erreurs' => ['Réservation déjà annulée.']];
            }

            if ($dateAnnulation >= (string) $res['depart']) {
                $db->exec('ROLLBACK');
                return ['ok' => false, 'erreurs' => ['Annulation impossible : séjour déjà terminé.']];
            }

            $net = (int) $res['net'];
            $verse = (int) $res['verse'];
            $pct = $this->pourcentagePenalite($dateAnnulation, (string) $res['arrivee'], $tarif);
            $penalite = intdiv($net * $pct + 50, 100);
            $remboursement = max(0, $verse - $penalite);
            $resteDu = max(0, $penalite - $verse);

            $upd = $db->prepare(
                'UPDATE reservation
                 SET statut = :statut,
                     penalite = :penalite,
                     remboursement = :remboursement,
                     annulee_le = :annulee_le
                 WHERE id = :id'
            );
            $upd->execute([
                ':statut' => 'ANNULEE',
                ':penalite' => $penalite,
                ':remboursement' => $remboursement,
                ':annulee_le' => $dateAnnulation,
                ':id' => $idReservation,
            ]);

            $db->exec('COMMIT');

            return [
                'ok' => true,
                'pct' => $pct,
                'penalite' => $penalite,
                'remboursement' => $remboursement,
                'reste_du' => $resteDu,
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->exec('ROLLBACK');
            }
            throw $e;
        }
    }
}