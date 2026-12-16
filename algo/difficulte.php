<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function difficulte_sql($pdo,$uid,$qid,$id) {
    proprietaire($pdo,$uid,$qid);
    $q = ligne($pdo,'SELECT points FROM questions
        WHERE id_question=? AND id_quiz=?',[$id,$qid]);
    $rows = lignes($pdo,"SELECT r.points_obtenus
        FROM reponses_utilisateurs r
        JOIN participations p ON p.id_participation=r.id_participation
        JOIN quiz z ON z.id_quiz=p.id_quiz
        WHERE r.id_question=? AND p.statut='corrige'
        AND z.type='note' AND r.points_obtenus IS NOT NULL",[$id]);
    return difficulte(array_column($rows,'points_obtenus'),$q['points']);
}

// 2. Logique algorithmique (testable sans MySQL)
// Difficulté des questions
function difficulte($scores, $maximum) {
    $n = count($scores);
    if ($n == 0 || $maximum <= 0) { return null; }
    $reussites = 0;
    foreach ($scores as $score) {
        if ($score == $maximum) { $reussites++; }
    }
    $taux = 100 * $reussites / $n;
    if ($taux < 40) { $niveau = "difficile"; }
    elseif ($taux < 70) { $niveau = "intermediaire"; }
    else { $niveau = "facile"; }
    return ["taux" => round($taux, 2), "niveau" => $niveau,
            "effectif" => $n];
}
