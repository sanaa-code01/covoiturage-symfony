# Journal des décisions

Sujet choisi : plateforme de covoiturage régional (Sujet 3).
Dans ce journal, je note chaque décision que j'ai prise face à une « Question à trancher »
de l'énoncé ou à un point ambigu, avec les options que j'ai envisagées et pourquoi j'ai choisi.

---

## D1 — 2026-11-30 — Une place libérée à une étape peut-elle être revendue ?

**Options que j'ai envisagées :**
- A. Oui : les places sont comptées par tronçon.
- B. Non : une place réservée reste bloquée sur tout le trajet.

**Ma décision :** j'ai choisi A, je compte les places par tronçon.

**Pourquoi :** quand un passager descend à une étape, sa place se libère pour la suite.
Le conducteur remplit mieux sa voiture et d'autres passagers peuvent en profiter.

**Conséquence sur le modèle :** une réservation va d'une étape de départ à une étape d'arrivée.
Pour une portion, les places libres sont le minimum des places libres de chaque tronçon traversé.

---

## D2 — 2026-11-30 — Comment se calcule le prix d'une portion ?

**Options que j'ai envisagées :**
- A. Un prix par tronçon fixé par le conducteur.
- B. Un prix global réparti au prorata des kilomètres.
- C. Un prix pour chaque couple d'étapes.

**Ma décision :** je n'ai retenu aucune option telle quelle, j'ai combiné A et B.
Le conducteur fixe le prix de chaque tronçon, et l'application lui propose un prix suggéré
calculé à partir de la distance routière réelle (OSRM). Il garde le contrôle, mais il est aidé.
Le prix d'une portion est la somme des tronçons traversés, multipliée par le nombre de places.

**Le tarif suggéré :** j'ai retenu 0,30 DH par km et par passager.
J'ai calculé : gasoil ≈ 16,5 DH/L × 6,5 L/100 km ≈ 1,07 DH/km pour la voiture,
partagé entre le conducteur et environ 3 passagers ≈ 0,27 DH/km, arrondi à 0,30 pour les péages.

**Prix figé :** j'enregistre le prix au moment de la réservation, comme un reçu.
Si le conducteur change un prix après, les réservations déjà faites ne changent pas.

---

## D3 — 2026-11-30 — Un passager peut-il réserver plusieurs places ?

**Ma décision :** oui, par exemple pour voyager en famille.
Au départ je pensais limiter au nombre de places de la voiture, mais j'ai corrigé :
le maximum, c'est le nombre de places encore libres sur les tronçons demandés.

---

## D4 — 2026-11-30 — Qui note qui, et quand ?

**Options que j'ai envisagées :** passager → conducteur, conducteur → passager, ou les deux.

**Ma décision :** seul le passager note le conducteur (note de 1 à 5 et un commentaire),
une seule fois par réservation, après un trajet effectué, dans les 14 jours après l'arrivée.

**Pourquoi :** c'est le passager qui choisit son conducteur, la note l'aide à décider.
Noter les passagers est une évolution que j'ajouterais plus tard
(par exemple pour les passagers qui ne se présentent pas).

---

## D5 — 2026-11-30 — Annulation par le passager

**Ma décision :**
- Annulation le jour même de la réservation : remboursement à 100 % (délai de réflexion).
- Annulation plus tard, mais avant le jour du trajet : remboursement à 75 % (je retiens 25 %).
- Le jour du trajet : l'annulation n'est plus possible.

**Pourquoi :** je veux laisser au passager le droit de changer d'avis juste après avoir réservé,
tout en protégeant le conducteur contre les annulations tardives qui lui font perdre une place.

---

## D6 — 2026-11-30 — Annulation par le conducteur

**Mon idée de départ :** interdire l'annulation et obliger le conducteur à transférer le trajet
à un autre conducteur disponible, ou à changer la date.

**Pourquoi j'ai changé d'avis :**
- les passagers ont choisi ce conducteur et ce véhicule, leur imposer quelqu'un d'autre sans leur accord pose problème ;
- changer la date contredit ma décision D7, et les passagers ne sont peut-être pas disponibles ;
- dans la vraie vie, on ne peut pas empêcher un conducteur d'annuler (panne, maladie).

