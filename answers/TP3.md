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
