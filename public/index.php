<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\DemandeValidation;
use Bungalows\TarifBase;
use Bungalows\Dates;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

function demande(): array
{
    $d = Flight::request()->data;

    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => trim((string) $d->arrivee),
        'depart' => trim((string) $d->depart),
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
        'dates_inversees' => false,
    ];
}

function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn() => page());

/** Calcule un devis après validation des données et de la disponibilité. */
function calculerDevis(PDO $db, array $d, string $jour): array
{
    $stmt = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = ?');
    $stmt->execute([$d['id_bungalow']]);
    $bungalow = $stmt->fetch();

    $validation = new DemandeValidation();
    $erreurs = $validation->valider(
        $d['arrivee'],
        $d['depart'],
        $jour,
        $d['adultes'],
        $d['enfants'],
        $bungalow === false ? null : (int) $bungalow['capacite']
    );

    if ($erreurs !== []) {
        return ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false];
    }

    $tarif = new TarifBase();
    $remiseFidelitePct = $tarif->remiseFidelite($db, $d['email'], $jour, $d['arrivee'], $d['depart']);
    $nbNuits = count(Dates::nuits($d['arrivee'], $d['depart']));
    $remiseDureePct = $tarif->remiseLongueDuree($nbNuits);
    $calcul = $tarif->calculerNuits(
        (int) $bungalow['prix_base'],
        $d['arrivee'],
        $d['depart'],
        $remiseFidelitePct
    );
    $taxe = $tarif->taxeSejour($d['adultes'], $calcul['nb_nuits']);
    $acompte = $tarif->acompte((int) $calcul['net'], $jour, $d['arrivee']);
    $minNuits = $tarif->nuitsMinimum($d['arrivee'], $d['depart']);

    $erreursTarif = [];
    if ($calcul['nb_nuits'] < $minNuits) {
        $erreursTarif[] = "Séjour minimal requis : {$minNuits} nuits.";
    }
    $erreursTarif = array_merge(
        $erreursTarif,
        $validation->disponibilite($db, $d['id_bungalow'], $d['arrivee'], $d['depart'])
    );

    $detailVue = array_map(
        fn(array $n) => [
            $n['date'] . ' (' . $n['saison_pct'] . '% / WE ' . $n['weekend_pct'] . '%)',
            $n['prix'],
        ],
        $calcul['detail']
    );

    return [
        'erreurs' => $erreursTarif,
        'lignes' => [
            ['Nombre de nuits', $calcul['nb_nuits'] . ' nuit(s)'],
            ['Séjour minimal (R7)', $minNuits . ' nuit(s)'],
            ['Sous-total nuits (R5–R6)', $calcul['total_brut']],
            ['Remise longue durée (R8)', $remiseDureePct . ' %'],
            ['Remise fidélité (R9)', $remiseFidelitePct . ' %'],
            ['Remise appliquée (' . $calcul['remise_type'] . ')', $calcul['remise_pct'] . ' % → ' . $calcul['remise']],
            ['Net après remise', $calcul['net']],
            ['Taxe de séjour (R11, sur place)', $taxe],
            ['Total (net + taxe)', $calcul['net'] + $taxe],
            ['Acompte à verser (R12)', $acompte],
        ],
        'detail' => $detailVue,
        'reservable' => $erreursTarif === [],
        'calcul' => $calcul,
        'taxe' => $taxe,
        'acompte' => $acompte,
    ];
}

Flight::route('POST /devis', function () {
    $db = Base::ouvrir();
    $d = demande();
    $jour = jourDuFormulaire();
    $resultat = calculerDevis($db, $d, $jour);

    page([
        'saisie' => $d,
        'jour' => $jour,
        'message' => $resultat['erreurs'] === []
            ? ['type' => 'ok', 'texte' => 'Demande valide et bungalow disponible.']
            : null,
        'resultat' => $resultat,
    ]);
});

Flight::route('POST /reserver', function () {
    $db = Base::ouvrir();
    $d = demande();
    $jour = jourDuFormulaire();
    $db->exec('BEGIN IMMEDIATE');

    try {
        $erreursIdentite = [];
        if ($d['nom_client'] === '') {
            $erreursIdentite[] = 'Nom client requis.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $erreursIdentite[] = 'Adresse email invalide.';
        }

        $resultat = $erreursIdentite === []
            ? calculerDevis($db, $d, $jour)
            : ['erreurs' => $erreursIdentite, 'lignes' => [], 'detail' => [], 'reservable' => false];

        if (!$resultat['reservable']) {
            $db->exec('ROLLBACK');
            page([
                'saisie' => $d,
                'jour' => $jour,
                'resultat' => $resultat,
            ]);
            return;
        }

        $insert = $db->prepare(
            'INSERT INTO reservation (
                id_bungalow, nom_client, email, arrivee, depart,
                adultes, enfants, statut, net, taxe, verse, cree_le
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $d['id_bungalow'],
            $d['nom_client'],
            $d['email'],
            $d['arrivee'],
            $d['depart'],
            $d['adultes'],
            $d['enfants'],
            'CONFIRMEE',
            $resultat['calcul']['net'],
            $resultat['taxe'],
            $resultat['acompte'],
            $jour,
        ]);
        $db->exec('COMMIT');

        page([
            'saisie' => $d,
            'jour' => $jour,
            'message' => [
                'type' => 'ok',
                'texte' => sprintf(
                    'Réservation enregistrée. Acompte versé : %s Ar. Taxe à payer sur place : %s Ar.',
                    number_format($resultat['acompte'], 0, ',', ' '),
                    number_format($resultat['taxe'], 0, ',', ' ')
                ),
            ],
        ]);
    } catch (Throwable $e) {
        // BEGIN IMMEDIATE a été fait via exec(), donc inTransaction() peut être faux.
        // On tente le ROLLBACK et on ignore s'il n'y a pas de transaction active.
        try {
            $db->exec('ROLLBACK');
        } catch (Throwable $ignored) {
            // aucune transaction à annuler
        }

        page([
            'saisie' => $d,
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Échec de la réservation. Vérifiez les données et réessayez.'],
        ]);
    }
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $db = Base::ouvrir();
    $jour = jourDuFormulaire();
    $idRes = ctype_digit($id) ? (int) $id : 0;

    $service = new Annulation();
    $res = $service->annuler($db, $idRes, $jour, new TarifBase());

    if (!$res['ok']) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => implode(' ', $res['erreurs'] ?? ['Annulation refusée.'])],
        ]);
        return;
    }

    $texte = sprintf(
        'Réservation #%d annulée (%d%%) — pénalité : %d Ar, remboursement : %d Ar, reste dû : %d Ar.',
        $idRes,
        $res['pct'],
        $res['penalite'],
        $res['remboursement'],
        $res['reste_du']
    );

    page([
        'jour' => $jour,
        'message' => ['type' => 'ok', 'texte' => $texte],
    ]);
});

Flight::start();