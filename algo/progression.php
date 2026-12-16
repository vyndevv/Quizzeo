<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function progression_sql($pdo,$uid,$qid) {
    compte($pdo,$uid);
    $rows = lignes($pdo,'SELECT note_sur_20 FROM v_notes
        WHERE id_utilisateur=? AND id_quiz=?
        AND note_sur_20 IS NOT NULL ORDER BY numero_tentative',[$uid,$qid]);
    return progression(array_column($rows,'note_sur_20'));
}

// 2. Logique algorithmique (testable sans MySQL)
// Analyse de progression
function progression($notes) {
    $n = count($notes);
    if ($n == 0) { return null; }
    $meilleure = $notes[0];
    foreach ($notes as $note) {
        if ($note > $meilleure) { $meilleure = $note; }
    }
    $gain = null;
    if ($n >= 2) { $gain = round($notes[$n - 1] - $notes[0], 2); }
    return ["premiere" => $notes[0],
            "derniere" => $notes[$n - 1],
            "meilleure" => $meilleure,
            "gain" => $gain];
}
