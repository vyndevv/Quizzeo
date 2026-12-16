-- Quizzeo V3 - MySQL 8.0.16+
-- Installation sur une base neuve. Aucun INSERT, aucun profil fictif.
-- Les droits applicatifs sont identiques pour ecole, entreprise et utilisateur.
CREATE DATABASE IF NOT EXISTS quizzeo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quizzeo;

CREATE TABLE utilisateurs (
 id_utilisateur INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nom VARCHAR(100) NOT NULL,
 prenom VARCHAR(100) NOT NULL,
 email VARCHAR(255) NOT NULL UNIQUE,
 mot_de_passe_hash VARCHAR(255) NOT NULL,
 role ENUM('ecole','entreprise','utilisateur','admin') NOT NULL DEFAULT 'utilisateur',
 actif BOOLEAN NOT NULL DEFAULT TRUE,
 date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 derniere_connexion DATETIME NULL,
 admin_unique TINYINT GENERATED ALWAYS AS (CASE WHEN role='admin' THEN 1 ELSE NULL END) STORED UNIQUE
) ENGINE=InnoDB;

CREATE TABLE quiz (
 id_quiz INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_createur INT UNSIGNED NOT NULL,
 id_quiz_source INT UNSIGNED NULL,
 titre VARCHAR(255) NOT NULL,
 description TEXT,
 type ENUM('note','sondage') NOT NULL DEFAULT 'note',
 statut ENUM('brouillon','lance','termine') NOT NULL DEFAULT 'brouillon',
 visibilite ENUM('public','non_repertorie','prive') NOT NULL DEFAULT 'non_repertorie',
 code_acces CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 actif BOOLEAN NOT NULL DEFAULT TRUE,
 est_template BOOLEAN NOT NULL DEFAULT FALSE,
 sans_code BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Rejoignable par lien/QR sans saisir le code',
 theme VARCHAR(100) NULL,
 points_negatifs BOOLEAN NOT NULL DEFAULT FALSE,
 mode_correction ENUM('strict','partiel') NOT NULL DEFAULT 'strict',
 melanger_questions BOOLEAN NOT NULL DEFAULT FALSE,
 melanger_choix BOOLEAN NOT NULL DEFAULT FALSE,
 tentatives_max INT UNSIGNED NULL DEFAULT 1 COMMENT 'NULL = illimite',
 date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 date_ouverture DATETIME NULL,
 date_fermeture DATETIME NULL,
 FOREIGN KEY (id_createur) REFERENCES utilisateurs(id_utilisateur),
 FOREIGN KEY (id_quiz_source) REFERENCES quiz(id_quiz) ON DELETE SET NULL,
 CHECK (tentatives_max IS NULL OR tentatives_max > 0),
 CHECK (date_ouverture IS NULL OR date_fermeture IS NULL OR date_fermeture > date_ouverture),
 INDEX idx_catalogue (visibilite, statut, actif, est_template)
) ENGINE=InnoDB;

CREATE TABLE questions (
 id_question INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_quiz INT UNSIGNED NOT NULL,
 enonce TEXT NOT NULL,
 type ENUM('choix_unique','choix_multiple','libre') NOT NULL,
 points DECIMAL(8,2) NOT NULL DEFAULT 1,
 penalite DECIMAL(8,2) NOT NULL DEFAULT 0,
 obligatoire BOOLEAN NOT NULL DEFAULT TRUE,
 ordre INT UNSIGNED NOT NULL,
 explication TEXT NULL,
 FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz),
 UNIQUE (id_quiz, ordre),
 UNIQUE (id_question, id_quiz),
 CHECK (points >= 0 AND penalite >= 0)
) ENGINE=InnoDB;

CREATE TABLE choix_reponses (
 id_choix INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_question INT UNSIGNED NOT NULL,
 texte TEXT NOT NULL,
 est_correct BOOLEAN NOT NULL DEFAULT FALSE,
 ordre INT UNSIGNED NOT NULL,
 FOREIGN KEY (id_question) REFERENCES questions(id_question),
 UNIQUE (id_question, ordre),
 UNIQUE (id_choix, id_question)
) ENGINE=InnoDB;

