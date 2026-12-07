# TP n°2 : formulaires — réponses

## Exercice 1 : des données de test

Après `php artisan migrate:fresh --seed`, la page `/tickets` affiche 8 tickets aux noms inventés (premier lancement : Creola, Lloyd, Marisa, Nicklaus, Daron, Omer, Dashawn, Coleman).

**Question 1. Relancez la commande une seconde fois. Les noms des tickets sont-ils les mêmes ? Pourquoi ?**

**Non**, les noms changent (deuxième lancement : Saul, Chance, Jamil, Omari, Jaunita, Rosie, Theo, Presley). La factory utilise `fake()` (la bibliothèque Faker), qui génère des valeurs **aléatoires** à chaque appel : prénom, sujet tiré au hasard dans `Ticket::TOPICS` et phrase. De plus, `migrate:fresh` supprime toutes les tables et les recrée vides avant le seeder, donc les 8 tickets sont entièrement régénérés à chaque fois.
