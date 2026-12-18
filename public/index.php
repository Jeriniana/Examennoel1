<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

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

Flight::route('POST /devis', function () {
    $db = Base::ouvrir();
    $d = demande();
    $jour = jourDuFormulaire();

    $stmt = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = ?');
    $stmt->execute([$d['id_bungalow']]);
    $bungalow = $stmt->fetch();

    $capacite = $bungalow === false ? null : (int) $bungalow['capacite'];

    $validation = new DemandeValidation();
    $erreurs = $validation->valider(
        $d['arrivee'],
        $d['depart'],
        $jour,
        $d['adultes'],
        $d['enfants'],
        $capacite
    );

    if ($erreurs !== []) {
        page([
            'saisie' => $d,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $tarif = new TarifBase();
    // R9 — remise fidélité (0, 5 ou 8 %)
    $remiseFidelitePct = $tarif->remiseFidelite($db, $d['email'], $jour, $d['arrivee'], $d['depart']);

    // R8 — remise longue durée (0, 10 ou 15 %)
    $nbNuits = count(Dates::nuits($d['arrivee'], $d['depart']));
    $remiseDureePct = $tarif->remiseLongueDuree($nbNuits);

    // Calcul complet (applique le max des deux remises, règle R10)
    $calcul = $tarif->calculerNuits((int) $bungalow['prix_base'], $d['arrivee'], $d['depart'], $remiseFidelitePct);
    // R11 — Taxe de séjour
    $taxe = $tarif->taxeSejour($d['adultes'], $calcul['nb_nuits']);
    // R12 — Acompte (30 % du net hors taxe, ou net entier si arrivée < 7 jours)
    $acompte = $tarif->acompte((int) $calcul['net'], $jour, $d['arrivee']);
    $minNuits = $tarif->nuitsMinimum($d['arrivee'], $d['depart']);

    $stmtRes = $db->prepare(
        'SELECT arrivee, depart, statut FROM reservation WHERE id_bungalow = ?'
    );
    $stmtRes->execute([$d['id_bungalow']]);
    $reservationsBungalow = $stmtRes->fetchAll();

    $erreursDispo = $validation->disponibilite(
        $d['arrivee'],
        $d['depart'],
        $reservationsBungalow
    );

    $erreursTarif = [];
    if ($calcul['nb_nuits'] < $minNuits) {
        $erreursTarif[] = "Séjour minimal requis : {$minNuits} nuits.";
    }
    $erreursTarif = array_merge($erreursTarif, $erreursDispo);

    $detailVue = array_map(
        fn(array $n) => [
            $n['date'] . ' (' . $n['saison_pct'] . '% / WE ' . $n['weekend_pct'] . '%)',
            $n['prix'],
        ],
        $calcul['detail']
    );

    page([
        'saisie' => $d,
        'jour' => $jour,
        'message' => $erreursTarif === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable (niveaux 1 et 2) et bungalow disponible.']
            : null,
        'resultat' => [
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
                ['Acompte à verser (R12)', $acompte]
            ],
            'detail' => $detailVue,
            'reservable' => $erreursTarif === [],
        ],
    ]);
});

Flight::route('POST /reserver', function () {
    $d = demande();
    $jour = jourDuFormulaire();

    page([
        'saisie' => $d,
        'jour' => $jour,
        'message' => ['type' => 'ok', 'texte' => 'Mode test : aucune insertion en base.'],
    ]);
});

Flight::start();
