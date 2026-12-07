# Help Queue

File d'attente d'aide pour les séances de TP, réalisée avec Laravel (TP 1 à 3, Frameworks Web).
Les étudiants demandent de l'aide avec un formulaire. L'enseignant voit la file, prend un ticket en charge (*Start helping*) puis le marque comme résolu (*Mark as done*).

## Prérequis

- PHP 8.3 ou plus récent, avec l'extension `pdo_sqlite`
- Composer
- Node.js et npm
- Git

## Installation

```bash
git clone https://github.com/aziza-gharraby/help-queue.git help-queue
cd help-queue
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
composer run dev
```

Le fichier de base de données (`database/database.sqlite`) n'est pas dans Git. La commande `php artisan migrate --seed` propose de le créer : répondez **yes**. Elle crée ensuite les tables, les 5 sujets et 8 tickets d'exemple.

Ouvrez ensuite <http://localhost:8000> : la page d'accueil redirige vers la file.

## Pages utiles

| Adresse | Contenu |
|---|---|
| `/tickets` | la file : tickets en cours d'aide, en attente, nombre de tickets résolus |
| `/tickets/create` | formulaire « Ask for help » |
| `/tickets/{id}` | détail d'un ticket, position dans la file, changement de statut, suppression |
| `/topics/{id}` | tous les tickets d'un sujet |
| `/queue.json` | la file d'attente au format JSON |

## Réinitialiser les données

```bash
php artisan migrate:fresh --seed
```

## Réponses aux questions

Les réponses aux questions des TP sont dans le dossier `answers/`.
