# PROJET FINAL - STAG

**Gary MONTRESOR-TIMPESTA**

# Lundi 14 décembre 2026

## 14h40 — Recherche et réflexion sur l'expérience utilisateur (UX)

### 1. Connaître les utilisateurs

J’ai commencé par identifier les différents utilisateurs auxquels Quizzeo s’adresse :

- Les écoles, qui souhaitent créer des questionnaires notés pour leurs étudiants.
- Les entreprises, qui souhaitent créer des questionnaires de satisfaction.
- Les utilisateurs qui souhaitent simplement répondre ou créer un questionnaire.

L’objectif est de permettre à chaque utilisateur de trouver rapidement ce qu’il recherche sans avoir à parcourir l’intégralité du site.

### 2. Conception de la page d’accueil

J’ai réfléchi à l’organisation de la page d’accueil afin de rendre la navigation simple et intuitive.

J’ai proposé de mettre en avant deux boutons principaux :

- Créer un quiz.
- Répondre à un quiz.

Les autres fonctionnalités, telles que les exemples de questionnaires, l’aide et le contact, doivent rester accessibles dans un menu sans détourner l’attention des actions principales.

### 3. Application de la loi de Fitts

J’ai étudié la loi de Fitts afin d’améliorer l’accessibilité des boutons principaux.

Cette loi explique qu’un élément est plus facile et rapide à atteindre lorsqu’il est suffisamment grand et proche de la zone d’interaction de l’utilisateur.

J’ai donc proposé de placer les deux boutons principaux au centre de la page d’accueil, avec une taille suffisamment importante, notamment pour les utilisateurs sur mobile.

### 4. Application de la loi de Hick

J’ai également étudié la loi de Hick, qui explique que le temps nécessaire pour prendre une décision augmente avec le nombre de choix proposés.

L’objectif est donc de limiter le nombre d’actions principales visibles simultanément afin de faciliter la navigation et la prise de décision.

### 5. Exemples de questionnaires

J’ai proposé de mettre à disposition des exemples de questionnaires afin que les utilisateurs puissent découvrir les possibilités offertes par Quizzeo avant de créer leur propre quiz.

Deux exemples pourraient être proposés :

- Un QCM noté destiné aux écoles.
- Un questionnaire de satisfaction destiné aux entreprises.

### 6. Aide et accompagnement des utilisateurs

J’ai réfléchi aux différentes questions que les utilisateurs pourraient se poser :

- Comment créer un questionnaire ?
- Comment partager un questionnaire ?
- Comment consulter les résultats ?
- Quels types de questions sont disponibles ?
- Comment rejoindre un questionnaire ?

J’ai proposé d’intégrer une FAQ afin de répondre rapidement à ces questions.

### 7. Redirection après connexion

J’ai proposé qu’un utilisateur qui reçoit un lien vers un questionnaire puisse être automatiquement redirigé vers celui-ci après sa connexion, sans avoir à rechercher de nouveau le lien.

---

## 14h56 — Réflexion sur le fonctionnement général du site

J’ai réfléchi au parcours utilisateur, depuis la connexion jusqu’à la création ou la participation à un questionnaire.

L’utilisateur devra tout d’abord se connecter ou créer un compte pour accéder aux fonctionnalités du site.

J’ai également proposé plusieurs rubriques :

- Voir les différents quiz.
- Consulter les templates disponibles.
- Accéder à une rubrique d’aide.
- Contacter l’équipe de Quizzeo.

### Étapes de création d’un questionnaire

J’ai établi une première liste des fonctionnalités nécessaires à la création d’un questionnaire :

- Choisir de partir d’un template ou de partir de zéro.
- Ajouter, modifier ou supprimer des questions.
- Définir les propositions de réponses.
- Déterminer les bonnes et les mauvaises réponses.
- Attribuer un nombre de points différent à chaque question.
- Autoriser ou non les points négatifs.
- Personnaliser éventuellement l’apparence du questionnaire.
- Définir une date et une heure d’ouverture et de fermeture du questionnaire.

# Mardi 15 décembre 2026

## 12h23 — Développement des premiers algorithmes

J’ai commencé à développer les premiers algorithmes nécessaires au fonctionnement de Quizzeo.

### Algorithme d’accessibilité

J’ai créé un fichier accessibilite.php permettant de déterminer si un utilisateur est autorisé à répondre à un questionnaire.

Cet algorithme a pour objectif de vérifier plusieurs conditions :

- La connexion de l’utilisateur.
- L’état du compte utilisateur.
- L’état du questionnaire.
- Les dates d’ouverture et de fermeture.
- La visibilité du questionnaire.
- Le nombre de tentatives autorisées.
- La présence éventuelle d’une invitation ou d’un lien d’accès valide.

L’objectif est d’empêcher un utilisateur de répondre à un questionnaire lorsqu’il ne remplit pas les conditions définies par son créateur.

### Algorithme de classement

J’ai également créé un fichier classement.php permettant de classer les utilisateurs ayant répondu à un questionnaire noté.

Cet algorithme permet de trier les participants selon leurs notes, de la meilleure à la moins bonne, et de leur attribuer un rang.

J’ai également pris en compte la gestion des égalités afin que deux participants ayant obtenu la même note puissent avoir le même rang.

### Réflexion sur les autres algorithmes

J’ai commencé à réfléchir aux autres traitements algorithmiques qui pourraient être utiles au projet, notamment la correction automatique, la notation, les statistiques, la génération de questionnaires et l’analyse des résultats.

# Mercredi 16 décembre 2026

