# Quizzeo — Documentation des variables algorithmiques

## Variables communes

- $pdo : connexion à la base de données MySQL.
- $uid : identifiant de l'utilisateur.
- $qid : identifiant du quiz.
- $pid : identifiant de la participation.
- $id : identifiant d'un élément.
- $sql : requête SQL.
- $req : requête SQL préparée.
- $rows : lignes récupérées dans la base de données.
- $i, $j, $k : indices utilisés dans les boucles.
- $n : nombre d'éléments.
- $temp : variable de stockage temporaire.
- $resultat : résultat d'un traitement.
- $resultats : tableau contenant plusieurs résultats.
- $e : exception rencontrée lors de l'exécution.

## 1. Accessibilité — accessibilite.php

- $u : informations de l'utilisateur.
- $q : informations du quiz.
- $code : code d'accès au quiz.
- $inv : invitations récupérées dans la BDD.
- $lien : validité du code d'accès.
- $connecte : indique si l'utilisateur est connecté.
- $compte_actif : indique si le compte est actif.
- $role : rôle de l'utilisateur.
- $quiz : paramètres du quiz.
- $invitation : indique si l'utilisateur possède une invitation.
- $lien_valide : indique si le lien d'accès est valide.
- $nb_tentatives : nombre de tentatives déjà effectuées.
- $maintenant : date et heure actuelles.

## 2. Classement — classement.php

- $participants : tableau des participants et de leurs notes.
- $n : nombre de participations à classer.
- $meilleur : indice du meilleur résultat parmi les éléments restant à trier.
- $rang : position du participant dans le classement.
- $temp : stockage temporaire utilisé pendant le tri.
- $i : indice de la position actuelle.
- $j : indice utilisé pour comparer les résultats.

## 3. Correction — correction.php

- $p : informations de la participation.
- $questions : ensemble des questions du quiz.
- $q : question actuellement traitée.
- $r : réponse du participant.
- $options : propositions de réponses disponibles.
- $o : proposition actuellement parcourue.
- $bonnes : identifiants des bonnes réponses.
- $valides : identifiants des propositions autorisées.
- $choix : réponses sélectionnées par le participant.
- $selections : sélections récupérées dans la BDD.
- $c : sélection actuellement parcourue.
- $b : nombre de bonnes réponses sélectionnées.
- $m : nombre de mauvaises réponses sélectionnées.
- $points : nombre maximal de points de la question.
- $penalite : nombre de points retirés en cas d'erreur.
- $mode : mode de correction strict ou partiel.
- $negatifs : autorisation des scores négatifs.
- $score : nombre de points obtenus.
- $attente : indique si une correction manuelle est nécessaire.
- $e : exception rencontrée pendant la correction.

## 4. Difficulté — difficulte.php

- $q : informations et barème de la question.
- $scores : tableau des scores obtenus à la question.
- $score : score actuellement analysé.
- $maximum : nombre maximal de points de la question.
- $n : nombre de résultats analysés.
- $reussites : nombre de réussites complètes.
- $taux : pourcentage de réussite.
- $niveau : niveau de difficulté de la question.

## 5. Discrimination — discrimination.php

- $resultats : résultats des participants triés selon leurs performances.
- $n : nombre de résultats disponibles.
- $taille : nombre de participants dans chaque groupe comparé.
- $haut : nombre de réussites dans le groupe des meilleurs participants.
- $bas : nombre de réussites dans le groupe des participants les plus faibles.
- $i : indice utilisé pour parcourir les groupes.

## 6. Génération aléatoire — generation.php

- $questions : tableau des questions disponibles.
- $nombre : nombre de questions à sélectionner.
- $resultat : tableau des questions sélectionnées.
- $i : indice utilisé pour parcourir les questions.

## 7. Génération pondérée — generation_ponderee.php

