# TP n°2 : formulaires — réponses

## Exercice 1 : des données de test

Après `php artisan migrate:fresh --seed`, la page `/tickets` affiche 8 tickets aux noms inventés (premier lancement : Creola, Lloyd, Marisa, Nicklaus, Daron, Omer, Dashawn, Coleman).

**Question 1. Relancez la commande une seconde fois. Les noms des tickets sont-ils les mêmes ? Pourquoi ?**

**Non**, les noms changent (deuxième lancement : Saul, Chance, Jamil, Omari, Jaunita, Rosie, Theo, Presley). La factory utilise `fake()` (la bibliothèque Faker), qui génère des valeurs **aléatoires** à chaque appel : prénom, sujet tiré au hasard dans `Ticket::TOPICS` et phrase. De plus, `migrate:fresh` supprime toutes les tables et les recrée vides avant le seeder, donc les 8 tickets sont entièrement régénérés à chaque fois.

## Exercice 2 : routes nommées et page de détail

**Question 2. Quelle réponse obtenez-vous pour `/tickets/999` ? Quelle partie du code a cherché le ticket ?**

On obtient une page **404 Not Found**. Ce n'est pas notre code qui a cherché le ticket : c'est Laravel, grâce à la **liaison automatique des modèles** (*route model binding*). Le paramètre `{ticket}` de la route a le même nom que l'argument typé `Ticket $ticket` de la méthode `show()`. Laravel exécute donc automatiquement l'équivalent de `Ticket::findOrFail(999)`. Le ticket n'existe pas, donc Laravel renvoie une 404 sans appeler `show()`.

## Exercice 3 : le formulaire

**Question 3. Quelle réponse obtenez-vous pour `/tickets/create` ? Les routes sont examinées de haut en bas : expliquez ce qui s'est passé.**

On obtient une **404 Not Found**. Laravel essaie les routes dans l'ordre où elles sont écrites. La route `/tickets/{ticket}` était placée **avant** `/tickets/create`, et le mot `create` correspond au paramètre `{ticket}`. Laravel a donc choisi la route `show` et a cherché un ticket dont l'`id` vaut `create`. Aucun ticket ne correspond, d'où la 404. La route `create` n'est jamais atteinte.

Après avoir déplacé la route `create` **au-dessus** de `{ticket}`, la page affiche l'erreur `Route [tickets.store] not defined.` : c'est normal, la route `store` utilisée par le formulaire n'existe pas encore.

## Exercice 4 : enregistrer le formulaire

Après l'envoi du formulaire, on revient sur la file. Le message vert « You are in the queue! » s'affiche une seule fois (il est stocké en session « flash ») et le nouveau ticket apparaît en dernier.

**Question 4. Quel code d'erreur avez-vous obtenu sans `@csrf` ? Contre quel type d'attaque ce jeton protège-t-il ?**

Le code attendu est **419 Page Expired** : la requête POST est refusée parce qu'elle ne contient pas de jeton CSRF valide.

*Observation réelle avec Laravel 13 :* en retirant `@csrf` puis en envoyant le formulaire depuis notre propre page, Chrome n'a **pas** reçu d'erreur et le ticket a été créé. Laravel 13 utilise le middleware `PreventRequestForgery`, qui accepte aussi une requête si le navigateur indique, avec l'en-tête `Sec-Fetch-Site: same-origin`, qu'elle vient du même site. Pour voir la protection agir, on a simulé une attaque : une page servie par un **autre site** (`http://127.0.0.1:8001`) envoie un formulaire vers `http://localhost:8000/tickets` sans jeton. Laravel répond **419 Page Expired** et aucun ticket n'est créé. Avec `curl` (`Sec-Fetch-Site: cross-site`, sans jeton), on obtient aussi HTTP 419.

