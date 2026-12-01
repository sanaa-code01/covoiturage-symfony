# Installation — Covoiturage Maroc

Ce guide installe l'application complète (PHP 8.3 / Symfony 7.4, Nginx, MySQL 8) avec Docker,
sur une machine qui n'a ni PHP ni MySQL.

## 1. Prérequis

| Outil | Version | Vérifier |
|---|---|---|
| Docker Desktop (Windows / macOS) ou Docker Engine (Linux) | Docker 24+ avec Compose v2 | `docker compose version` |
| Git | toute version récente | `git --version` |

Ports libres sur la machine : **8080** (site) et **3307** (MySQL, optionnel, pour un client SQL).

> **Windows** : travailler dans WSL 2 (Ubuntu) et activer *Settings → Resources → WSL integration* dans Docker Desktop.

## 2. Installation (une seule commande)

```bash
git clone https://github.com/sanaa-code01/covoiturage-symfony.git
cd covoiturage-symfony
docker compose up --build
```

Au **premier démarrage** (3 à 6 minutes selon la connexion), le conteneur PHP enchaîne automatiquement :

1. l'installation des dépendances Composer ;
2. les migrations Doctrine (création des tables) ;
3. le chargement des **données de démonstration**, seulement si la base est vide ;
4. la préparation de la base de test.

L'application est prête quand le journal affiche :

```
[entrypoint] Application prête sur http://localhost:8080
```

Ouvrir ensuite **http://localhost:8080**.

Pour lancer en arrière-plan : `docker compose up -d --build`, puis suivre le démarrage avec `docker compose logs -f php`.

## 3. Comptes de démonstration

Mot de passe pour tous les comptes : **`password`**

| Rôle | E-mail | Pour tester |
|---|---|---|
| Administrateur | `admin@covoiturage.ma` | Back-office et tableau de bord : http://localhost:8080/admin |
| Conducteur | `youssef@demo.ma` | Mes trajets, passagers, annulation, publication avec prix suggéré |
| Conductrice | `salma@demo.ma` | Trajet Agadir → Marrakech → Casablanca, avis reçus |
| Passagère | `imane@demo.ma` | Réservations à venir, annulation, avis à déposer |
| Passager | `omar@demo.ma` | Réservation sur un tronçon complet |

Les données de démo contiennent 12 villes marocaines, 9 trajets avec étapes (à venir, effectués, un annulé),
des réservations partielles sur des tronçons et des avis.

**Scénario conseillé pour voir la règle principale** : connecté en `imane@demo.ma`, ouvrir le trajet
Agadir → Essaouira → Casablanca. Le tronçon Essaouira → Casablanca est complet : la réservation
Agadir → Casablanca est refusée, mais Agadir → Essaouira reste possible.

## 4. Commandes utiles

```bash
# Tests automatisés (base MySQL de test séparée)
docker compose exec -u www-data php php bin/phpunit --testdox

# Remettre les données de démonstration à zéro
docker compose exec -u www-data php php bin/console doctrine:fixtures:load --no-interaction

# Marquer comme effectués les trajets arrivés (ouvre le dépôt d'avis) — à planifier en cron en production
docker compose exec -u www-data php php bin/console app:trips:complete

# Géocoder les villes ajoutées depuis l'administration (Nominatim, 1 requête/seconde)
docker compose exec -u www-data php php bin/console app:cities:geocode

# Arrêter / tout supprimer (y compris la base)
docker compose down
docker compose down -v
```

## 5. Dépannage

| Symptôme | Cause probable | Solution |
|---|---|---|
| `502 Bad Gateway` juste après le lancement | Composer installe encore les dépendances | Attendre le message « Application prête » (`docker compose logs -f php`) |
| `port is already allocated` (8080 ou 3307) | Port déjà utilisé par un autre programme | Libérer le port, ou changer `"8080:80"` / `"3307:3306"` dans `compose.yaml` |
| `container ... database ... is unhealthy` | Premier démarrage de MySQL lent | Relancer `docker compose up` : l'initialisation reprend où elle s'était arrêtée |
| `error getting credentials` (WSL) | Le gestionnaire d'identifiants de Docker Desktop n'est pas accessible depuis WSL | Dans `~/.docker/config.json`, supprimer ou renommer la clé `"credsStore"` |
| `docker: command not found` (WSL) | Intégration WSL désactivée | Docker Desktop → *Settings → Resources → WSL integration* → activer la distribution |
| Fichiers créés par le conteneur non modifiables (Linux) | Votre identifiant utilisateur n'est pas 1000 | `docker compose build --build-arg UID=$(id -u) --build-arg GID=$(id -g)` puis `docker compose up` |
| Carte sans tracé ou prix non suggérés | Pas d'accès Internet vers OpenStreetMap | L'application reste utilisable : prix saisis à la main, carte en lignes droites |
| Repartir de zéro | — | `docker compose down -v` puis `docker compose up --build` |

## 6. Variables d'environnement

Voir `.env.example`. En Docker, `DATABASE_URL` est fourni par `compose.yaml`.
Les identifiants MySQL (`app` / `app`, `root` / `root`) sont des valeurs de démonstration locales, à changer en production.
