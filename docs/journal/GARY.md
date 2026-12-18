# PROJET FINAL – STAG | Quizzeo

**Gary MONTRESOR-TIMPESTA**

# Lundi 14 décembre 2026

## 14h40 — Analyse du cahier des charges et UX

J'ai analysé le cahier des charges afin de m'assurer que les exigences du client soient prises en compte :

- Authentification obligatoire, inscription et CAPTCHA.
- Gestion des rôles et compte administrateur unique.
- Activation et désactivation des comptes et des quiz.
- Tableaux de bord, statuts des quiz et nombre de réponses.
- Création de QCM et de questions libres.
- Barèmes, correction automatique et consultation des résultats.
- Pourcentages des réponses aux sondages.
- Gestion du profil et partage des questionnaires par lien.
- Respect du logo et de la charte graphique.

J'ai également effectué des recherches sur l'expérience utilisateur :

- **Loi de Fitts :** faciliter l'accès aux boutons principaux grâce à leur taille et leur position.
- **Loi de Hick :** limiter le nombre de choix pour faciliter la prise de décision.

J'ai proposé deux boutons principaux sur la page d'accueil (« Créer un quiz » et « Répondre à un quiz »), des templates, une FAQ et une redirection vers le questionnaire après authentification.

## 14h56 — Fonctionnement général du site

J'ai réfléchi au parcours utilisateur et aux fonctionnalités complémentaires : points négatifs, modes de correction, limites de tentatives, visibilité, personnalisation et dates d'ouverture et de fermeture des questionnaires.

# Mardi 15 décembre 2026

## Conception et développement de la base de données

J'ai personnellement conçu et développé la base de données MySQL de Quizzeo.

Contrairement au stockage par fichiers prévu initialement, MySQL permet de centraliser les données, de garantir leur cohérence et de faciliter les relations, les requêtes et les traitements algorithmiques.

J'ai créé huit tables :

- `utilisateurs` : comptes, rôles et état des utilisateurs.
- `quiz` : questionnaires et paramètres.
- `questions` : questions et barèmes.
- `choix_reponses` : propositions et bonnes réponses.
- `participations` : tentatives des participants.
- `reponses_utilisateurs` : réponses et points obtenus.
- `reponses_selectionnees` : choix des participants.
- `acces_quiz` : autorisations d'accès.

J'ai défini les clés primaires, les clés étrangères et les contraintes d'intégrité.

Nous avons également choisi d'accorder les mêmes fonctionnalités de création et de participation aux écoles, entreprises et simples utilisateurs, tout en conservant un rôle administrateur distinct.

## 12h23 — Développement de mes premiers algorithmes

- **`accessibilite.php` :** vérification des conditions permettant à un utilisateur de participer à un questionnaire.
- **`classement.php` :** classement des participants selon leurs notes, avec gestion des égalités et des différentes tentatives.

# Mercredi 16 décembre 2026

## Développement de mes trois autres algorithmes

- **`correction.php` :** correction automatique des QCM, modes strict et partiel, pénalités et points négatifs.
- **`notation.php` :** conversion des points obtenus en une note sur 20.
- **`statistiques.php` :** calcul de la moyenne, de la médiane, de l'écart-type, du minimum et du maximum.

J'ai choisi PHP natif afin de faciliter leur intégration au backend et leur communication avec MySQL.

## Travail collaboratif avec Thelyo

J'ai également participé au développement ou à la relecture de neuf algorithmes complémentaires :

- Difficulté et discrimination.
- Génération et génération pondérée.
- Mélange de Fisher-Yates.
- Progression et recommandation.
- Répétition espacée et révision adaptative.

## Communication avec la base de données

J'ai utilisé PDO et les requêtes préparées afin de sécuriser les échanges avec MySQL.

J'ai organisé mes algorithmes autour de deux fonctions : une fonction SQL et une fonction de calcul indépendante.

## Développement de quatre vues SQL

- `v_dashboard_quiz` : informations des tableaux de bord.
- `v_notes` : scores et notes sur 20.
- `v_difficulte_questions` : taux de réussite des questions.
- `v_statistiques_choix` : statistiques des réponses sélectionnées.