Ce jeton protège contre l'attaque **CSRF** (*Cross-Site Request Forgery*, falsification de requête intersite). Un site malveillant pourrait faire envoyer, par le navigateur d'un utilisateur connecté, une requête à notre application à son insu. Le jeton secret, généré par Laravel et placé dans un champ caché du formulaire, ne peut pas être deviné par le site pirate : sa requête est donc rejetée.

## Exercice 5 : la validation

| Essai | Message(s) affiché(s) |
|---|---|
| 1. Formulaire complètement vide | `The name field is required.` et `The topic field is required.` |
| 2. Nom rempli (« Azza »), sujet vide | `The topic field is required.` (le nom reste rempli) |
| 3. Option modifiée en `Cooking` avec les outils de développement | `The selected topic is invalid.` |

**Question 5. Dans le deuxième essai, que devient le nom que vous aviez tapé ? Quelle partie de la vue en est responsable ?**

Le nom **reste dans le champ** après le refus du formulaire. C'est l'attribut `value="{{ old('name') }}"` du champ `<input>` qui s'en charge. Quand la validation échoue, Laravel redirige vers le formulaire et garde en session les valeurs envoyées. La fonction `old('name')` les relit. Pour le `<select>`, c'est `@selected(old('topic') === $topic)` qui joue le même rôle.

**Question 6. Le troisième essai est refusé alors que le formulaire ne proposait pas `Cooking`. Pourquoi faut-il toujours valider côté serveur ?**

Le formulaire HTML est entièrement contrôlé par le navigateur, donc par l'utilisateur. On peut modifier les options avec les outils de développement, supprimer les attributs `required`, ou envoyer une requête directement avec `curl` ou Postman sans passer par le formulaire. Les limites côté client ne servent qu'au confort de l'utilisateur et **n'offrent aucune sécurité**. Seule la validation sur le serveur (`Rule::in(Ticket::TOPICS)`) garantit que les données enregistrées sont correctes.

## Exercice 6 : supprimer un ticket

En cliquant sur **Remove**, le navigateur affiche la confirmation « Remove this ticket? ». Après **OK**, on revient sur la file avec le message vert « Ticket removed. » et le ticket a disparu.

**Question 7. Quels champs cachés contient le formulaire de suppression, et à quoi sert chacun ?**

Le code source (Ctrl+U) montre deux champs `type="hidden"` dans le formulaire :

```html
<input type="hidden" name="_token" value="q0BbPt9AEWdGoWY4Ex0CwnjgQcQrBldL4dL9lotK" autocomplete="off">
<input type="hidden" name="_method" value="DELETE">
```

- `_token` est produit par `@csrf`. C'est le jeton secret de la session. Laravel le compare à celui de la session pour refuser les requêtes venant d'un autre site (protection CSRF, erreur 419 sinon).
- `_method` est produit par `@method('DELETE')`. Un formulaire HTML ne sait envoyer que `GET` ou `POST`. Le formulaire est donc envoyé en `POST`, et Laravel lit ce champ pour traiter la requête comme un `DELETE`. Elle arrive ainsi sur la route `Route::delete('/tickets/{ticket}', ...)` (*method spoofing*).

## Exercice 7 : regrouper les routes

**Avant** (cinq routes écrites à la main), `php artisan route:list --path=tickets` :

```
  GET|HEAD   tickets ............ tickets.index › TicketController@index
  POST       tickets ............ tickets.store › TicketController@store
  GET|HEAD   tickets/create ..... tickets.create › TicketController@create
  GET|HEAD   tickets/{ticket} ... tickets.show › TicketController@show
  DELETE     tickets/{ticket} ... tickets.destroy › TicketController@destroy

  Showing [5] routes
```

**Après** `Route::resource('tickets', TicketController::class)->only([...])` :

```
  GET|HEAD   tickets ............ tickets.index › TicketController@index
  POST       tickets ............ tickets.store › TicketController@store
  GET|HEAD   tickets/create ..... tickets.create › TicketController@create
  GET|HEAD   tickets/{ticket} ... tickets.show › TicketController@show
  DELETE     tickets/{ticket} ... tickets.destroy › TicketController@destroy

  Showing [5] routes
```