## 1. Poursuite du développement des algorithmes

J’ai poursuivi le développement des algorithmes de Quizzeo afin de compléter les deux premiers algorithmes réalisés précédemment.

J’ai choisi de développer les algorithmes directement en PHP afin de faciliter leur intégration au site et leur communication avec la base de données.

### Algorithme de correction — correction.php

Permet de corriger les réponses des participants en comparant les réponses sélectionnées avec les bonnes réponses. Il prend également en compte le barème, les modes de correction et les éventuelles pénalités.

### Algorithme de notation — notation.php

Permet de calculer la note finale du participant à partir des points obtenus et du nombre maximal de points du questionnaire.

### Algorithme de difficulté — difficulte.php

Permet de déterminer la difficulté d’une question en fonction du taux de réussite des participants.

### Algorithme de discrimination — discrimination.php

Permet d’analyser si une question distingue efficacement les participants ayant obtenu de bons résultats de ceux ayant rencontré davantage de difficultés.

### Algorithme de génération — generation.php

Permet de sélectionner aléatoirement un nombre défini de questions.

### Algorithme de génération pondérée — generation_ponderee.php

Permet de sélectionner aléatoirement des questions en prenant en compte un poids attribué à chacune d’entre elles.

### Algorithme de mélange — melange.php

Permet de mélanger les questions et les propositions de réponses grâce à l’algorithme de Fisher-Yates.

### Algorithme de progression — progression.php

Permet d’analyser l’évolution des résultats d’un utilisateur au fil de ses différentes tentatives.

### Algorithme de recommandation — recommandation.php

Permet de recommander des questionnaires à un utilisateur en fonction des questionnaires qu’il a précédemment réalisés.

### Algorithme de répétition espacée — repetition_espacee.php

Permet de déterminer la prochaine date de révision en fonction des résultats obtenus précédemment.

### Algorithme de révision adaptative — revision_adaptative.php

Permet de donner la priorité aux questions sur lesquelles un utilisateur rencontre régulièrement des difficultés.

### Algorithme de statistiques — statistiques.php

Permet de calculer différentes statistiques à partir des notes des participants, notamment la moyenne, la médiane et la variance.

Au total, 14 algorithmes ont été développés pour répondre aux différents besoins du projet.

## 2. Communication avec la base de données

J’ai travaillé sur la liaison entre mes algorithmes PHP et la base de données MySQL.

J’ai utilisé PDO afin de permettre aux fonctions PHP de communiquer directement avec la base de données.

J’ai également utilisé des requêtes SQL préparées afin de sécuriser la transmission des paramètres et de limiter les risques d’injection SQL.

J’ai choisi de conserver, lorsque cela est nécessaire, deux fonctions dans un même fichier :

- Une fonction réalisant le traitement algorithmique.
- Une fonction récupérant les informations nécessaires dans la base de données.

Cette organisation permet de séparer les calculs des requêtes SQL tout en facilitant l’utilisation des algorithmes par les autres membres du groupe.

## 3. Utilisation des vues SQL

J’ai travaillé sur quatre vues SQL permettant de simplifier la récupération des informations dans la base de données.

- **v_dashboard_quiz :** récupération des informations nécessaires au tableau de bord des créateurs de questionnaires.
- **v_notes :** récupération des scores et des notes sur 20 des participants.
- **v_difficulte_questions :** récupération des informations concernant la difficulté des questions.
- **v_statistiques_choix :** récupération des statistiques concernant les réponses sélectionnées.

Ces vues permettent de centraliser certaines requêtes SQL, d’éviter la répétition du code et de faciliter la récupération des données par les algorithmes.

## 4. Documentation de mes algorithmes

J’ai créé un fichier nommé « AIDE-MEMOIRE Gary.md » dans le dossier algo.

Ce fichier contient la signification des variables communes ainsi que les variables propres à chacun des 14 algorithmes.

Par exemple :

- $pdo : connexion à la base de données.
- $uid : identifiant de l’utilisateur.
- $qid : identifiant du questionnaire.
- $pid : identifiant de la participation.

J’ai décidé de créer cette documentation afin de permettre aux autres membres du groupe de comprendre plus facilement mon code et d’intégrer mes algorithmes dans leurs différentes pages.

Cette documentation me permettra également de retrouver rapidement la signification de mes variables lors de futures modifications.

## 5. Mise en ligne sur GitHub

J’ai travaillé sur la publication de mes algorithmes dans le dépôt GitHub du groupe.

J’ai choisi de réaliser un commit individuel pour chaque algorithme afin de conserver un historique précis de mon travail et de faciliter le suivi des modifications.

J’ai rencontré plusieurs problèmes techniques :

- Un problème d’attribution des commits à mon compte GitHub.
- Un problème d’authentification lors de l’envoi des fichiers.
- Un problème de synchronisation entre mon dépôt local et le dépôt distant.

J’ai corrigé la configuration de mon identité Git, utilisé un token d’authentification GitHub et configuré le stockage des identifiants dans le trousseau de mon Mac.

J’ai également utilisé la commande git pull --rebase origin main afin de récupérer les modifications de mes collègues avant de publier mon travail, sans écraser leurs modifications.

## 6. Prochaines étapes

- Tester les algorithmes avec la base de données définitive.
- Vérifier les différents cas particuliers.
- Vérifier la cohérence des données transmises aux fonctions.
- Accompagner mes collègues dans l’intégration des algorithmes.
- Corriger et optimiser les algorithmes si nécessaire.
- Mettre à jour la documentation technique.