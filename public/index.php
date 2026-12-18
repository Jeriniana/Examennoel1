<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\DemandeValidation;
use Bungalows\TarifBase;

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
    $remiseFidelitePct = $tarif->remiseFidelite($db, $d['email'], $jour, $d['arrivee'], $d['depart']);
    $calcul = $tarif->calculerNuits((int) $bungalow['prix_base'], $d['arrivee'], $d['depart'], $remiseFidelitePct);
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
                ['Remise ' . $calcul['remise_type'] . ' (' . $calcul['remise_pct'] . '%)', $calcul['remise']],
                ['Net après remise', $calcul['net']],
            ],
            'detail' => $detailVue,
            'reservable' => $erreursTarif === [],
        ],
    ]);
});

Flight::route('POST /reserver', function () {
    $d = demande();
    $jour = jourDuFormulaire();

<<<<<<< HEAD
    page([
        'saisie' => $d,
        'jour' => $jour,
        'message' => ['type' => 'ok', 'texte' => 'Mode test : aucune insertion en base.'],
    ]);
=======
    if ($d['nom_client'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        page([
            'saisie' => $d,
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Nom client et email valide requis.'],
        ]);
        return;
    }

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
    $remiseFidelitePct = $tarif->remiseFidelite($db, $d['email'], $jour, $d['arrivee'], $d['depart']);
    $calcul = $tarif->calculerNuits((int) $bungalow['prix_base'], $d['arrivee'], $d['depart'], $remiseFidelitePct);
    $minNuits = $tarif->nuitsMinimum($d['arrivee'], $d['depart']);

    if ($calcul['nb_nuits'] < $minNuits) {
        page([
            'saisie' => $d,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => ["Séjour minimal requis : {$minNuits} nuits."],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $net = (int) $calcul['net'];
    $taxe = 0;
    $verse = intdiv($net * 30, 100);

    try {
        $db->beginTransaction();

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
            $net,
            $taxe,
            $verse,
            $jour,
        ]);

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        page([
            'saisie' => $d,
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Échec de l\'enregistrement : ' . $e->getMessage()],
        ]);
        return;
    }

    Flight::redirect('/?jour=' . urlencode($jour));
>>>>>>> 4717db6fb4026ced805321310ea5ffca41a4ab1f
});

Flight::start();
