<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function melange_sql($pdo,$uid,$pid) {
    $pdo->beginTransaction();
    try {
        compte($pdo,$uid);
        $p = ligne($pdo, 'SELECT * FROM participations
            WHERE id_participation=? AND id_utilisateur=? FOR UPDATE', [$pid,$uid]);
        if ($p['statut'] != 'en_cours' || $p['ordre_questions'] !== null) {
            throw new RuntimeException('Ordre déjà fixé ou tentative close');
        }
        $q = ligne($pdo,'SELECT * FROM quiz WHERE id_quiz=?',[$p['id_quiz']]);
        $rows = lignes($pdo,'SELECT id_question FROM questions
            WHERE id_quiz=? ORDER BY ordre',[$p['id_quiz']]);
        $ids = array_column($rows,'id_question');
        if ($q['melanger_questions']) { $ids = melanger($ids); }
        foreach ($ids as $id) {
            $rows = lignes($pdo,'SELECT id_choix FROM choix_reponses
                WHERE id_question=? ORDER BY ordre',[$id]);
            $choix = array_column($rows,'id_choix');
            if ($q['melanger_choix']) { $choix = melanger($choix); }
            $req = $pdo->prepare('INSERT INTO reponses_utilisateurs
                (id_participation,id_question,id_quiz,ordre_choix)
                VALUES (?,?,?,?)');
            $req->execute([$pid,$id,$p['id_quiz'],json_encode($choix)]);
        }
        $req = $pdo->prepare('UPDATE participations
            SET ordre_questions=? WHERE id_participation=?');
        $req->execute([json_encode($ids),$pid]);
        $pdo->commit();
        return $ids;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// 2. Logique algorithmique (testable sans MySQL)
// Mélange Fisher-Yates
function melanger($liste) {
    $liste = array_values($liste);
    for ($i = count($liste) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        $temp = $liste[$i];
        $liste[$i] = $liste[$j];
        $liste[$j] = $temp;
    }
    return $liste;
}
