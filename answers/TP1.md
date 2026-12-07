# TP n°1 : premiers pas avec Laravel — réponses

## Exercice 1 : création du projet

**Question 1. Pourquoi `.env` et `vendor/` sont-ils exclus par `.gitignore` ?**

- `.env` contient la configuration propre à chaque machine et surtout des secrets (la clé `APP_KEY`, les mots de passe de base de données, les clés d'API…). Il ne doit jamais être publié sur GitHub. Le dépôt contient à la place `.env.example`, un modèle sans secrets que chacun copie en `.env`.
- `vendor/` contient les bibliothèques téléchargées par Composer (le framework Laravel lui-même et ses dépendances). Ce dossier est très lourd et il se recrée à l'identique avec `composer install` grâce aux fichiers `composer.json` et `composer.lock`, qui eux sont versionnés. Il est inutile de le stocker dans Git.

## Exercice 2 : découverte du projet

| Fichier | Information relevée |
|---|---|
| `routes/web.php` | `Route::get('/', function () { return view('welcome'); });` : la route `/` renvoie la vue `welcome` |
| `.env` | `DB_CONNECTION=sqlite` |
| `database/migrations/` | **3** migrations : `create_users_table`, `create_cache_table`, `create_jobs_table` |
| `app/Models/User.php` | `#[Fillable(['name', 'email', 'password'])]` : les champs `name`, `email` et `password` |

## Exercice 3 : une première route

**Question 2. Quel code d'erreur obtenez-vous pour `/helo`, et pourquoi ?**

On obtient une erreur **404 Not Found**. Laravel compare l'adresse demandée avec les routes déclarées dans `routes/web.php`. Aucune route ne correspond à `/helo` (il n'existe que `/` et `/hello`), donc Laravel répond « page introuvable ».

## Exercice 4 : une route avec un paramètre

**Question 3. Pourquoi `/hello/a/b` ne fonctionne-t-il pas ?**

`/hello/Azza` affiche « Hello Azza! », mais `/hello/a/b` renvoie une erreur **404**. Le paramètre `{name}` correspond à **un seul segment** de l'URL, c'est-à-dire du texte sans `/`. L'adresse `/hello/a/b` a deux segments après `/hello`, donc elle ne correspond ni à `/hello` ni à `/hello/{name}`. Aucune route ne convient, d'où le 404.

## Exercice 5 : une vue Blade

**Question 4. Que voyez-vous pour `/hello/<marquee>Bob` ? Qu'en déduisez-vous sur le rôle de `{{ }}` ?**

La page affiche littéralement le texte « Hello <marquee>Bob! ». La balise `<marquee>` n'est **pas interprétée** : le texte ne défile pas. Dans le code source de la page, on voit `Hello &lt;marquee&gt;Bob!`.

`{{ }}` **échappe** donc le HTML (Laravel utilise `htmlspecialchars`) : les caractères `<`, `>`, `&` et les guillemets sont transformés en entités HTML avant l'affichage. Cela protège contre les attaques **XSS** : un utilisateur ne peut pas injecter du HTML ou du JavaScript dans la page en passant par l'URL ou un formulaire.

## Exercice 6 : un layout et un contrôleur

La page `/tickets` s'affiche dans le layout `layouts/app.blade.php` : l'en-tête « Help Queue » vient du layout, le titre « Help queue » et le texte « Nobody is waiting yet. » viennent de la section `content` de `tickets/index.blade.php`.

## Exercice 7 : la table des tickets

**Question 5. Combien de colonnes la table contient-elle ? Lesquelles n'avez-vous pas écrites vous-même, et quelle ligne les a créées ?**

`php artisan db:table tickets` affiche **7 colonnes** : `id`, `name`, `topic`, `description`, `status`, `created_at`, `updated_at`.

Les colonnes `created_at` et `updated_at` n'ont pas été écrites une par une : elles sont créées par la ligne **`$table->timestamps();`**. De même, la colonne `id` (entier auto-incrémenté, clé primaire) vient de la ligne `$table->id();`, déjà présente dans la migration générée.

## Exercice 8 : premières données avec tinker

**Question 6. Première ligne du message d'erreur :**

