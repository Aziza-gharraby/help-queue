# TP n°1 : premiers pas avec Laravel — réponses

## Exercice 1 : création du projet

**Question 1. Pourquoi `.env` et `vendor/` sont-ils exclus par `.gitignore` ?**

- `.env` contient la configuration propre à chaque machine et surtout des secrets (la clé `APP_KEY`, les mots de passe de base de données, les clés d'API…). Il ne doit jamais être publié sur GitHub. Le dépôt contient à la place `.env.example`, un modèle sans secrets que chacun copie en `.env`.
- `vendor/` contient les bibliothèques téléchargées par Composer (le framework Laravel lui-même et ses dépendances). Ce dossier est très lourd et il se recrée à l'identique avec `composer install` grâce aux fichiers `composer.json` et `composer.lock`, qui eux sont versionnés. Il est inutile de le stocker dans Git.