CREATE TABLE participations (
 id_participation INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_utilisateur INT UNSIGNED NOT NULL,
 id_quiz INT UNSIGNED NOT NULL,
 numero_tentative INT UNSIGNED NOT NULL DEFAULT 1,
 date_debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 date_fin DATETIME NULL,
 statut ENUM('en_cours','soumis','corrige') NOT NULL DEFAULT 'en_cours',
 ordre_questions JSON NULL COMMENT 'Ordre des identifiants pour cette tentative',
 FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id_utilisateur),
 FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz),
 UNIQUE (id_utilisateur,id_quiz,numero_tentative),
 UNIQUE (id_participation,id_quiz),
 CHECK (numero_tentative > 0),
 CHECK (date_fin IS NULL OR date_fin >= date_debut),
 CHECK ((statut='en_cours' AND date_fin IS NULL) OR (statut<>'en_cours' AND date_fin IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE reponses_utilisateurs (
 id_reponse INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_participation INT UNSIGNED NOT NULL,
 id_question INT UNSIGNED NOT NULL,
 id_quiz INT UNSIGNED NOT NULL COMMENT 'Garantit la coherence question / participation',
 reponse_libre TEXT NULL,
 points_obtenus DECIMAL(8,2) NULL COMMENT 'NULL = non note ou correction en attente',
 ordre_choix JSON NULL COMMENT 'Ordre des choix presente au participant',
 FOREIGN KEY (id_participation,id_quiz) REFERENCES participations(id_participation,id_quiz),
 FOREIGN KEY (id_question,id_quiz) REFERENCES questions(id_question,id_quiz),
 UNIQUE (id_participation,id_question),
 UNIQUE (id_reponse,id_question)
) ENGINE=InnoDB;

CREATE TABLE reponses_selectionnees (
 id_reponse INT UNSIGNED NOT NULL,
 id_choix INT UNSIGNED NOT NULL,
 id_question INT UNSIGNED NOT NULL COMMENT 'Garantit que le choix correspond a la question',
 PRIMARY KEY (id_reponse,id_choix),
 FOREIGN KEY (id_reponse,id_question) REFERENCES reponses_utilisateurs(id_reponse,id_question) ON DELETE CASCADE,
 FOREIGN KEY (id_choix,id_question) REFERENCES choix_reponses(id_choix,id_question)
) ENGINE=InnoDB;

CREATE TABLE acces_quiz (
 id_quiz INT UNSIGNED NOT NULL,
 id_utilisateur INT UNSIGNED NOT NULL,
 date_invitation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id_quiz,id_utilisateur),
 FOREIGN KEY (id_quiz) REFERENCES quiz(id_quiz),
 FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id_utilisateur)
) ENGINE=InnoDB;

-- Vues : toutes les tentatives soumises ou corrigees comptent dans les statistiques.
CREATE VIEW v_dashboard_quiz AS
SELECT q.id_quiz,q.id_createur,q.titre,q.statut,q.actif,q.type,
 COUNT(CASE WHEN p.statut IN ('soumis','corrige') THEN 1 END) AS nombre_participations,
 COUNT(DISTINCT CASE WHEN p.statut IN ('soumis','corrige') THEN p.id_utilisateur END) AS nombre_participants
FROM quiz q LEFT JOIN participations p ON p.id_quiz=q.id_quiz
GROUP BY q.id_quiz,q.id_createur,q.titre,q.statut,q.actif,q.type;

-- Le score est calcule a partir des points attribues par le moteur de correction.
-- Une note n'est affichee que pour une tentative corrigee d'un quiz note.
CREATE VIEW v_notes AS
SELECT p.id_participation,p.id_quiz,p.id_utilisateur,p.numero_tentative,
 COALESCE(r.score,0) AS score_brut, b.total_points,
 ROUND(20*GREATEST(0,COALESCE(r.score,0))/NULLIF(b.total_points,0),2) AS note_sur_20
FROM participations p JOIN quiz q ON q.id_quiz=p.id_quiz
JOIN (SELECT id_quiz,SUM(points) AS total_points FROM questions GROUP BY id_quiz) b ON b.id_quiz=p.id_quiz
LEFT JOIN (SELECT id_participation,SUM(points_obtenus) AS score FROM reponses_utilisateurs GROUP BY id_participation) r ON r.id_participation=p.id_participation
WHERE q.type='note' AND p.statut='corrige';

