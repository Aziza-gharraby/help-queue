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
