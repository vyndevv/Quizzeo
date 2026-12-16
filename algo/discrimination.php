<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function discrimination_sql($pdo,$uid,$qid,$id) {
    proprietaire($pdo,$uid,$qid);
    ligne($pdo,'SELECT id_question FROM questions
        WHERE id_question=? AND id_quiz=? AND points>0',[$id,$qid]);
    $rows = lignes($pdo,'SELECT (r.points_obtenus=q.points) AS reussite
        FROM reponses_utilisateurs r
        JOIN questions q ON q.id_question=r.id_question
        JOIN v_notes v ON v.id_participation=r.id_participation
        WHERE r.id_question=? AND r.points_obtenus IS NOT NULL
        ORDER BY (v.score_brut-r.points_obtenus) DESC,
        v.id_participation',[$id]);
    return discrimination($rows);
}

// 2. Logique algorithmique (testable sans MySQL)
// Indice de discrimination
function discrimination($resultats) {
    $n = count($resultats);
    if ($n < 20) { return null; }
    $taille = (int) floor($n * 0.27);
    $haut = 0;
    $bas = 0;
    for ($i = 0; $i < $taille; $i++) {
        $haut += $resultats[$i]["reussite"];
        $bas += $resultats[$n - 1 - $i]["reussite"];
    }
    return round(($haut - $bas) / $taille, 2);
}
