<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\DemandeValidation;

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

    $stmt = $db->prepare('SELECT capacite FROM bungalow WHERE id = ?');
    $stmt->execute([$d['id_bungalow']]);
    $capacite = $stmt->fetchColumn();
    $capacite = $capacite === false ? null : (int) $capacite;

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

    page([
        'saisie' => $d,
        'jour' => $jour,
        'message' => ['type' => 'ok', 'texte' => 'Demande acceptable (niveau 1).'],
    ]);
});

Flight::start();