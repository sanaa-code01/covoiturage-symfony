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
