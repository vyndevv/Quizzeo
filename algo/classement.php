<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function classement_sql($pdo,$uid,$qid) {
    proprietaire($pdo,$uid,$qid);
    $rows = lignes($pdo,'SELECT id_utilisateur, numero_tentative,
        note_sur_20 AS note FROM v_notes WHERE id_quiz=?
        AND note_sur_20 IS NOT NULL',[$qid]);
    return classement($rows);
}

// 2. Logique algorithmique (testable sans MySQL)
// Classement des participants
function classement($participants) {
    $n = count($participants);
    for ($i = 0; $i < $n - 1; $i++) {
        $meilleur = $i;
        for ($j = $i + 1; $j < $n; $j++) {
            if ($participants[$j]["note"] >
                $participants[$meilleur]["note"]) {
                $meilleur = $j;
            }
        }
        $temp = $participants[$i];
        $participants[$i] = $participants[$meilleur];
        $participants[$meilleur] = $temp;
    }
    $rang = 1;
    for ($i = 0; $i < $n; $i++) {
        if ($i > 0 && $participants[$i]["note"] !=
                      $participants[$i - 1]["note"]) {
            $rang = $i + 1;
        }
        $participants[$i]["rang"] = $rang;
    }
    return $participants;
}
