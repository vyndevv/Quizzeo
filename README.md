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
- Création de quiz avec questions, choix et barème.
- Publication d'un quiz : brouillon → lancé → terminé.
- Participation par code, lien ou QR code, avec vérification du statut et du compte actif.
- Option « plusieurs tentatives » et option « sans code » (accès direct par le lien).
- Correction côté serveur et affichage du résultat (score et note sur 20).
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

| Page | Description |
| --- | --- |
| `index.html` | Accueil et présentation du projet |
| `connexion.html` | Connexion à un compte |
| `inscription.html` | Création de compte |
| `compte.html` | Espace personnel : mes quiz, partage, suppression |
| `createquizz.html` | Création d'un quiz |
| `rejoindre.html` | Participation par code, lien ou QR code |
| `resultat.html` | Affichage du résultat d'une tentative |

Le lien `/quiz/<id>` est réécrit vers `rejoindre.html?id=<id>`
(en développement par Vite, en production par `public/.htaccess` pour Apache).

## API

Les fichiers PHP de `api/` renvoient du JSON.

| Fichier | Rôle |
| --- | --- |
| `register.php` | Inscription |
| `login.php` / `logout.php` / `me.php` | Session et utilisateur courant |
| `profile.php` | Informations du profil |
| `captcha.php` | Génération du CAPTCHA |
| `create_quiz.php` | Création d'un quiz |
| `my_quizzes.php` | Liste des quiz du propriétaire |
| `update_quiz_status.php` | Changement de statut (brouillon, lancé, terminé) |
| `delete_quiz.php` | Suppression d'un quiz terminé |
| `quiz_code.php` | Code à 6 chiffres d'un quiz |
| `quiz_by_id.php` | Chargement d'un quiz par son identifiant |
| `join_quiz.php` | Rejoindre un quiz (code, lien, tentatives) |
| `submit_quiz.php` | Envoi des réponses et calcul du score |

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
