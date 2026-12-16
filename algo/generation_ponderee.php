<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function generation_ponderee_sql($pdo,$uid,$qid,$nombre) {
    proprietaire($pdo,$uid,$qid);
    $rows = lignes($pdo,'SELECT q.id_question,d.taux_reussite
        FROM questions q LEFT JOIN v_difficulte_questions d
        ON q.id_question=d.id_question WHERE q.id_quiz=?',[$qid]);
    $questions = [];
    foreach ($rows as $r) {
        $poids = 5;
        if ($r['taux_reussite'] !== null) {
            $poids = 1 + (int)round(9*(100-$r['taux_reussite'])/100);
        }
        $questions[] = ['id_question'=>$r['id_question'],'poids'=>$poids];
    }
    return generation_ponderee($questions,$nombre);
}

// 2. Logique algorithmique (testable sans MySQL)
// Tirage pondéré sans remise
function generation_ponderee($questions, $nombre) {
    $questions = array_values($questions);
    if ($nombre < 0 || $nombre > count($questions)) {
        throw new InvalidArgumentException("Nombre invalide");
    }
    foreach ($questions as $q) {
        if (!is_int($q["poids"]) || $q["poids"] <= 0) {
            throw new InvalidArgumentException("Poids invalide");
        }
    }
    $resultat = [];
    for ($k = 0; $k < $nombre; $k++) {
        $total = 0;
        foreach ($questions as $q) { $total += $q["poids"]; }
        $tirage = random_int(1, $total);
        $cumul = 0;
        for ($i = 0; $i < count($questions); $i++) {
            $cumul += $questions[$i]["poids"];
            if ($tirage <= $cumul) {
                $resultat[] = $questions[$i]["id_question"];
                array_splice($questions, $i, 1);
                break;
            }
        }
    }
    return $resultat;
}
