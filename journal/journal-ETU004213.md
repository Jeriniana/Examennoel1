# Journal de bord individuel

**Nom et prénom :** NOM Prénom
**Numéro étudiant :** ETU0000
**Binôme avec :** NOM Prénom (ETU0000)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 10h45 | 1 | ajout fonction disponibilite (niveau 1 R2)| `dc076ed` | Ylang 06->10 aout 2026 | bungalow reserve |
| 2 | 18/12 13h05 | 2 | ajout de fonction de remise en fonctions de nombre de nuit et appel fonction (R8) | `34ed2f0` |08->18 avril 2027 | remise 10% avec nombre de nui 7 nuits|
| 3 | 18/12 14h55 | 2 | ajout fonction remisefidelite (R9) | `4717db6` |01->03 avril 2027: email rakoto@exemple.mg  | Remise de 5 % pour remise de fidelite|
| 4 | 18/12 15h30 | 2 | Application remise (R10) | `2bc4988` | 1 → 15 avril 2027 : email faly@exemple.com | La remise s est arrete a 15 au lieu d aller a 23%  |
| 5 | 18/12 16h00 | 2 | Ajout fonctionnalite taxe (R11) | `4559ae7` | 01->04 Avril :2 adulte Ylang| cela affiche un taxe de 12 000ar  |
| 6 | 18/12 16h13 | 2 |  acompte (R12) | `871c507` | 01->04 Avril :2 adulte Ylang | Acompte arrondi de 123 000 ar  |
| 7 | 18/12 16h13 | 3 | verification disponibilite et enregistrement(R15) | `02f2258` |  curl -s -o reponseA.html -X POST http://localhost:8000/reserver
  -d "id_bungalow=1&nom_client=ClientA&email=a@test.mg&arrivee=2027-04-01&depart=2027-04-04&adultes=2&enfants=0&jour=2026-12-18" &

curl -s -o reponseB.html -X POST http://localhost:8000/reserver \
  -d "id_bungalow=1&nom_client=ClientB&email=b@test.mg&arrivee=2027-04-01&depart=2027-04-04&adultes=2&enfants=0&jour=2026-12-18" &


## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
