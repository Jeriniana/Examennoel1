# Journal d'usage de l'IA individuel

**Nom et prénom :** RAVELONAHIANA Tiana Jeriniaina
**Numéro étudiant :** ETU4357
**Binôme avec :** RAMANATSOA Antsompitahiana Dave (ETU4213)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | | Gemini | Stratégie de fusion Git après divergence entre `main` et `origin/main` | Gardée | Exécution de `git pull --no-rebase origin main` et inspection des conflits | `git status` et résolution manuelle dans `public/index.php` | |
| 2 | | Gemini | Diagnostic d'erreur de syntaxe `unexpected token "<<"` et résolution du conflit dans `public/index.php` | Modifiée | Conservation de `POST /reserver` en mode test côté `HEAD` et maintien de `disponibilite()` dans `POST /devis` | `php -l public/index.php` sans erreur | |
| 3 | | Gemini | Vérification de la compatibilité entre `public/index.php` et `TarifBase::calculerNuits()` | Gardée | Contrôle des paramètres de `calculerNuits()` et préparation de l'alignement avec `remiseFidelite()` | Relecture croisée de `src/TarifBase.php` et `public/index.php` | |
| 4 | | Gemini | Implémentation de l'annulation R13–R14 (`src/Annulation.php`, route `POST /annuler/@id` et table de décision) | Gardée | Intégration de la route dans `public/index.php` et vérification du calcul des seuils doublés en haute saison | Test CLI sur réservation `#3` (`2026-12-27` → 0 %, 137 000 Ar remboursés) | |

## Bilan personnel

1. Le suivi des conflits Git exige de vérifier non seulement la syntaxe (`php -l`), mais aussi la cohérence des signatures de méthodes (`calculerNuits`) et l'ouverture de la connexion PDO (`Base::ouvrir()`).
2. L'annulation logique (`ANNULEE`) avec transaction `BEGIN IMMEDIATE` préserve la traçabilité financière (pénalité, remboursement, reste dû) tout en libérant les dates.
3. En R14, seuls les seuils liés à la nuit d'arrivée sont doublés en haute saison ; les heures et hash de commits non encore figés doivent rester exacts avant le push final.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.       