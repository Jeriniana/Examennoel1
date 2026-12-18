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
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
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
    $minNuits = $tarif->nuitsMinimum($d['arrivee'], $d['depart']);

    $erreursTarif = [];
    if ($calcul['nb_nuits'] < $minNuits) {
        $erreursTarif[] = "Séjour minimal requis : {$minNuits} nuits.";
    }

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
            ? ['type' => 'ok', 'texte' => 'Demande acceptable (niveaux 1 et 2).']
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
            ],
            'detail' => $detailVue,
            'reservable' => $erreursTarif === [],
        ],
    ]);
});

Flight::route('POST /reserver', function () {
    $db = Base::ouvrir();
    $d = demande();
    $jour = jourDuFormulaire();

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

    // R9 — remise fidélité
    $remiseFidelitePct = $tarif->remiseFidelite($db, $d['email'], $jour, $d['arrivee'], $d['depart']);

    // R8 — remise longue durée
    $nbNuits = count(Dates::nuits($d['arrivee'], $d['depart']));
    $remiseDureePct = $tarif->remiseLongueDuree($nbNuits);
    $remiseChoisie = $tarif->remiseAppliquee($remiseDureePct, $remiseFidelitePct);

    // Calcul complet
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
        // $db->beginTransaction();

        // $insert = $db->prepare(
        //     'INSERT INTO reservation (
        //         id_bungalow, nom_client, email, arrivee, depart,
        //         adultes, enfants, statut, net, taxe, verse, cree_le
        //     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        // );

        // $insert->execute([
        //     $d['id_bungalow'],
        //     $d['nom_client'],
        //     $d['email'],
        //     $d['arrivee'],
        //     $d['depart'],
        //     $d['adultes'],
        //     $d['enfants'],
        //     'CONFIRMEE',
        //     $net,
        //     $taxe,
        //     $verse,
        //     $jour,
        // ]);

        // $db->commit();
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
});

Flight::start();