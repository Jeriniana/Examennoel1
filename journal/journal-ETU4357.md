
# Journal de bord individuel (exemple rempli)

**Nom et prénom :** RAVELONAHIANA Tiana Jeriniaina
**Numéro étudiant :** ETU4357
**Binôme avec :** RAMANATSOA Antsompitahiana Dave
**Numéro étudiant :** ETU4213

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h20 | 1 | Ajout de `src/DemandeValidation.php` (R1, R3, R4) | `1bc9644` | 9 cas en CLI (dont Vanille 2+4 → OK, 30 février → erreur unique de date, 0 adulte, 31 nuits, passé, capacité dépassée, bungalow inexistant) | Aucune remarque |
| 2 | 18/12 12h10 | 1 | Correction `public/index.php` + route `POST /devis` | `2a9bffd` | `GET /` 200, `POST /devis` testé sur `2027-02-30` | Push différé |
| 3 | 18/12 12h58 | 2 | Création `src/TarifBase.php` (R5–R7) | `ccfa1c2` | `calculerNuits(120000, '2027-07-16', '2027-07-19')` et `nuitsMinimum('2026-12-28', '2027-01-02')` | Correction borne `12-24..01-01` à vérifier |
| 4 | 18/12 13h39 | 2 | Mise à jour `public/index.php` (devis, réservation et tests) | `2db4b43` | Ajout des requêtes/tests dans `index.php` | Mode test sans insertion en base côté `HEAD` |
| 5 | 18/12 14h50 | 2 | Ajout de `DemandeValidation::disponibilite()` et vérification des conflits `CONFIRMEE` | `538e944` | `POST /devis` sur Ylang (`2026-08-06 → 2026-08-10`, jour `2026-08-01`) avec ligne `Test Ylang` (`2026-08-05 → 2026-08-09`) → erreur d'indisponibilité | Ligne de test `test-ylang@example.com` à nettoyer après essai |
| 6 | 18/12 14h49 | 2 | Résolution du conflit de fusion `public/index.php` (`git pull --no-rebase origin main`) | `e584287` | `php -l public/index.php` sans erreur ; `POST /reserver` conservé en mode test | Vérifier l'alignement de `calculerNuits()` avec `remiseFidelite()` et la transaction `INSERT` avant finalisation |
| 7 |18/12 15h16 | 3 | Ajout de `src/Annulation.php` (R13–R14) et route `POST /annuler/@id` dans `public/index.php` | f33863c| Test CLI sur réservation `#3` (`2026-12-27` → 0 %, 137 000 Ar remboursés) | À vérifier aussi sur `2027-01-03`, `2027-01-05`, `2027-01-14` et haute saison |


## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `2a6b9c0` |
| 2 | `niveau-2` | `e584287` |
| 3 | `niveau-3` | f33863c|

