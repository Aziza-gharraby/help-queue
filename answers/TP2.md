# TP n°2 : formulaires — réponses

## Exercice 1 : des données de test

Après `php artisan migrate:fresh --seed`, la page `/tickets` affiche 8 tickets aux noms inventés (premier lancement : Creola, Lloyd, Marisa, Nicklaus, Daron, Omer, Dashawn, Coleman).

**Question 1. Relancez la commande une seconde fois. Les noms des tickets sont-ils les mêmes ? Pourquoi ?**

**Non**, les noms changent (deuxième lancement : Saul, Chance, Jamil, Omari, Jaunita, Rosie, Theo, Presley). La factory utilise `fake()` (la bibliothèque Faker), qui génère des valeurs **aléatoires** à chaque appel : prénom, sujet tiré au hasard dans `Ticket::TOPICS` et phrase. De plus, `migrate:fresh` supprime toutes les tables et les recrée vides avant le seeder, donc les 8 tickets sont entièrement régénérés à chaque fois.

## Exercice 2 : routes nommées et page de détail

**Question 2. Quelle réponse obtenez-vous pour `/tickets/999` ? Quelle partie du code a cherché le ticket ?**

On obtient une page **404 Not Found**. Ce n'est pas notre code qui a cherché le ticket : c'est Laravel, grâce à la **liaison automatique des modèles** (*route model binding*). Le paramètre `{ticket}` de la route a le même nom que l'argument typé `Ticket $ticket` de la méthode `show()`. Laravel exécute donc automatiquement l'équivalent de `Ticket::findOrFail(999)`. Le ticket n'existe pas, donc Laravel renvoie une 404 sans appeler `show()`.