**Ma décision :** le conducteur peut annuler jusqu'au départ.
Tous les passagers sont remboursés à 100 % automatiquement,
et l'annulation reste visible sur son profil (nombre d'annulations).

---

## D7 — 2026-11-30 — Le conducteur modifie un horaire ou supprime une étape

**Ma décision :** c'est possible tant que personne n'a réservé.
Dès la première réservation, les horaires et les étapes sont figés.

**Pourquoi :** le passager a réservé en fonction de ces horaires et de ces étapes,
il faut les respecter.

---

## D8 — 2026-11-30 — Le style de l'interface

**Constat :** la première version des écrans fonctionnait, mais je ne l'aimais pas :
une simple barre verte et des cartes basiques, l'application ne donnait pas envie de réserver.

**Options que j'ai envisagées :**
- un style « application moderne », proche des plateformes de covoiturage connues ;
- une touche marocaine (couleurs terre et sable, motifs zellige) ;
- un style minimaliste ;
- un mode sombre.

**Ma décision :** le style « application moderne ».
Un passager doit trouver un trajet en quelques secondes : une grande barre de recherche,
des cartes avec l'horaire et le prix bien visibles, et des repères qu'il connaît déjà
grâce aux autres applications de covoiturage.

**Ce que j'ai corrigé moi-même :** après le nouveau design, le menu se coupait sur deux lignes
(« Publier un / trajet »). J'ai ajouté une règle CSS (`white-space: nowrap`) pour le garder sur une seule ligne.

---

## D9 — 2026-11-30 — Les API externes de cartographie

**Mon besoin :** proposer au conducteur un prix basé sur la distance routière réelle (niveau 4) et afficher le trajet sur une carte.

**Options que j'ai envisagées :**
- Google Maps : très complet, mais il demande une clé API et une carte bancaire, et devient payant au-delà d'un quota.
- OpenStreetMap : Nominatim (ville → coordonnées GPS) et OSRM (distance routière et tracé), gratuits et sans clé.

**Ma décision :** j'ai choisi OpenStreetMap (Nominatim + OSRM), avec la bibliothèque Leaflet pour la carte.