- $questions : tableau des questions et de leurs poids.
- $nombre : nombre de questions à sélectionner.
- $poids : valeur influençant la probabilité de sélection d'une question.
- $total : somme des poids des questions restantes.
- $tirage : nombre aléatoire compris entre 1 et le poids total.
- $cumul : somme progressive des poids.
- $resultat : tableau des questions sélectionnées.
- $r : ligne récupérée dans la BDD.
- $q : question actuellement parcourue.
- $k : compteur du nombre de tirages.
- $i : position de la question dans le tableau.

## 8. Mélange Fisher-Yates — melange.php

- $p : informations de la participation.
- $q : paramètres du quiz.
- $ids : identifiants des questions.
- $id : identifiant de la question actuelle.
- $choix : identifiants des propositions de réponses.
- $liste : tableau des éléments à mélanger.
- $i : position actuelle dans le tableau.
- $j : position sélectionnée aléatoirement entre 0 et $i.
- $temp : stockage temporaire permettant d'échanger deux éléments.
- $e : exception rencontrée pendant la transaction SQL.

## 9. Notation — notation.php

- $p : informations de la participation.
- $scores : tableau des points obtenus à chaque question.
- $score : nombre de points obtenus à une question.
- $total_points : nombre maximal de points du quiz.
- $total : somme des points disponibles ou obtenus, selon la fonction.
- $r : ligne récupérée dans la BDD.

## 10. Progression — progression.php

- $notes : historique des notes de l'utilisateur.
- $note : note actuellement analysée.
- $n : nombre de notes disponibles.
- $meilleure : meilleure note obtenue.
- $gain : différence entre la dernière et la première note.

## 11. Recommandation — recommandation.php

- $faits : informations des quiz déjà réalisés.
- $interets : types de quiz précédemment effectués par l'utilisateur.
- $deja : identifiants des quiz déjà réalisés.
- $deja_faits : tableau des quiz déjà effectués.
- $catalogue : ensemble des quiz publics disponibles.
- $quiz_publics : tableau des quiz publics transmis à l'algorithme.
- $quiz : quiz actuellement analysé.
- $categorie : type de quiz actuellement parcouru.
- $score : score de pertinence d'une recommandation.
- $limite : nombre maximal de recommandations.
- $resultats : tableau des quiz recommandés.
- $max : indice du quiz possédant le meilleur score parmi ceux restant à trier.
- $r : ligne récupérée dans la BDD.

## 12. Répétition espacée — repetition_espacee.php

- $date : date de la dernière participation analysée.
- $intervalle : nombre de jours entre deux révisions.
- $reussite : indique si la question a été entièrement réussie.
- $jours : nouvel intervalle de révision calculé.
- $prochaine : prochaine date de révision.
- $resultat : tableau contenant la prochaine date et le nouvel intervalle.
- $r : résultat récupéré dans la BDD.

## 13. Révision adaptative — revision_adaptative.php

- $historique : historique des réussites et des erreurs de l'utilisateur.
- $ligne : informations d'une question récupérées dans l'historique.
- $essais : nombre de fois où l'utilisateur a répondu à la question.
- $erreurs : nombre de réponses n'ayant pas obtenu la totalité des points.
- $poids : priorité attribuée à une question selon les erreurs précédentes.
- $questions : tableau des questions et de leurs poids.
- $nombre : nombre de questions à sélectionner pour la révision.

## 14. Statistiques — statistiques.php

- $notes : tableau des notes des participants.
- $note : note actuellement parcourue.
- $n : nombre de notes disponibles.
- $somme : somme de toutes les notes.
- $moyenne : moyenne des notes.
- $milieu : indice central du tableau des notes triées.
- $mediane : valeur médiane des notes.
- $variance : somme des carrés des écarts à la moyenne, avant division par l'effectif.

## Remarque

Certaines variables peuvent avoir des significations différentes selon l'algorithme utilisé. Par exemple, $q peut désigner un quiz ou une question, tandis que $r peut désigner une réponse ou une ligne récupérée dans la base de données.