# Covoiturage Maroc

[![Tests](https://github.com/sanaa-code01/covoiturage-symfony/actions/workflows/tests.yml/badge.svg)](https://github.com/sanaa-code01/covoiturage-symfony/actions/workflows/tests.yml)

Plateforme de covoiturage régional entre les villes du Maroc, réalisée pour le **PFE Challenge EMC**
(sujet 3 : covoiturage).

Les conducteurs publient des trajets avec des étapes (par exemple Agadir → Essaouira → Casablanca) ;
les passagers réservent **tout ou partie** du trajet et paient seulement les tronçons parcourus.

**Stack** : PHP 8.3, Symfony 7.4, Doctrine ORM, MySQL 8, Twig + Bootstrap 5, EasyAdmin 5, PHPUnit,
Docker (PHP-FPM, Nginx, MySQL). API externes : Nominatim et OSRM (OpenStreetMap), carte Leaflet.

## Aperçu

| Accueil : carte réelle et trajets sur la route | Réserver une portion, prix en direct |
|---|---|
| ![Accueil](docs/captures/apercu-accueil.png) | ![Page d'un trajet](docs/captures/apercu-trajet.png) |
| **Mes réservations : à venir et historique** | **Back-office : tableau de bord** |
| ![Mes réservations](docs/captures/apercu-reservations.png) | ![Tableau de bord](docs/captures/apercu-admin.png) |

<details>
<summary>Toutes les captures</summary>

| | |
|---|---|
| **Publier un trajet (prix suggéré)** ![Publier](docs/captures/publier.png) | **Mes trajets (passagers par tronçon)** ![Mes trajets](docs/captures/mes-trajets.png) |
| **Profil d'un conducteur** ![Profil](docs/captures/profil-conducteur.png) | **Mes véhicules** ![Véhicules](docs/captures/vehicules.png) |
| **Connexion** ![Connexion](docs/captures/connexion.png) | **Inscription** ![Inscription](docs/captures/inscription.png) |
| **Back-office : trajets** ![Trajets](docs/captures/admin-trajets.png) | **Back-office : réservations** ![Réservations](docs/captures/admin-reservations.png) |

</details>

## Lancer le projet


```bash
git clone https://github.com/sanaa-code01/covoiturage-symfony.git
cd covoiturage-symfony
docker compose up --build
```

Puis ouvrir http://localhost:8080 — comptes de démonstration (mot de passe `password`) :
`admin@covoiturage.ma`, `youssef@demo.ma` (conducteur), `imane@demo.ma` (passagère).
Détails, commandes et dépannage : **[INSTALL.md](INSTALL.md)**.

## Niveaux atteints

| Niveau | État | Contenu |
|---|---|---|
| 1 — Modéliser | ✅ | 7 entités, migrations, données de démo réalistes, back-office EasyAdmin avec tableau de bord |
| 2 — Règles métier | ✅ | Places par tronçon, aucune surréservation (verrou pessimiste), annulations et remboursements, avis |
| 3 — Produit | ✅ | Comptes et rôles, recherche par portion, réservation, espaces passager et conducteur, profils |
| 4 — API externe | ✅ | Prix suggéré selon la distance routière réelle (OSRM), géocodage (Nominatim), carte du trajet |
| 5 — Livrer | ✅ | `docker compose up` installe tout : dépendances, migrations, données de démo ; `INSTALL.md` |

## Ce qui fonctionne

- **Recherche** par ville de départ, ville d'arrivée et date, y compris sur une portion d'un trajet plus long.
- **Réservation** d'une portion pour une ou plusieurs places, avec paiement simulé ; le prix est la somme des tronçons traversés.
- **Places par tronçon** : une place libérée à une étape est revendue pour la suite ; les places libres de chaque tronçon sont affichées.
- **Pas de surréservation** même en cas de réservations simultanées : transaction + `SELECT … FOR UPDATE` sur le trajet (testé).
- **Annulation passager** : 100 % remboursé le jour de la réservation, 75 % ensuite, impossible le jour du trajet.
- **Annulation conducteur** : jusqu'au départ, tous les passagers remboursés à 100 %, annulation visible sur son profil.
- **Avis** : le passager note le conducteur après un trajet effectué, une fois, dans les 14 jours.
- **Espace conducteur** : véhicules, publication d'un trajet jusqu'à 5 étapes avec prix suggérés, liste des passagers.
- **Carte** du trajet avec le tracé routier réel ; l'application reste utilisable si les API ne répondent pas.
- **Back-office** : gestion de toutes les données et indicateurs (trajets, réservations, volume, portions les plus demandées).
- **SEO** : balises meta par page, Open Graph, `sitemap.xml`, `robots.txt`.

## Ce qui reste à faire

- **Écran de modification d'un trajet** : la règle est en place (`TripService::assertEditable`, D7) mais il n'y a pas encore d'écran ; aujourd'hui un conducteur annule et republie.
- **Notifications** : prévenir les passagers par e-mail en cas d'annulation par le conducteur.
- **Planification** : `app:trips:complete` (passage des trajets en « effectué ») est à lancer en cron en production.
- **Notation des passagers** par les conducteurs, écartée dans cette version (D4).

## Documentation

- [docs/MODELE.md](docs/MODELE.md) — modèle de données (diagramme Mermaid) et choix de conception
- [docs/DECISIONS.md](docs/DECISIONS.md) — journal daté des décisions et réponses aux « Questions à trancher »
- [INSTALL.md](INSTALL.md) — installation pas à pas, comptes de démo, dépannage
- `tests/` — tests unitaires et d'intégration : `docker compose exec -u www-data php php bin/phpunit --testdox`