**Question 8. Qu'est-ce qui a changé ? Pourquoi `Route::resource` fonctionne-t-il avec votre contrôleur sans autre modification ?**

**Rien n'a changé dans le résultat.** Ce sont les mêmes 5 routes, avec les mêmes méthodes HTTP, URL, noms et méthodes du contrôleur. Seul le fichier `routes/web.php` est plus court : 2 lignes au lieu de 5. De plus, `Route::resource` place lui-même `tickets/create` avant `tickets/{ticket}`, donc le problème d'ordre de l'exercice 3 ne peut plus arriver.

Cela fonctionne sans autre modification parce que nous avons suivi dès le début les **conventions de Laravel pour un contrôleur « ressource »**. Les méthodes s'appellent `index`, `create`, `store`, `show` et `destroy`, les routes sont nommées `tickets.index`, `tickets.show`… et le paramètre s'appelle `{ticket}`, ce qui correspond à `show(Ticket $ticket)`. `Route::resource` génère exactement ces noms. Les vues qui utilisent `route('tickets.show', $ticket)` continuent donc de marcher. `->only([...])` limite la génération aux 5 actions que nous avons écrites (pas d'`edit` ni d'`update`).

## Exercice 8 : tests manuels

Voir `answers/TP2-tests.md` : les 6 tests sont cochés.

## Bonus : filtrer par sujet

- Dans `TicketController@index`, `$request->query('topic')` lit le paramètre de l'URL. S'il fait partie de `Ticket::TOPICS`, on ajoute `where('topic', $topic)` à la requête. Une valeur inconnue (par exemple `?topic=Cooking`) est ignorée et toute la file s'affiche.
- Dans `tickets/index.blade.php`, une ligne de liens est ajoutée au-dessus de la liste : « All » et un lien par sujet (`route('tickets.index', ['topic' => $topic])`). Le sujet actif est en gras grâce à `@class`.
- Résultat : `/tickets?topic=Git` n'affiche que les 2 tickets Git (« 2 waiting for Git »).

## Questions de fin de TP

**1. Pourquoi `/tickets/create` répondait-il 404 avant le déplacement de sa route ?**

Laravel examine les routes de haut en bas et prend la première qui correspond. La route `/tickets/{ticket}` était déclarée avant `/tickets/create`. Le mot `create` était donc pris pour un identifiant de ticket. La liaison de modèle cherchait alors un ticket avec l'id `create`, n'en trouvait pas et renvoyait 404. Il faut déclarer `/tickets/create` **avant** `/tickets/{ticket}` (`Route::resource` le fait automatiquement).

**2. Contre quoi `@csrf` protège-t-il, et quelle erreur obtient-on sans lui ?**

Il protège contre la **falsification de requête intersite (CSRF)** : un autre site ne peut pas faire envoyer un formulaire à notre application avec la session de l'utilisateur, car il ne connaît pas le jeton secret. Sans jeton, la requête venant d'un autre site est refusée avec l'erreur **419 Page Expired**. On l'a observé avec la page pirate sur `127.0.0.1:8001` et avec `curl`. Remarque : Laravel 13 accepte aussi une requête du même site signalée par `Sec-Fetch-Site: same-origin`, mais `@csrf` reste obligatoire dans tous les formulaires.

**3. Pourquoi la validation doit-elle se faire sur le serveur, même si le formulaire limite déjà les choix ?**

Le navigateur appartient à l'utilisateur. Il peut modifier le HTML (on l'a fait avec l'option `Cooking`), désactiver les contrôles ou envoyer une requête sans formulaire (curl, Postman). Seul le serveur est sous notre contrôle. La validation `validate()` est donc la seule garantie que les données enregistrées en base sont correctes.
