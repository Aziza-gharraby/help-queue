# TP2 — Tests manuels

- [x] php artisan migrate:fresh --seed donne 8 tickets
- [x] rejoindre la file ajoute un ticket à la fin, avec le message vert
- [x] un formulaire vide affiche deux messages d'erreur
- [x] un formulaire refusé garde le nom tapé
- [x] Details ouvre le bon ticket ; /tickets/999 répond 404
- [x] la suppression demande une confirmation et affiche Ticket removed.

## Détail des résultats

1. `php artisan migrate:fresh --seed` recrée les tables et lance le seeder. `Ticket::count()` renvoie **8**.
2. Formulaire rempli (Azza, Laravel, « Route::resource ne marche pas ») : retour sur `/tickets` avec « You are in the queue! » et le ticket apparaît en **9ᵉ** position (dernier).
3. Formulaire envoyé vide : « The name field is required. » et « The topic field is required. ».
4. Nom « Azza » et sujet vide : seule l'erreur du sujet s'affiche, et le champ nom contient toujours « Azza ».
5. Le lien **Details** du 3ᵉ ticket ouvre `/tickets/3` avec le bon nom. `/tickets/999` affiche la page **404 Not Found**.
6. **Remove** affiche « Remove this ticket? ». Après OK, retour sur la file avec « Ticket removed. ».
