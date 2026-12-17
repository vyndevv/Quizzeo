<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function notation_sql($pdo,$uid,$pid) {
    $p = participation($pdo,$uid,$pid);
    if ($p['statut'] != 'corrige' || $p['type_quiz'] != 'note') {
        return null; //Si la participation doit etre entierement corrigee ou le questionnaire doit etre de type "note"
    }
    $rows = lignes($pdo, 'SELECT q.points, r.points_obtenus
        FROM questions q LEFT JOIN reponses_utilisateurs r
        ON r.id_question=q.id_question AND r.id_participation=?
        WHERE q.id_quiz=?', [$pid,$p['id_quiz']]);
    $scores = []; $total = 0;
    foreach ($rows as $r) {
        $scores[] = $r['points_obtenus'];
        $total += $r['points'];
    }
    return notation($scores,$total);
}


function notation($scores, $total_points) {
    if ($total_points < 0) {
        throw new InvalidArgumentException("Total invalide");
    }
    if ($total_points == 0) { return null; }
    $total = 0;
    foreach ($scores as $score) {
        if ($score === null) {
            throw new InvalidArgumentException("Correction incomplète");
        }
        $total = $total + $score;
    }
    return round(max(0, $total) / $total_points * 20, 2);
}
