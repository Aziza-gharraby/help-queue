# TP3 — Statuts et relations

## Exercice 1 : le statut d'un ticket

Sur la page du ticket n°1 (statut `waiting`), le bouton **Start helping** fait passer le statut à `helping` (message « Status updated. ») et le bouton devient **Mark as done**. Après un clic, le statut est `done` et le bouton disparaît (le `@if ($ticket->status !== 'done')` ne l'affiche plus).

**Question 1. En remplaçant la valeur du champ caché `status` par `sleeping`, quel message obtenez-vous ?**

La requête est **refusée** par la validation `Rule::in(Ticket::STATUSES)`. Laravel redirige vers la page du ticket, dont le statut reste `waiting`, et n'affiche pas « Status updated. ». Le message d'erreur produit par la règle est **« The selected status is invalid. »**, vérifié dans tinker avec la même règle.

Remarque : ce message ne s'affiche pas sur la page, car `tickets/show.blade.php` n'a pas de bloc `@error('status')`. On voit seulement que rien n'a changé. L'important est que la valeur `sleeping` n'est jamais enregistrée en base.

## Exercice 2 : les scopes

Après **Start helping** sur le ticket de Justen, la file affiche Justen sous **Being helped**, 6 tickets sous **Waiting (6)** numérotés de 1 à 6, et en bas « **1 solved so far.** ». Le ticket terminé à l'exercice 1 (Erin) n'apparaît plus dans la liste.

**Question 2. Résultat de `Ticket::waiting()->toSql()` dans tinker :**

```
> App\Models\Ticket::waiting()->toSql()
= "select * from \"tickets\" where \"status\" = ? order by \"id\" asc"
```

Le scope produit la requête SQL `select * from "tickets" where "status" = ? order by "id" asc`. Le `?` est un paramètre lié : Laravel envoie la valeur `'waiting'` séparément, ce qui protège contre l'injection SQL. Le `orderBy('id')` du scope ajoute le `order by "id" asc`.

## Exercice 3 : la position dans la file

Un nouveau ticket (« Azza », sujet Database, « Ma migration ne passe pas ») a été créé avec le formulaire. Sa page `/tickets/10` affiche : **« 6 people ahead of you. »**

**Question 3. Combien de personnes sont devant vous ? Vérification avec la section Waiting.**

Il y a **6 personnes** devant moi. Dans la file, la section **Waiting (7)** compte 7 tickets et le mien est le n°**7**. Il y a donc bien 6 tickets avant lui. Justen (en cours d'aide) et Erin (terminé) ne sont pas comptés, car le scope `waiting()` ne garde que le statut `waiting`. Le calcul compare les `id` (`where('id', '<', $ticket->id)`) et non les dates, parce que les tickets du seeder sont créés dans la même seconde.

## Exercice 4 : une table pour les sujets

Après `php artisan migrate:fresh --seed`, tinker confirme la relation :

```
php artisan tinker --execute='echo App\Models\Ticket::first()->topic->name;'
Blade
```

**Question 4. Que contiennent maintenant les badges de sujet sur `/tickets` ? Pourquoi ?**

Chaque badge affiche un **objet JSON complet** au lieu d'un nom, par exemple :
`{"id":3,"name":"Blade","created_at":"2026-12-07T20:48:42.000000Z","updated_at":"2026-12-07T20:48:42.000000Z"}`.

La colonne texte `topic` a été supprimée de la table `tickets` et remplacée par `topic_id`. Dans la vue, `{{ $ticket->topic }}` ne lit donc plus une colonne : il appelle la **relation** `topic()` (`belongsTo`), qui renvoie un **objet `Topic`** entier. Quand Blade affiche un modèle Eloquent avec `{{ }}`, Laravel le convertit en chaîne JSON avec tous ses attributs. Pour n'afficher que le nom, il faut écrire `{{ $ticket->topic->name }}` (exercice 5).

## Exercice 5 : utiliser la relation

Avec `{{ $ticket->topic->name }}`, les badges affichent de nouveau des noms (Blade, Setup…). Le formulaire propose les 5 sujets de la table `topics`, triés par nom : Blade, Database, Git, Laravel, Setup. Leurs `value` sont les `id` (3, 4, 1, 2, 5). Un ticket créé avec le sujet Laravel est bien enregistré avec `topic_id = 2`. `Ticket::with('topic')` charge les sujets de toute la liste en une seule requête supplémentaire, au lieu d'une requête par ticket (problème « N+1 »).

**Question 5. En remplaçant la valeur d'une option par 99, quel message obtenez-vous, et quelle règle l'a produit ?**

Le formulaire est refusé avec le message **« The selected topic id is invalid. »** sous la liste des sujets. Il est produit par la règle **`exists:topics,id`** de `store()`. Elle vérifie qu'une ligne de la table `topics` a bien l'`id` 99. Comme aucun sujet n'a cet id, la validation échoue.

## Exercice 6 : une page par sujet

Le badge de chaque carte est maintenant un lien vers `route('topics.show', $ticket->topic)`. La route `/topics/{topic}` utilise la liaison de modèle : `{topic}` est remplacé par l'id du sujet et `TopicController@show` reçoit directement l'objet `Topic`.

**Question 6. Cliquez sur le badge d'un sujet. Combien de tickets compte ce sujet ?**

En cliquant sur le badge **Blade** du premier ticket, on arrive sur `/topics/3` : « **Topic: Blade** — **3 tickets** » (Xavier, Anjali, Holden). Les tickets sont obtenus avec la relation `$topic->tickets()` (`hasMany`). Le nombre dépend du tirage aléatoire du seeder. À ce moment-là, la base contenait Git 2, Laravel 1, Blade 3, Database 1, Setup 2.

## Exercice 7 : la file en JSON

La route `/` redirige maintenant vers `/tickets` (réponse **302**, `Location: http://localhost:8000/tickets`). La route `/queue.json` renvoie une collection Eloquent, que Laravel convertit automatiquement en JSON (`Content-Type: application/json`).

**Question 7. Combien d'éléments contient la liste ? Quels champs contient l'objet `topic` ? Quel programme, autre qu'un navigateur, pourrait utiliser ces données ?**

- La liste contient **9 éléments** : les 9 tickets au statut `waiting` au moment du test (les 8 du seeder et celui créé à l'exercice 5).
- Chaque élément a les champs `id`, `name`, `description`, `status`, `created_at`, `updated_at`, `topic_id` et un objet **`topic`** chargé par `with('topic')`. L'objet `topic` contient **`id`, `name`, `created_at` et `updated_at`**.
- Exemple de programme : une **application mobile** qui affiche la file d'attente, un **écran d'affichage** dans la salle de TP qui se met à jour seul, un **bot Discord/Slack** qui annonce le prochain étudiant, ou un script en ligne de commande (`curl http://localhost:8000/queue.json`).

## Exercice 8 : un projet que quelqu'un d'autre peut lancer

Le `README.md` de Laravel a été remplacé par les instructions d'installation du projet, dans l'ordre demandé : `git clone`, `cd`, `composer install`, `npm install`, `cp .env.example .env`, `php artisan key:generate`, `php artisan migrate --seed`, `composer run dev`.

Pour vérifier le README, le dépôt a été **cloné dans un dossier vide**, puis les commandes ont été suivies une par une :

1. `git clone … help-queue` puis `cd help-queue` : le dossier ne contient ni `vendor/`, ni `node_modules/`, ni `.env`, ni `database.sqlite` (tous ignorés par Git).
2. `composer install` puis `npm install` : les dépendances sont installées (`found 0 vulnerabilities`).
3. `cp .env.example .env` puis `php artisan key:generate` : « Application key set successfully. »
4. `php artisan migrate --seed` affiche « The SQLite database configured for this application does not exist: database/database.sqlite. Would you like to create it? ». Après la réponse **Yes**, les 6 migrations passent et le seeder s'exécute.
5. `composer run dev` démarre le serveur. Le port 8000 était déjà pris par le projet d'origine, donc `artisan serve` a choisi `http://127.0.0.1:8001`. La page d'accueil redirige vers la file, qui affiche les 8 tickets d'exemple.

**Question 8. Le projet de votre voisin a-t-il démarré ? Si non, quelle étape manquait dans son README ?**

Le projet a **démarré sans erreur** en suivant le README, sans aucune étape supplémentaire. Les points importants sont :

- `cp .env.example .env` et `php artisan key:generate`, car le `.env` n'est pas dans Git. Sans clé, Laravel affiche « No application encryption key has been specified ».
- répondre **yes** à la création de `database.sqlite`.
- `npm install`, car `node_modules/` n'est pas dans Git et `composer run dev` lance Vite.

*(Le test a été fait en clonant notre propre dépôt dans un dossier neuf, comme le ferait un voisin. L'échange de dépôts avec le voisin se fait en séance.)*

## Bonus

**1. Afficher `topic` au lieu de `topic id` dans les messages d'erreur.**
Le troisième argument de `validate()` donne un nom lisible à un champ : `$request->validate([...], [], ['topic_id' => 'topic'])`. Les messages deviennent « The topic field is required. » et « The selected topic is invalid. » au lieu de « The topic id field is required. » et « The selected topic id is invalid. ».

**2. Nombre de tickets par sujet.**
Dans `index()`, `Topic::withCount('tickets')->orderBy('name')->get()` ajoute à chaque sujet un attribut `tickets_count`, calculé par une sous-requête `COUNT`. Au-dessus de la file, la vue affiche un lien par sujet avec ce nombre, par exemple « Blade (3) », « Database (1) », « Git (2) », « Laravel (1) », « Setup (2) ». Chaque lien ouvre la page du sujet.

## Questions de fin de TP

**1. Que fait `Ticket::waiting()`, et pourquoi un scope vaut-il mieux que de répéter le `where` ?**

`Ticket::waiting()` appelle le scope `scopeWaiting`. Il renvoie une requête limitée aux tickets dont le statut est `waiting`, triés par `id` (`select * from "tickets" where "status" = ? order by "id" asc`). On peut ensuite enchaîner d'autres méthodes : `->count()`, `->where(...)`, `->with('topic')`. Le scope donne un **nom** à une règle métier (« être en attente ») et la définit **à un seul endroit**. On l'utilise dans `index()`, `show()` (position) et `/queue.json`. Si la règle change (autre tri, nouveau statut), on modifie une seule méthode au lieu de chercher tous les `where('status', 'waiting')` du projet. Le code est aussi plus lisible.

**2. Quelle table contient la colonne `topic_id`, et pourquoi de ce côté de la relation ?**

C'est la table **`tickets`**. La relation est « un sujet a **plusieurs** tickets, un ticket appartient à **un** sujet ». La clé étrangère va toujours du côté « plusieurs » (`belongsTo`) : chaque ticket stocke l'unique `id` de son sujet. Du côté `topics`, il faudrait stocker une liste d'identifiants dans une seule colonne, ce qui est impossible proprement dans une base relationnelle. `constrained()` ajoute en plus une contrainte de clé étrangère vers `topics.id`.

**3. Qui, en dehors d'un navigateur, pourrait utiliser `/queue.json` ?**

Tout programme capable de faire une requête HTTP et de lire du JSON. Par exemple : une **application mobile** de la file, un **écran d'affichage** dans la salle qui se rafraîchit seul, un **bot Discord ou Slack** qui annonce le prochain étudiant, un **script** (`curl`, Python) qui calcule des statistiques, ou une autre application web (front-end JavaScript, tableau de bord).