-- Pourcentage des tentatives ayant selectionne chaque choix (plusieurs choix possibles).
CREATE VIEW v_statistiques_choix AS
SELECT c.id_question,c.id_choix,c.texte,
 COUNT(DISTINCT CASE WHEN p.statut IN ('soumis','corrige') THEN p.id_participation END) AS nombre_selections,
 COALESCE(d.nombre_reponses,0) AS nombre_reponses,
 ROUND(100*COUNT(DISTINCT CASE WHEN p.statut IN ('soumis','corrige') THEN p.id_participation END)/NULLIF(d.nombre_reponses,0),2) AS pourcentage
FROM choix_reponses c
LEFT JOIN reponses_selectionnees s ON s.id_choix=c.id_choix
LEFT JOIN reponses_utilisateurs r ON r.id_reponse=s.id_reponse
LEFT JOIN participations p ON p.id_participation=r.id_participation
LEFT JOIN (SELECT r2.id_question, COUNT(DISTINCT r2.id_participation) AS nombre_reponses
 FROM reponses_utilisateurs r2 JOIN participations p2 ON p2.id_participation=r2.id_participation
 WHERE p2.statut IN ('soumis','corrige') AND EXISTS (SELECT 1 FROM reponses_selectionnees s2 WHERE s2.id_reponse=r2.id_reponse)
 GROUP BY r2.id_question) d ON d.id_question=c.id_question
GROUP BY c.id_question,c.id_choix,c.texte,d.nombre_reponses;

CREATE VIEW v_difficulte_questions AS
SELECT qu.id_question,qu.id_quiz,qu.enonce,
 COUNT(r.id_reponse) AS nombre_reponses_corrigees,
 ROUND(100*AVG(CASE WHEN r.points_obtenus=qu.points THEN 1 ELSE 0 END),2) AS taux_reussite,
 ROUND(AVG(r.points_obtenus),2) AS points_moyens
FROM questions qu JOIN quiz q ON q.id_quiz=qu.id_quiz
JOIN reponses_utilisateurs r ON r.id_question=qu.id_question
JOIN participations p ON p.id_participation=r.id_participation
WHERE q.type='note' AND p.statut='corrige' AND r.points_obtenus IS NOT NULL AND qu.points>0
GROUP BY qu.id_question,qu.id_quiz,qu.enonce;

-- REGLES A IMPLEMENTER DANS LE BACKEND (PHP ou autre) :
-- 1. Inscription publique : uniquement ecole/entreprise/utilisateur ; admin provisionne hors inscription.
--    Hash Argon2id ou bcrypt ; CAPTCHA ; sessions ; controle du compte actif.
-- 2. Seul le proprietaire modifie son quiz ; admin reserve a la moderation.
-- 3. Generer code_acces avec un generateur cryptographique (32 octets en hexadecimal).
-- 4. Avant publication : verifier questions/choix, barèmes, et bonnes reponses des QCM notes.
--    Un choix unique ne peut avoir qu'une bonne reponse ; un choix multiple au moins une.
--    Les sondages ne sont pas notes. Les reponses libres notees sont corrigees manuellement.
-- 5. Verifier statut, actif, dates, visibilite et invitations avant chaque acces/reponse.
--    Un template n'est pas jouable : le copier dans un nouveau brouillon (questions et choix inclus).
-- 6. Creer une tentative en transaction en verrouillant le quiz (SELECT ... FOR UPDATE),
--    puis verifier le nombre autorise et attribuer le prochain numero. Verifier aussi la soumission.
-- 7. Ne pas modifier le contenu/barème apres publication ; dupliquer pour modifier.
--    Melanger via Fisher-Yates et conserver l'ordre par tentative ; ne jamais exposer est_correct avant correction.
-- 8. Enregistrer une ligne de reponse par question, meme si vide ; pas de penalite pour une absence de reponse.
--    Calculer les points cote serveur ; borner entre -penalite et points (ou 0 et points sans negatif).
--    En mode partiel, repartir les points entre bonnes selections et la penalite entre mauvaises selections,
--    avec une regle explicite validee par l'equipe. Corriger toutes les questions avant statut corrige.
-- 9. Restreindre les vues de statistiques au proprietaire ; notes personnelles au participant autorise.
-- 10. Les dates sont en UTC. Les suppressions physiques sont limitees par les FK : preferer la desactivation.
-- Aucun compte, quiz, template ni reponse n'est precharge.
