<h1 align="center">Quizzeo</h1>

<p align="center">
  La plateforme de quiz en ligne pour les écoles et les entreprises : créez vos questions,
  partagez un lien ou un code, suivez les résultats.
</p>

<p align="center">
  <img src="https://i.imgur.com/7rxZ1m8.png" alt="Quizzeo — trophée, carnet et fiche de quiz" width="100%">
</p>

<p align="center">
  Projet réalisé par <strong>Thelyo, Gary, Sajed &amp; Alessio</strong>
</p>

---

## Sommaire

- [Présentation](#présentation)
- [Fonctionnalités](#fonctionnalités)
- [Technologies](#technologies)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Lancer le projet](#lancer-le-projet)
- [Build de production](#build-de-production)
- [Structure du projet](#structure-du-projet)
- [Pages](#pages)
- [Styles](#styles)
- [JavaScript](#javascript)
- [React (JSX)](#react-jsx)
- [Guide d'utilisation](#guide-dutilisation)
- [API](#api)
- [Base de données](#base-de-données)
- [Équipe](#équipe)

---

## Présentation

Quizzeo permet de créer un quiz, d'y répondre et de consulter ses résultats.
Un quiz peut être partagé par **code à 6 chiffres**, par **lien** (`/quiz/<id>`) ou par **QR code**.
Les quiz peuvent accepter **plusieurs tentatives** ou être rejoints **sans code**.

## Fonctionnalités

- Création de compte et connexion (sessions PHP, mot de passe haché, CAPTCHA simple).
- Rôles : utilisateur, école, entreprise, administrateur.
- Création de quiz avec questions, choix, barème et pénalité par question.
- Publication d'un quiz : brouillon → lancé → terminé (dates d'ouverture et de fermeture).
- Participation par code, lien ou QR code, avec vérification du statut et du compte actif.
- Option « plusieurs tentatives » et option « sans code » (accès direct par le lien).
- Correction côté serveur (mode strict ou partiel, points négatifs) et affichage des réponses corrigées, des points obtenus et de la note sur 20.
- Pour le créateur : classement (meilleure tentative, égalités gérées) et statistiques (moyenne, médiane, meilleure et moins bonne note, tentatives corrigées).
- Partage d'un quiz depuis la page compte.
- Suppression d'un quiz terminé par son propriétaire.
- Interface responsive (HTML/CSS, composants React).

## Technologies

| Outil | Rôle |
| --- | --- |
| **HTML / CSS / JavaScript** | Pages du site |
| **React + Vite** | Composants interactifs et build |
| **PHP 8** | API et sessions |
| **MySQL 8** | Base de données |
| **React Bits (CodeSlots, StarBorder, Background)** | Composants d'interface |

## Prérequis

- [Node.js](https://nodejs.org/) **18 ou supérieur** et npm
- **PHP 8** avec l'extension `pdo_mysql`
- Une base **MySQL 8** (locale ou distante)

## Installation

### 1. Installer les dépendances

```bash
npm install
```

### 2. Préparer la base de données

Importez le schéma sur une base MySQL neuve :

```bash
mysql -u <utilisateur> -p < database/quizzeo_v3.sql
```

> Le script se trouve dans `database/quizzeo_v3.sql`.

### 3. Configurer la connexion

Renseignez l'hôte, le nom de la base, l'utilisateur et le mot de passe dans `api/config.php`
(constantes `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).

Pour vérifier la connexion, ouvrez `api/config.php` dans le navigateur ou via PHP :
la page répond `ok` si la base est joignable.

### 4. Créer le compte administrateur

Le rôle `admin` ne peut pas être créé depuis l'inscription publique. Un seul compte
administrateur est autorisé. Créez-le en ligne de commande depuis la racine du projet :

```bash
php scripts/create_admin.php admin@quizzeo.fr 'MotDePasseAdmin123' "Admin" "Quizzeo"
```

Arguments : `email`, `mot_de_passe` (8 caractères minimum), puis en option `nom` et `prenom`.
Le script refuse de s'exécuter s'il existe déjà un administrateur ou si l'e-mail est pris.

## Lancer le projet

Deux serveurs sont nécessaires en développement.

### 1. Le serveur PHP (API)

```bash
php -S 127.0.0.1:8000 -t .
```

### 2. Le serveur Vite (site)

Dans un second terminal :

```bash
npm run dev
```

Vite affiche l'adresse locale (par défaut `http://localhost:5173`).
Les appels `/api` sont transmis automatiquement au serveur PHP sur le port `8000`.

## Build de production

```bash
npm run build
```

Le build est généré dans le dossier `dist/`.

Pour vérifier la version de production en local :

```bash
npm run preview
```

Cette commande sert le contenu de `dist/` (par défaut sur `http://localhost:4173`).

## Structure du projet

```text
Quizzeo/
├── .gitignore
├── README.md
├── package.json
├── package-lock.json
├── vite.config.js
├── admin.html
├── compte.html
├── connexion.html
├── createquizz.html
├── dashboard.html
├── index.html
├── inscription.html
├── rejoindre.html
├── resultat.html
├── config/
│   └── connexion.php
├── algo/
│   ├── AIDE-MEMOIRE Gary.md
│   ├── accessibilite.php
│   ├── classement.php
│   ├── correction.php
│   ├── difficulte.php
│   ├── discrimination.php
│   ├── generation.php
│   ├── generation_ponderee.php
│   ├── melange.php
│   ├── notation.php
│   ├── progression.php
│   ├── recommandation.php
│   ├── repetition_espacee.php
│   ├── revision_adaptative.php
│   └── statistiques.php
├── api/
│   ├── admin.php
│   ├── captcha.php
│   ├── config.php
│   ├── create_quiz.php
│   ├── delete_quiz.php
│   ├── join_quiz.php
│   ├── login.php
│   ├── logout.php
│   ├── me.php
│   ├── my_participations.php
│   ├── my_quizzes.php
│   ├── participation_result.php
│   ├── profile.php
│   ├── quiz_by_id.php
│   ├── quiz_code.php
│   ├── quiz_edit.php
│   ├── quiz_results.php
│   ├── quiz_validation.php
│   ├── register.php
│   ├── submit_quiz.php
│   ├── update_quiz.php
│   └── update_quiz_status.php
├── database/
│   ├── Quizzeo_Looping.loo
│   └── quizzeo_v3.sql
├── docs/
│   ├── AIDE-MEMOIRE.md
│   ├── EQUIPES.md
│   ├── Projet Web - BTC 1 2.pdf
│   ├── REPARTITIONS.md
│   ├── SUIVI.md
│   ├── TODO.md
│   └── journal/
│       ├── ALESSIO.md
│       ├── GARY.md
│       ├── Sajed.md
│       └── THELYO.md
├── public/
│   ├── .htaccess
│   ├── favicon.png
│   └── assets/
│       ├── img/
│       │   ├── auth-account.png
│       │   ├── auth-illustration.webp
│       │   ├── auth-inscription.png
│       │   ├── board-scene.webp
│       │   ├── hero-img-transparent.png
│       │   └── trophy-podium.png
│       └── logo/
│           └── logo.png
├── scripts/
│   └── create_admin.php
└── src/
    ├── App.jsx
    ├── join-code.jsx
    ├── main.jsx
    ├── nav.js
    ├── components/
    │   ├── Background/
    │   │   ├── Background.css
    │   │   └── Background.jsx
    │   ├── CodeSlots/
    │   │   ├── CodeSlots.css
    │   │   └── CodeSlots.jsx
    │   └── StarBorder/
    │       ├── StarBorder.css
    │       └── StarBorder.jsx
    ├── js/
    │   ├── admin.js
    │   ├── compte.js
    │   ├── connexion.js
    │   ├── createquizz.js
    │   ├── dashboard.js
    │   ├── index.js
    │   ├── inscription.js
    │   ├── rejoindre.js
    │   └── resultat.js
    └── style/
        ├── createquizz.css
        ├── rejoindre.css
        ├── resultat.css
        └── style.css
```

## Pages

| Page | Rôles | Description |
| --- | --- | --- |
| `index.html` | Tous | Accueil et présentation du projet |
| `connexion.html` | Visiteur | Connexion à un compte |
| `inscription.html` | Visiteur | Création de compte (avec CAPTCHA) |
| `dashboard.html` | École, entreprise, utilisateur | Tableau de bord selon le rôle |
| `compte.html` | Tous | Espace personnel : profil, mes quiz, partage |
| `createquizz.html` | École, entreprise | Création et modification d'un quiz |
| `rejoindre.html` | Tous | Participation par code, lien ou QR code |
| `resultat.html` | Tous | Affichage du résultat d'une tentative |
| `admin.html` | Administrateur | Liste des comptes et des quiz, activation / désactivation |

Le lien `/quiz/<id>` est réécrit vers `rejoindre.html?id=<id>`
(en développement par Vite, en production par `public/.htaccess` pour Apache).
La navigation est adaptée au rôle de l'utilisateur connecté (`src/nav.js`).
Un visiteur non connecté est redirigé vers `connexion.html`.

## Styles

| Fichier | Pages / composant | Rôle |
| --- | --- | --- |
| `src/style/style.css` | Toutes les pages | Styles globaux : variables, navbar, boutons, formulaires, dashboard, administration |
| `src/style/createquizz.css` | `createquizz.html` | Styles de la page de création et de modification d'un quiz |
| `src/style/rejoindre.css` | `rejoindre.html`, `resultat.html` | Styles de la page pour rejoindre un quiz (code, lien, QR code) |
| `src/style/resultat.css` | `resultat.html` | Styles de la page de résultat d'une tentative |
| `src/components/Background/Background.css` | Composant `Background` (toutes les pages) | Fond animé du site |
| `src/components/CodeSlots/CodeSlots.css` | Composant `CodeSlots` (`rejoindre.html`) | Champs de saisie du code à 6 chiffres |
| `src/components/StarBorder/StarBorder.css` | Composant `StarBorder` (navbar) | Bouton lumineux de la navbar |

## JavaScript

| Fichier | Page | Rôle |
| --- | --- | --- |
| `src/nav.js` | Toutes les pages | Construit les liens de navigation selon le rôle connecté |
| `src/js/index.js` | `index.html` | Redirige le visiteur vers `connexion.html` ou l'admin vers `admin.html` |
| `src/js/connexion.js` | `connexion.html` | Affiche / masque le mot de passe, redirige l'admin vers `admin.html` |
| `src/js/inscription.js` | `inscription.html` | Charge le CAPTCHA, affiche / masque les mots de passe, envoie le formulaire d'inscription |
| `src/js/dashboard.js` | `dashboard.html` | Tableau de bord : quiz du propriétaire (statut, suppression) ou participations de l'utilisateur, déconnexion |
| `src/js/compte.js` | `compte.html` | Profil, modification des informations et du mot de passe, liste des quiz, partage (code, lien, QR code), suppression |
| `src/js/createquizz.js` | `createquizz.html` | Formulaire de création et de modification d'un quiz selon le rôle (école ou entreprise) |
| `src/js/rejoindre.js` | `rejoindre.html` | Rejoint un quiz par code ou par lien, affiche les questions, envoie les réponses, colore la correction |
| `src/js/resultat.js` | `resultat.html` | Affiche le score, la note et un message selon le résultat, propose de rejouer |
| `src/js/admin.js` | `admin.html` | Liste des comptes et des quiz, activation / désactivation |
| `src/js/toast.js` | Toutes les pages | Affiche les messages (succès, erreur) sous forme de toast temporaire en haut à droite |

## React (JSX)

| Fichier | Page | Rôle |
| --- | --- | --- |
| `src/main.jsx` | Toutes les pages | Point d'entrée React : monte le fond (`Background`) et la navbar (`App`), charge `style.css` |
| `src/App.jsx` | Toutes les pages (navbar) | Bouton de compte de la navbar (`StarBorder`), mène à `compte.html` ou `connexion.html` selon la session |
| `src/join-code.jsx` | `rejoindre.html` | Monte le champ de code à 6 chiffres (`CodeSlots`) et expose `window.quizCode` au script de la page |
| `src/components/Background/Background.jsx` | Toutes les pages | Fond décoratif animé avec parallaxe au pointeur |
| `src/components/CodeSlots/CodeSlots.jsx` | `rejoindre.html` | Champ de saisie du code en 6 cases, avec animations et états (erreur, succès) |
| `src/components/StarBorder/StarBorder.jsx` | Navbar | Bouton à bordure lumineuse animée |

## Guide d'utilisation

### Visiteur

1. Ouvre `inscription.html` et choisit un rôle : école, entreprise ou utilisateur.
2. Recopie le résultat du CAPTCHA, puis valide le formulaire.
3. Se connecte sur `connexion.html`. Le site l'envoie vers son espace selon son rôle.

### École (questionnaires notés)

1. Le **Dashboard** liste ses quiz avec leur statut et le nombre de réponses.
2. **Créer un quiz** : ajoute un titre, des questions QCM (choix unique ou multiple), le nombre de points, la pénalité et les bonnes réponses. Choisit le mode de correction (strict ou partiel) et les points négatifs.
3. Le quiz passe de **brouillon** à **lancé**, puis **terminé** (automatiquement aux dates d'ouverture et de fermeture si elles sont définies).
4. Partage le quiz par code, lien ou QR code.
5. Une fois le quiz **terminé**, le Dashboard affiche le classement (meilleure tentative par participant), les statistiques (moyenne, médiane, meilleure et moins bonne note, tentatives corrigées) et le détail des participations.
6. Un quiz terminé peut être supprimé.

### Entreprise (questionnaires de satisfaction)

1. Le **Dashboard** liste ses quiz avec leur statut et le nombre de réponses.
2. **Créer un quiz** : ajoute des questions QCM ou à réponse libre, sans bonne réponse.
3. Le quiz passe de **brouillon** à **lancé**, puis **terminé**.
4. Partage le quiz par code, lien ou QR code.
5. Une fois le quiz **terminé**, le Dashboard affiche le nom des participants, le pourcentage par réponse (QCM) et les réponses libres.

### Utilisateur

1. Le **Dashboard** liste les quiz auxquels il a déjà répondu.
2. Ouvre le lien d'un quiz, ou saisit son code sur `rejoindre.html`.
3. Répond aux questions, puis voit son résultat.
4. Modifie ses informations dans `compte.html` (nom, prénom, e-mail, mot de passe).

### Administrateur

1. Se connecte : le site ouvre `admin.html`.
2. Consulte la liste des comptes et des quiz.
3. Active ou désactive un compte, active ou désactive un quiz.

Un compte désactivé ne peut pas se connecter. Un quiz désactivé reste visible par son
propriétaire, mais les participants ne peuvent plus le rejoindre.

## API

Les fichiers PHP de `api/` renvoient du JSON.

| Fichier | Rôle |
| --- | --- |
| `register.php` | Inscription |
| `login.php` / `logout.php` / `me.php` | Session et utilisateur courant |
| `profile.php` | Informations du profil |
| `captcha.php` | Génération du CAPTCHA |
| `admin.php` | Administration : comptes, quiz, activation / désactivation |
| `create_quiz.php` | Création d'un quiz |
| `my_quizzes.php` | Liste des quiz du propriétaire |
| `update_quiz_status.php` | Changement de statut (brouillon, lancé, terminé) |
| `quiz_edit.php` | Chargement d'un quiz pour modification |
| `update_quiz.php` | Enregistrement des modifications d'un quiz |
| `quiz_validation.php` | Validation des questions et réponses (fichier inclus) |
| `quiz_results.php` | Résultats d'un quiz terminé (notes ou pourcentages) |
| `my_participations.php` | Quiz déjà passés par l'utilisateur |
| `participation_result.php` | Correction détaillée et note d'une participation |
| `delete_quiz.php` | Suppression d'un quiz terminé |
| `quiz_code.php` | Code à 6 chiffres d'un quiz |
| `quiz_by_id.php` | Chargement d'un quiz par son identifiant |
| `join_quiz.php` | Rejoindre un quiz (code, lien, tentatives) |
| `submit_quiz.php` | Envoi des réponses, correction (algorithme) et note sur 20 |

Les routes de participation exigent une session active.
Un visiteur non connecté est redirigé vers `connexion.html`.

## Base de données

Le schéma `database/quizzeo_v3.sql` contient les tables :

- `utilisateurs` — comptes et rôles
- `quiz` — quiz, statut, visibilité, code d'accès, options
- `questions` et `choix_reponses` — contenu des quiz
- `participations`, `reponses_utilisateurs`, `reponses_selectionnees` — tentatives et réponses
- `acces_quiz` — invitations

Il contient aussi des vues pour les statistiques (`v_dashboard_quiz`, `v_notes`,
`v_statistiques_choix`, `v_difficulte_questions`).

## Équipe

- **Thelyo**
- **Gary**
- **Sajed**
- **Alessio**

Voir `docs/REPARTITIONS.md` et le dossier `docs/journal/` pour le détail du travail.

La réflexion sur le projet, les choix techniques et les points de blocage sont dans
[`docs/SUIVI.md`](docs/SUIVI.md).
