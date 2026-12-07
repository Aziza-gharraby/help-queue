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
