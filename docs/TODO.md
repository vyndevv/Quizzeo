# TODO — Mise en conformité avec le cahier des charges

Cahier des charges : `docs/Projet Web - BTC 1 2.pdf`

Légende : `[x]` déjà fait · `[ ]` à faire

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

- [ ] Dashboard spécifique au rôle école, affiché par défaut après connexion
- [ ] Afficher pour chaque quiz : statut (en cours d'écriture / lancé / terminé) et nombre de réponses
- [ ] Bouton « Créer un quiz » qui mène au formulaire de création
- [ ] Formulaire de création : lister les questions existantes et leurs réponses associées
- [ ] Permettre de saisir le nombre de points par question (actuellement `points` vaut toujours 1 dans `api/create_quiz.php`)
- [ ] Permettre d'indiquer la bonne réponse pour la correction automatique (déjà géré pour les QCM à choix unique)
- [ ] Pour un quiz « terminé » : afficher le nom des participants et la note obtenue par chaque élève
- [ ] Créer l'API de résultats propriétaire (liste des participations avec nom, prénom, note /20, date)
- [ ] Créer la page ou la fenêtre d'affichage des résultats d'un quiz terminé
- [ ] Type de quiz « noté » par défaut pour le rôle école

## 4. Rôle Entreprise (questionnaires de satisfaction)

- [ ] Dashboard spécifique au rôle entreprise, affiché par défaut après connexion
- [ ] Afficher pour chaque quiz : statut (en cours d'écriture / lancé / terminé) et nombre de réponses
- [ ] Bouton « Créer un quiz » qui mène au formulaire de création
- [ ] Formulaire de création : lister les questions existantes et leurs réponses associées
- [ ] Gérer les questions au format QCM
- [ ] Gérer les questions au format réponse libre (`type = 'libre'` existe en base mais n'est ni saisi ni corrigé)
- [ ] Pour un quiz « terminé » : afficher le nom des participants et le pourcentage par réponse pour les QCM
- [ ] Afficher les réponses libres collectées pour un quiz terminé
- [ ] Créer l'API de statistiques propriétaire (répartition en pourcentage des choix par question)
- [ ] Créer la page ou la fenêtre d'affichage des résultats d'un quiz terminé
- [ ] Prévoir le type de quiz « sondage » (non noté) pour les questionnaires de satisfaction

## 5. Rôle Utilisateur

- [ ] Dashboard par défaut après connexion : liste des questionnaires auxquels l'utilisateur a déjà répondu (avec résultat / note si quiz noté)
- [ ] Créer l'API des participations de l'utilisateur connecté (quiz, date, score, note)
- [ ] Page de gestion de profil : modifier nom, prénom, e-mail et mot de passe (déjà présent dans `compte.html`, à conserver / vérifier pour ce rôle)
- [x] Accès aux quiz par lien direct (`/quiz/<id>`), code à 6 chiffres et QR code
- [ ] Masquer ou adapter les actions « Mes quiz » / « Créer un quiz » pour le rôle utilisateur (il « répond simplement aux questionnaires »)

## 6. Création et participation aux quiz

- [x] Formulaire de création avec titre, description, questions et propositions
- [x] Choix de plusieurs tentatives et option « sans code »
- [x] Publication brouillon → lancé → terminé
- [x] Correction automatique des QCM, score et note sur 20
- [x] Partage par lien, QR code et code
- [x] Suppression d'un quiz terminé par son propriétaire
- [ ] Permettre de choisir les points par question dans le formulaire de création
- [ ] Permettre de choisir le type de question (QCM / réponse libre) dans le formulaire
- [ ] Corriger ou enregistrer les réponses libres (correction manuelle ou simple collecte pour un sondage)
- [ ] Ajouter un indicateur « Désactivé par l'administrateur » sur les quiz du propriétaire
- [ ] Vérifier la cohérence des règles de participation avec les rôles école / entreprise

## 7. Visuel et identité

- [x] Logo du client utilisé sur tout le site
- [x] Charte graphique cohérente avec le logo (couleurs, typographie)
- [x] Animations (fond animé, halo, composants React Bits)
- [x] Favicon, navbar avec liens, responsive
- [ ] Rédiger dans la documentation les justifications des choix techniques et visuels (le cahier demande d'expliquer tout écart à la demande)

## 8. Suivi de projet et GitHub

- [ ] Créer un fichier partagé de suivi de projet (ex. `docs/SUIVI.md` ou lien vers un document partagé)
- [ ] Y ajouter les diagrammes UML :
  - [ ] Cas d'utilisation par rôle (admin, école, entreprise, utilisateur)
  - [ ] Diagramme de classes ou modèle de données (MLD / MCD)
  - [ ] Diagramme de séquence : inscription et connexion
  - [ ] Diagramme de séquence : création et publication d'un quiz
  - [ ] Diagramme de séquence : participation et correction
  - [ ] Diagramme de séquence : modération administrateur
- [ ] Y ajouter la réflexion sur le projet (choix techniques, MySQL vs fichiers, React/Vite, sécurité)
- [ ] Y ajouter les points de blocage rencontrés
- [ ] Y ajouter les questions complémentaires pour le client
- [ ] Mettre à jour les journaux `docs/journal/*.md` (la section du 16/12 dans `THELYO.md` est vide)
- [ ] Faire au moins un commit par jour avec le nom du développeur responsable (`git config user.name` à vérifier sur chaque poste)
- [ ] Vérifier que chaque modification est traçable (commits explicites, pas de gros commit fourre-tout)

## 9. Rendus

- [ ] Document de réflexion et de suivi de projet (reprendre le fichier de suivi, les UML, les choix et les blocages)
- [ ] Documentation d'installation (le `README.md` existe, à relire et compléter avec la base de données réelle / hébergement)
- [ ] Documentation d'utilisation du site : guide par rôle (inscription, connexion, créer un quiz, partager, participer, consulter les résultats, administration)
- [ ] Archive annexe du code source (zip sans `node_modules`, `.git` ni `dist`)
- [ ] Support de soutenance orale : partie présentation fonctionnelle
- [ ] Préparer la partie échange question / réponse avec le client (scénario de démonstration, réponses aux questions probables)
- [ ] Relire le cahier des charges point par point pour vérifier qu'aucune exigence n'est oubliée

## 10. Tests et finitions

- [ ] Tester le parcours complet pour chaque rôle (école, entreprise, utilisateur, admin)
- [ ] Tester le rejet d'un compte désactivé à la connexion
- [ ] Tester un quiz désactivé : visible par le propriétaire, bloqué pour les participants
- [ ] Tester la création avec points personnalisés et questions à réponse libre
- [ ] Tester l'affichage des résultats d'un quiz terminé (élèves + notes, participants + pourcentages)
- [ ] Corriger le lien « Mot de passe oublié ? » de `connexion.html` (il pointe actuellement vers `#`)
- [ ] Nettoyer les données de test de la base avant le rendu
- [ ] Supprimer le dossier `dist/` ou le rebuild avant livraison, et vérifier le build (`npm run build`)
