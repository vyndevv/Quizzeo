# TODO — Mise en conformité avec le cahier des charges

Cahier des charges : `docs/Projet Web - BTC 1 2.pdf`

Légende : `[x]` fait · `[ ]` à faire

---

## 1. Authentification, rôles et accès

- [x] Formulaire d'inscription avec choix du rôle (école, entreprise, utilisateur)
- [x] CAPTCHA simple (addition) à l'inscription, vérifié côté serveur
- [x] Connexion / déconnexion avec sessions PHP et mot de passe haché
- [x] Rôle `admin` interdit à l'inscription publique
- [x] Pages `compte.html`, `createquizz.html`, `rejoindre.html`, `resultat.html` réservées aux utilisateurs connectés
- [x] Protéger `index.html` : un visiteur non connecté doit être redirigé vers `connexion.html` (le cahier demande la connexion pour « la moindre page »)
- [x] Refuser la connexion d'un compte désactivé (`actif = 0`) et afficher un message de rejet clair
- [x] Vérifier le compte actif à chaque requête API (et non seulement à la connexion) ; détruire la session si le compte est désactivé
- [x] Créer le compte administrateur unique (`role = 'admin'`) : procédure documentée ou requête SQL d'initialisation
- [x] Rediriger après connexion selon le rôle : admin → page admin, école / entreprise → dashboard, utilisateur → dashboard
- [x] Ne plus renvoyer systématiquement vers `compte.html` après connexion

## 2. Rôle Administrateur

- [x] Créer la page d'administration (ex. `admin.html`) et son API (`api/admin.php`)
- [x] Page par défaut à la connexion de l'admin : visualisation des données
- [x] Afficher la liste des utilisateurs créés (nom, prénom, e-mail, rôle, actif, date de création)
- [x] Afficher la liste des quiz créés (titre, propriétaire, statut, actif)
- [x] (Optionnel) Afficher la liste des utilisateurs connectés (colonne `derniere_connexion`)
- [x] Action « Activer / Désactiver » un compte utilisateur
- [x] Action « Activer / Désactiver » un quiz
- [x] Limiter le compte admin à ces deux actions (pas de création ni de modification de quiz)
- [x] Un quiz désactivé reste visible par son propriétaire (école / entreprise) avec la mention « Désactivé »
- [x] Un quiz désactivé est indisponible pour les participants : bloquer `join_quiz.php`, `quiz_by_id.php` et `submit_quiz.php`
- [x] Ajouter l'état « actif / désactivé » dans `api/my_quizzes.php` et sur le dashboard du propriétaire

## 3. Rôle École (questionnaires notés)

- [x] Dashboard spécifique au rôle école, affiché par défaut après connexion
- [x] Afficher pour chaque quiz : statut (en cours d'écriture / lancé / terminé) et nombre de réponses
- [x] Bouton « Créer un quiz » qui mène au formulaire de création
- [x] Formulaire de création : lister les questions existantes et leurs réponses associées
- [x] Permettre de saisir le nombre de points par question
- [x] Permettre d'indiquer la bonne réponse pour la correction automatique
- [x] Pour un quiz « terminé » : afficher le nom des participants et la note obtenue par chaque élève
- [x] Créer l'API de résultats propriétaire (liste des participations avec nom, prénom, note /20, date)
- [x] Créer la page ou la fenêtre d'affichage des résultats d'un quiz terminé
- [x] Type de quiz « noté » par défaut pour le rôle école

## 4. Rôle Entreprise (questionnaires de satisfaction)

- [x] Dashboard spécifique au rôle entreprise, affiché par défaut après connexion
- [x] Afficher pour chaque quiz : statut (en cours d'écriture / lancé / terminé) et nombre de réponses
- [x] Bouton « Créer un quiz » qui mène au formulaire de création
- [x] Formulaire de création : lister les questions existantes et leurs réponses associées
- [x] Gérer les questions au format QCM
- [x] Gérer les questions au format réponse libre (`type = 'libre'`)
- [x] Pour un quiz « terminé » : afficher le nom des participants et le pourcentage par réponse pour les QCM
- [x] Afficher les réponses libres collectées pour un quiz terminé
- [x] Créer l'API de statistiques propriétaire (répartition en pourcentage des choix par question)
- [x] Créer la page ou la fenêtre d'affichage des résultats d'un quiz terminé
- [x] Prévoir le type de quiz « sondage » (non noté) pour les questionnaires de satisfaction

## 5. Rôle Utilisateur

- [x] Dashboard par défaut après connexion : liste des questionnaires auxquels l'utilisateur a déjà répondu (avec résultat / note si quiz noté)
- [x] Créer l'API des participations de l'utilisateur connecté (quiz, date, score, note)
- [x] Page de gestion de profil : modifier nom, prénom, e-mail et mot de passe
- [x] Accès aux quiz par lien direct (`/quiz/<id>`), code à 6 chiffres et QR code
- [x] Masquer ou adapter les actions « Mes quiz » / « Créer un quiz » pour le rôle utilisateur (il « répond simplement aux questionnaires »)

## 6. Création et participation aux quiz

- [x] Formulaire de création avec titre, description, questions et propositions
- [x] Choix de plusieurs tentatives et option « sans code »
- [x] Publication brouillon → lancé → terminé
- [x] Correction automatique des QCM, score et note sur 20
- [x] Partage par lien, QR code et code
- [x] Suppression d'un quiz terminé par son propriétaire
- [x] Permettre de choisir les points par question dans le formulaire de création
- [x] Permettre de choisir le type de question (QCM / réponse libre) dans le formulaire
- [x] Enregistrer et afficher les réponses libres
- [x] Ajouter un indicateur « Désactivé » sur les quiz du propriétaire
- [x] Vérifier la cohérence des règles de participation avec les rôles école / entreprise

## 7. Visuel et identité

- [x] Logo du client utilisé sur tout le site
- [x] Charte graphique cohérente avec le logo (couleurs, typographie)
- [x] Animations (fond animé, halo, composants React Bits)
- [x] Favicon, navbar avec liens, responsive
- [x] Rédiger dans la documentation les justifications des choix techniques et visuels

## 8. Suivi de projet et GitHub

- [x] Créer un fichier partagé de suivi de projet (`docs/SUIVI.md`)
- [x] Y ajouter les diagrammes UML :
  - [x] Cas d'utilisation par rôle (admin, école, entreprise, utilisateur)
  - [x] Diagramme de classes ou modèle de données (MLD / MCD)
  - [x] Diagramme de séquence : participation
- [x] Y ajouter la réflexion sur le projet (choix techniques, MySQL vs fichiers, React/Vite, sécurité)
- [x] Y ajouter les points de blocage rencontrés
- [x] Faire au moins un commit par jour avec le nom du développeur responsable
- [x] Vérifier que chaque modification est traçable (commits explicites, pas de gros commit fourre-tout)

## 9. Rendus

- [x] Document de réflexion et de suivi de projet
- [x] Documentation d'installation (`README.md`)
- [x] Documentation d'utilisation du site : guide par rôle
- [x] Vérifier le build (`npm run build`)
