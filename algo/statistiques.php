<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function statistiques_sql($pdo,$uid,$qid) {
    proprietaire($pdo,$uid,$qid);
    $rows = lignes($pdo,'SELECT note_sur_20 FROM v_notes
        WHERE id_quiz=? AND note_sur_20 IS NOT NULL',[$qid]);
    return statistiques(array_column($rows,'note_sur_20'));
}

// 2. Logique algorithmique (testable sans MySQL)
// Statistiques descriptives
function statistiques($notes) {
    $n = count($notes);
    if ($n == 0) { return null; }
    sort($notes, SORT_NUMERIC);
    $somme = 0;
    foreach ($notes as $note) { $somme += $note; }
    $moyenne = $somme / $n;
    $milieu = intdiv($n, 2);
    if ($n % 2 == 0) {
        $mediane = ($notes[$milieu - 1] + $notes[$milieu]) / 2;
    } else {
        $mediane = $notes[$milieu];
    }
    $variance = 0;
    foreach ($notes as $note) {
        $variance += ($note - $moyenne) ** 2;
    }
    return [
        "moyenne" => round($moyenne, 2),
        "mediane" => round($mediane, 2),
        "ecart_type" => round(sqrt($variance / $n), 2),
        "min" => $notes[0],
        "max" => $notes[$n - 1]
    ];
}
