<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function generation_sql($pdo,$uid,$qid,$nombre) {
    proprietaire($pdo,$uid,$qid);
    $rows = lignes($pdo,'SELECT id_question FROM questions
        WHERE id_quiz=? ORDER BY ordre',[$qid]);
    return generation(array_column($rows,'id_question'),$nombre);
}

// 2. Logique algorithmique (testable sans MySQL)
// Génération aléatoire
require_once __DIR__ . "/melange.php";

function generation($questions, $nombre) {
    $questions = array_values(array_unique($questions));
    if ($nombre < 0 || $nombre > count($questions)) {
        throw new InvalidArgumentException("Nombre invalide");
    }
    $questions = melanger($questions);
    $resultat = [];
    for ($i = 0; $i < $nombre; $i++) {
        $resultat[] = $questions[$i];
    }
    return $resultat;
}
