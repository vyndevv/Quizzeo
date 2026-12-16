## Avancement PHP - Sajed

- Création et organisation des scripts backend dans le dossier `api/` (`login.php`, `register.php`, `logout.php`, `admin.php`, `profil.php`, `quiz.php`).
- Migration du stockage vers la base de données MySQL (`quizzeo_v3.sql`) via PDO avec des requêtes préparées contre les injections SQL.
- Gestion complète de l'authentification : vérification du CAPTCHA, hachage sécurisé des mots de passe (`password_hash`), gestion des sessions (`$_SESSION`) et blocage des comptes désactivés.
- Développement des actions d'administration (`admin.php`) pour activer/désactiver les utilisateurs et les quiz, ainsi que la mise à jour du profil (`profil.php`).
- Implémentation de la logique de création de quiz (`quiz.php`) avec génération cryptographique du code d'accès (`random_bytes`) et gestion des statuts (`brouillon`, `lance`, `termine`).
- Travail collaboratif sur GitHub : création de la branche `php`, résolution des conflits de fusion avec le front-end et intégration progressive sur `main`.
- Prochaine étape : finalisation de la soumission des réponses et du calcul automatique des scores.

