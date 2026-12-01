# Modèle de données

## Diagramme

```mermaid
erDiagram
    USER ||--o{ VEHICLE : "possède"
    USER ||--o{ TRIP : "conduit"
    VEHICLE ||--o{ TRIP : "utilisé pour"
    TRIP ||--|{ TRIP_STOP : "étapes ordonnées"
    CITY ||--o{ TRIP_STOP : "lieu"
    TRIP ||--o{ BOOKING : "réservations"
    USER ||--o{ BOOKING : "passager"
    TRIP_STOP ||--o{ BOOKING : "montée (fromStop)"
    TRIP_STOP ||--o{ BOOKING : "descente (toStop)"
    BOOKING ||--o{ REVIEW : "avis"
    USER ||--o{ REVIEW : "auteur"
    USER ||--o{ REVIEW : "conducteur noté"

    USER {
        int id PK
        string email UK
        json roles
        string password
        string firstName
        string lastName
        string phone
        datetime createdAt
    }
    VEHICLE {
        int id PK
        int owner_id FK
        string brand
        string model
        string color
        string plate
        smallint seats "places passagers"
    }
    CITY {
        int id PK
        string name UK
        float latitude "Nominatim"
        float longitude "Nominatim"
    }
    TRIP {
        int id PK
        int driver_id FK
        int vehicle_id FK
        smallint seatsOffered "≤ places du véhicule"
        string status "published | cancelled | completed"
        text comment
        datetime createdAt
        datetime cancelledAt
    }
    TRIP_STOP {
        int id PK
        int trip_id FK
        int city_id FK
        smallint position "0 = départ ; unique par trajet"
        datetime departureAt
        int priceToNextCents "prix du tronçon suivant"
        float distanceKmToNext "OSRM"
    }
    BOOKING {
        int id PK
        int trip_id FK
        int passenger_id FK
        int from_stop_id FK
        int to_stop_id FK
        smallint seats
        int totalPriceCents "figé à la réservation"
        string status "confirmed | cancelled_by_passenger | cancelled_by_driver | completed"
        datetime paidAt "paiement simulé"
        int refundCents
        datetime createdAt
        datetime cancelledAt
    }
    REVIEW {
        int id PK
        int booking_id FK
        int author_id FK
        int target_id FK
        smallint rating "1 à 5"
        text comment
        datetime createdAt
    }
```

## Les tables et leur rôle

| Table | Rôle |
|---|---|
| `user` | Un seul compte par personne : on est conducteur dès qu'on possède un véhicule, et passager quand on réserve. Le rôle `ROLE_ADMIN` ouvre le back-office. |
| `vehicle` | Les voitures d'un conducteur, avec leur nombre de places passagers. |
| `city` | Les villes, avec leurs coordonnées GPS (géocodées par Nominatim, une seule fois). |
| `trip` | Un trajet publié par un conducteur, avec le véhicule utilisé et le nombre de places proposées. |
| `trip_stop` | Les étapes ordonnées d'un trajet (`position` 0, 1, 2…). Le **tronçon n** relie l'étape n à l'étape n+1. |
| `booking` | La réservation d'une **portion** de trajet : de `fromStop` à `toStop`, pour un nombre de places. |
| `review` | L'avis d'un passager sur le conducteur, rattaché à une réservation réellement effectuée. |

## Choix de conception

**1. Les places se comptent par tronçon, et non par trajet** (décision D1).
Une réservation de l'étape 0 à l'étape 2 occupe les tronçons 0 et 1. Les places libres sur une portion
sont le **minimum** des places libres de chaque tronçon traversé (`SeatMap`). Une place libérée à une étape
est donc revendue pour la suite du trajet.

**2. Pas de table « tronçon »**.
Un tronçon est entièrement défini par deux étapes consécutives : son prix et sa distance sont portés par
l'étape de départ (`priceToNextCents`, `distanceKmToNext`, nuls pour la dernière étape). Une table de plus
aurait dupliqué l'information et compliqué la publication d'un trajet.

**3. Pas de compteur de places stocké**.
Les places occupées sont recalculées à partir des réservations actives, au lieu d'être stockées dans un
compteur qui pourrait se désynchroniser. Pour éviter la surréservation, la réservation se fait dans une
transaction qui verrouille la ligne du trajet (`SELECT … FOR UPDATE`) avant de recompter.

**4. L'argent en centimes entiers**.
Tous les montants sont des entiers en centimes de dirham (`14700` = 147,00 DH) : aucune erreur d'arrondi
liée aux nombres à virgule flottante. Le prix est **figé** dans la réservation (`totalPriceCents`) :
un changement de tarif ultérieur ne modifie pas ce que le passager a payé (décision D2).

**5. Des statuts plutôt que des suppressions**.
Un trajet ou une réservation annulés ne sont jamais supprimés : leur statut change (`cancelled…`) et la
date d'annulation et le remboursement sont conservés. On garde ainsi l'historique, le nombre d'annulations
d'un conducteur affiché sur son profil (D6) et les montants remboursés. Les statuts sont des enums PHP :
une valeur invalide est impossible.

**6. Un avis est lié à une réservation**.
On ne peut noter que quelqu'un avec qui on a réellement voyagé (réservation au statut `completed`).
Une contrainte d'unicité `(booking, author)` empêche les doubles avis (D4).

**7. Contraintes en base, en plus du code**.
Unicité de l'e-mail, du nom de ville, de `(trip, position)` et de `(booking, author)` ; clés étrangères
obligatoires. Même si un bug contournait une règle dans le code, la base refuserait une donnée incohérente.
