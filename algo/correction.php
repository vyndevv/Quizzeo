<?php
require_once __DIR__ . "/../config/connexion.php";

function correction_sql($pdo, $uid, $pid) { // Le code permet d'une part de verifier si le quiz/qcm est note ou non.
    $pdo->beginTransaction(); 
    try { 
        $p = participation($pdo, $uid, $pid); //pid est mieux que qid car l'utilisateur peut participer plusieurs fois au qcm/quiz.
        $p = ligne($pdo, "SELECT p.*, q.type AS type_quiz,
            q.mode_correction, q.points_negatifs
            FROM participations p JOIN quiz q ON q.id_quiz=p.id_quiz
            WHERE p.id_participation=? AND p.id_utilisateur=?
            AND p.statut='soumis' FOR UPDATE", [$pid,$uid]); // p.* -> toutes les colonnes de la participation,( note - non note, strict ou partiel, pts negatifs ).
        if ($p['type_quiz'] != 'note') {
            $pdo->commit();
            return 'Sondage non noté';
        }
        $questions = lignes($pdo, 'SELECT * FROM questions
            WHERE id_quiz=?', [$p['id_quiz']]);
        $attente = false; // Il se pourrait que la correction soit manuelle.
        foreach ($questions as $q) {
            $r = ligne($pdo, 'SELECT * FROM reponses_utilisateurs
                WHERE id_participation=? AND id_question=?',
                [$pid,$q['id_question']]);
            if ($q['type'] == 'libre') { // 
                if ($r['points_obtenus'] === null) { $attente = true; }
                continue;
            }
            $options = lignes($pdo, 'SELECT id_choix, est_correct
                FROM choix_reponses WHERE id_question=?',
                [$q['id_question']]);
            $bonnes = []; $valides = []; $choix = []; // $bonnes = id des bonnes reponses, $valides id de toutes les propositions disponibles, $choix = id des reponses du participant.
            foreach ($options as $o) {
                $valides[] = (int)$o['id_choix'];
                if ($o['est_correct']) {
                    $bonnes[] = (int)$o['id_choix'];
                }
            }
            $selections = lignes($pdo, 'SELECT id_choix
                FROM reponses_selectionnees WHERE id_reponse=?',
                [$r['id_reponse']]);
            foreach ($selections as $c) {
                $choix[] = (int)$c['id_choix'];
            }
            if ($q['type'] == 'choix_unique' && // Si l'utilisateur selectionne plusieurs reponses alors qu'une seule est autorisee, on declenche une "exception". En lui disant qu'il doit en choisir qu'une seule.
                (count($choix)>1 || count($bonnes)!=1)) {
                throw new RuntimeException('Choix unique invalide');
            }
            $score = correction($bonnes,$choix,$valides,
                $q['points'],$q['penalite'],$p['mode_correction'],
                (bool)$p['points_negatifs']);
            $req = $pdo->prepare('UPDATE reponses_utilisateurs
                SET points_obtenus=? WHERE id_reponse=?');
            $req->execute([$score,$r['id_reponse']]);
        }
        if (!$attente) { // Il n'y a pas de correction manuelle a faire.
            $req = $pdo->prepare("UPDATE participations
                SET statut='corrige' WHERE id_participation=?");
            $req->execute([$pid]);
        }
        $pdo->commit();
        return $attente ? 'Correction manuelle en attente' : 'Corrigé';
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Correction des QCM
function correction($bonnes, $choix, $valides, $points,
                    $penalite, $mode, $negatifs = false) {
    $bonnes = array_unique($bonnes);
    $choix = array_unique($choix);
    if (count($bonnes) == 0 || $points < 0 || $penalite < 0) {
        throw new InvalidArgumentException("Barème invalide");
    }
    if ($mode != "strict" && $mode != "partiel") {
        throw new InvalidArgumentException("Mode invalide");
    }
    foreach ($bonnes as $id) {
        if (!in_array($id, $valides, true)) {
            throw new InvalidArgumentException("Bonne réponse invalide");
        }
    }
    $b = 0; //$b=bonnes reponses (nbr)
    $m = 0; //$m=mauvaises reponses (nbr)
    foreach ($choix as $id) {
        if (!in_array($id, $valides, true)) {
            throw new InvalidArgumentException("Choix invalide");
        }
        if (in_array($id, $bonnes, true)) {
            $b++;
        } else {
            $m++;
        }
    }
    if (count($choix) == 0) { return 0; }
    if ($mode == "strict") {
        if ($b == count($bonnes) && $m == 0) { return $points; }
        if ($negatifs) { return -$penalite; }
        return 0;
    }
    $score = $points * $b / count($bonnes) - $m * $penalite;
    if (!$negatifs && $score < 0) { $score = 0; }
    if ($negatifs && $score < -$penalite) { $score = -$penalite; }
    return round($score, 2); // La penalite determine le nombre de pts retires pour une mauvaise reponse, tandis que $negatif determine si le score peut descendre en dessous de zero.
}