```
Illuminate\Database\Eloquent\MassAssignmentException  Add [name] to fillable property to allow mass assignment on [App\Models\Ticket].
```

*Remarque :* au tout premier essai, tinker a répondu `Class "Ticket" not found`, parce que le modèle venait d'être créé et que tinker ne connaissait pas encore la classe. Après `composer dump-autoload` et un redémarrage de tinker, il crée l'alias (`Aliasing 'Ticket' to 'App\Models\Ticket'`) et on obtient bien l'erreur ci-dessus.

Après l'ajout de `$fillable` dans `app/Models/Ticket.php` et le redémarrage de tinker, les trois tickets (Lina, Omar, Sara) sont créés et `Ticket::count()` répond `3`.

## Exercice 9 : afficher les tickets

**Question 7. Quel numéro porte votre ticket dans la liste, et pourquoi celui-là ?**

Mon ticket (Azza) porte le **numéro 4**. Le contrôleur récupère les tickets avec `Ticket::orderBy('created_at')->get()` : ils sont triés du plus ancien au plus récent. Mon ticket a été créé après ceux de Lina, Omar et Sara, donc il arrive en dernier. Le numéro affiché vient de `$loop->iteration`, qui compte les passages dans la boucle `@forelse` (1, 2, 3, 4) : c'est une position dans la liste, pas l'`id` du ticket.

## Questions de fin de TP

**1. Quand vous ouvrez `/tickets`, par quels fichiers la requête passe-t-elle, et dans quel ordre ?**

1. `public/index.php` : point d'entrée unique de l'application, qui démarre Laravel.
2. `routes/web.php` : Laravel cherche la route `GET /tickets`, qui pointe vers `TicketController@index`.
3. `app/Http/Controllers/TicketController.php` : la méthode `index()` demande les tickets au modèle.
4. `app/Models/Ticket.php` : le modèle Eloquent interroge la table `tickets` de la base SQLite (`database/database.sqlite`).
5. `resources/views/tickets/index.blade.php` : la vue reçoit `$tickets` et construit la liste.
6. `resources/views/layouts/app.blade.php` : le layout entoure la vue (`@extends`). Le HTML final est renvoyé au navigateur.

**2. À quoi sert une migration ? Pourquoi est-ce préférable à une table créée à la main ?**

Une migration décrit en PHP la structure d'une table (création, colonnes, modifications) et la façon d'annuler ce changement (`down()`). Elle est préférable à une table créée à la main parce qu'elle est **versionnée avec le code dans Git**. N'importe qui peut recréer exactement la même base avec `php artisan migrate`, sur son ordinateur comme sur le serveur. L'historique des changements est conservé, on peut revenir en arrière, et aucune étape manuelle ne risque d'être oubliée.

**3. Pourquoi `Ticket::create(...)` échouait-il avant l'ajout de `$fillable` ?**

`create()` fait une **affectation de masse** : il remplit plusieurs colonnes à partir d'un tableau. Par sécurité, Eloquent refuse ce remplissage tant que le modèle ne déclare pas, dans `$fillable`, la liste des colonnes autorisées. Sans cette protection, un utilisateur pourrait envoyer dans un formulaire des champs non prévus (par exemple `status` ou `is_admin`) et les faire enregistrer. Laravel lance donc une `MassAssignmentException`.

## Bonus : page de détail d'un ticket

- Route : `Route::get('/tickets/{ticket}', [TicketController::class, 'show']);`
- Contrôleur : `show(Ticket $ticket)` renvoie la vue `tickets.show`.
- Vue `tickets/show.blade.php` : elle affiche le nom, le sujet, la description et la date (`$ticket->created_at->diffForHumans()`, par exemple « Asked 48 seconds ago »).
- Dans la liste, chaque nom est un lien vers `/tickets/{id}`.

**Que se passe-t-il pour `/tickets/999` ?** Laravel répond **404 Not Found**. Grâce à la liaison automatique des modèles (*route model binding*), le paramètre typé `Ticket $ticket` déclenche une recherche du ticket n°999 en base. Comme il n'existe pas, Laravel arrête la requête avec une erreur 404, avant même d'exécuter la méthode `show()`.