**Comment je respecte leurs conditions d'utilisation :**
- chaque requête envoie un User-Agent qui identifie mon application (Nominatim l'exige) ;
- je garde les réponses en cache 30 jours : une ville n'est géocodée qu'une seule fois, puis ses coordonnées restent en base ;
- je n'envoie pas plus d'une requête par seconde à Nominatim ;
- je n'appelle jamais les API en masse : seulement quand le conducteur clique sur « Suggérer les prix » ou ouvre une carte ;
- j'affiche l'attribution « © contributeurs OpenStreetMap » sous la carte.

**Si le service ne répond pas :** j'ai voulu que l'application continue de fonctionner. Le conducteur saisit ses prix à la main,
et la carte relie les étapes par des lignes droites.

**En production :** le serveur OSRM public est fait pour un usage léger ; avec beaucoup d'utilisateurs, j'hébergerais ma propre instance.

---

## D10 — 2026-11-30 — Empêcher la surréservation lors de réservations simultanées

**Le problème :** deux passagers réservent la dernière place au même moment. Sans protection, les deux lisent
« 1 place libre » et les deux réservations sont acceptées.

**Options que j'ai comparées :**
- un compteur de places dans la table des trajets : il en faudrait un par tronçon, et il risque de ne plus correspondre aux réservations ;
- un verrou optimiste (numéro de version) : la deuxième réservation échoue et le passager doit recommencer ;
- un verrou pessimiste : la deuxième réservation attend la fin de la première, puis recompte les places.

**Ma décision :** j'ai retenu le verrou pessimiste. La réservation se fait dans une transaction qui verrouille la ligne
du trajet (`SELECT … FOR UPDATE`), recompte les places libres à partir des réservations, puis enregistre.
C'est une solution proposée par l'IA : je l'ai comprise, puis vérifiée avec un test automatisé qui montre qu'une réservation
attend bien le verrou tenu par une autre transaction.

**Pourquoi :** les places sont toujours calculées à partir des réservations réelles, sans compteur à maintenir,
et l'attente ne dure que quelques millisecondes. L'annulation par le conducteur prend le même verrou.

---

## D11 — 2026-11-30 — Les montants en centimes

**Ma décision :** j'enregistre tous les montants (prix des tronçons, prix des réservations, remboursements) en nombres entiers
de centimes de dirham : 147,00 DH devient `14700`. C'est une proposition de l'IA que j'ai validée.

**Pourquoi :** les nombres à virgule ne représentent pas exactement certaines valeurs (0,1 + 0,2 ≠ 0,3),
ce qui crée des erreurs d'arrondi sur les sommes et les pourcentages de remboursement. Avec des entiers, mes calculs sont exacts.
Je convertis en « 147,00 DH » seulement à l'affichage.

---

## D12 — 2026-11-30 — Un seul type de compte

**Options que j'ai envisagées :** deux types de comptes (conducteur et passager), ou un seul compte pour tout le monde.

**Ma décision :** un seul compte. Une personne devient conductrice dès qu'elle ajoute un véhicule,
et passagère quand elle réserve. Le rôle administrateur (`ROLE_ADMIN`) donne accès au back-office.

**Pourquoi :** en covoiturage, la même personne conduit parfois et voyage parfois comme passagère.
Avec deux comptes, elle devrait se déconnecter, gérer deux profils et deux réputations.

---

## Mes hypothèses

Points que l'énoncé ne précise pas, sur lesquels j'ai fait une hypothèse :

- **Paiement simulé** : il n'y a pas de vrai paiement. Je considère la réservation payée immédiatement,
  et j'enregistre les remboursements (montant et date) sans transfert réel.
- **Trajet effectué** : un trajet est effectué quand l'heure de sa dernière étape est passée. Le conducteur peut le marquer
  lui-même, ou la commande `app:trips:complete` le fait (à lancer régulièrement en production). C'est ce qui ouvre le dépôt d'avis.
- **Heure** : tous les horaires sont en heure du Maroc (fuseau `Africa/Casablanca`).
- **Prix d'un tronçon** : il est par place ; deux places coûtent deux fois le prix.
- **Étapes** : un trajet a au plus 5 étapes, et une même ville ne peut pas y apparaître deux fois.

## D13 — 2026-12-02 — Refonte visuelle : thème Furrow, vraie carte et accent bleu

**Contexte.** L'interface de départ (Bootstrap par défaut) était correcte mais banale. Je voulais une identité visuelle qui donne envie d'utiliser l'application.

**Décision.**
- J'ai essayé trois thèmes du kit Hallmark (Wayfind, Solstice, Furrow) et j'ai choisi **Furrow** : chaleureux, lisible, avec des boutons qui ressemblent à de vraies touches.
- J'ai demandé une **vraie carte OpenStreetMap** en fond de l'accueil plutôt qu'une carte dessinée : chaque trajet est tracé sur la route réelle (OSRM, déjà utilisé au niveau 4), et un clic sur une ville remplit le départ puis l'arrivée.
- J'ai demandé un **océan bleu clair**, puis de remplacer l'orange par un **bleu océan** dans toute l'application, pour que le site et la carte forment un ensemble.
- J'ai remplacé les « billets » des réservations par un **historique de commandes** (à venir / historique), plus proche de ce qu'un passager attend.

**Ce que j'ai écarté.** Une photo du véhicule (upload, stockage, plaques d'immatriculation = données personnelles) et une version anglaise (le public visé est marocain et francophone) : ce sont des pistes d'amélioration, pas des priorités pour la livraison.

**Mise en œuvre.** J'ai pris les décisions et validé chaque version à l'écran ; le code CSS et JavaScript a été écrit avec Claude.


---

## D14 — 2026-12-02 — Un conducteur peut-il publier deux trajets en même temps ?

**Le problème :** rien n'empêchait un conducteur de publier Agadir → Casablanca à 8 h
et Essaouira → Marrakech à 10 h le même jour. Il ne peut pas conduire deux voitures à la fois,
et les passagers du deuxième trajet seraient abandonnés.

**Ma décision :** un trajet occupe le conducteur de son premier départ jusqu'à son arrivée
à la dernière étape. On refuse la publication si cette période chevauche un autre de ses trajets publiés.

**Ce qui reste autorisé :**
- un trajet qui part après l'arrivée du précédent (Agadir → Casablanca, puis Casablanca → Marrakech l'après-midi) ;
- un trajet à la place d'un trajet annulé : un trajet annulé ou effectué ne bloque plus rien.