Ces vues permettent de centraliser les requêtes et de faciliter l'exploitation des résultats.

## Documentation et GitHub

J'ai créé le fichier `AIDE-MEMOIRE Gary.md` pour documenter mes algorithmes.

Conformément au cahier des charges, j'ai publié mes contributions avec des commits individuels et traçables.

J'ai résolu plusieurs problèmes liés à l'identité Git, à l'authentification et à la synchronisation du dépôt grâce à la configuration Git, au token d'authentification et à la commande `git pull --rebase origin main`.

# Jeudi 17 décembre 2026

## Recentrage du développement algorithmique

Nous avons réduit le nombre d'algorithmes de 14 à 5 afin de simplifier le projet et de privilégier les fonctionnalités essentielles.

Les cinq algorithmes conservés correspondent à mes développements personnels.

### Accessibilité

- Vérification des dates d'ouverture et de fermeture.
- Vérification du nombre maximum de tentatives.
- Synchronisation des statuts des questionnaires.
- Complexité du calcul PHP : O(1).

### Classement

- Conservation de la meilleure tentative par participant.
- Tri par sélection dans l'ordre décroissant.
- Gestion des égalités : 1, 2, 2, 4.
- Complexité du tri : O(n²).

### Correction

- Vérification de la validité des réponses.
- Correction stricte : principe du tout ou rien.
- Correction partielle : attribution proportionnelle des points.

**S = P × (b / B) − m × p**

La pénalité détermine combien de points sont retirés, tandis que les points négatifs déterminent si le score peut descendre sous zéro.

J'ai également utilisé les transactions SQL (`beginTransaction`, `commit`, `rollBack`) et les exceptions pour garantir la cohérence des données.

## Intégration au site

J'ai participé à l'intégration de mes algorithmes aux API PHP à l'aide de Freebuff.

J'ai étudié les interactions entre le frontend, le backend, mes algorithmes et ma base de données.

# Vendredi 18 décembre 2026

## Relecture et approfondissement technique

J'ai terminé la relecture de mes cinq algorithmes.

### Notation

**N = max(0, somme des scores) / total des points × 20**

J'ai approfondi les jointures `LEFT JOIN`, la prévention des divisions par zéro et la programmation défensive.

Complexité du calcul : O(n).

### Statistiques

J'ai revu les calculs de moyenne, de médiane, de variance et d'écart-type.

Contrairement au classement, les statistiques prennent en compte toutes les tentatives notées.

## Relecture du backend

Je me suis assuré de la prise en compte des exigences d'authentification, de CAPTCHA et de gestion des rôles en étudiant notamment :

- `captcha.php` : génération aléatoire d'une addition et stockage du résultat en session.
- `config.php` : connexion centralisée à MySQL via PDO.
- `requireActiveUser()` : vérification de la session et de l'état du compte.
- `requireRole()` : contrôle des autorisations selon le rôle.

J'ai également approfondi les sessions, les cookies, les exceptions et les codes HTTP.

J'ai identifié des pistes d'amélioration concernant la robustesse du CAPTCHA et le stockage sécurisé des identifiants MySQL.

## Documentation et préparation de la soutenance

J'ai actualisé mon aide-mémoire technique, commenté mes algorithmes et préparé la présentation de mes contributions.

J'ai notamment approfondi les notions de complexité algorithmique, de transactions SQL, de sécurité et de communication entre PHP et MySQL.

# Bilan personnel

Mes principales contributions au projet Quizzeo sont :

- La conception et le développement de la base de données MySQL : **8 tables et 4 vues SQL**.
- Le développement personnel de **5 algorithmes**.
- Le développement collaboratif ou la relecture de 9 algorithmes complémentaires avec Thelyo.
- Les recherches sur l'expérience utilisateur.
- La vérification de la prise en compte du cahier des charges.
- L'intégration et la documentation technique.

Ce projet m'a permis d'appliquer mes connaissances en mathématiques et en algorithmique au développement web, tout en approfondissant mes compétences en PHP, SQL, PDO et GitHub.

Les vérifications restantes concernent les tests fonctionnels, les cas particuliers et l'intégration complète de la correction manuelle des réponses libres.