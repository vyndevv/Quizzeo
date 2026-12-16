<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function recommandation_sql($pdo,$uid,$limite) {
    compte($pdo,$uid);
    $faits = lignes($pdo,"SELECT DISTINCT p.id_quiz,q.type
        FROM participations p JOIN quiz q ON q.id_quiz=p.id_quiz
        WHERE p.id_utilisateur=? AND p.statut IN ('soumis','corrige')",[$uid]);
    $interets = array_unique(array_column($faits,'type'));
    $deja = array_map('intval',array_column($faits,'id_quiz'));
    $rows = lignes($pdo,"SELECT id_quiz,type FROM quiz
        WHERE visibilite='public' AND actif=1 AND statut='lance'
        AND est_template=0 AND (date_ouverture IS NULL OR date_ouverture<=UTC_TIMESTAMP())
        AND (date_fermeture IS NULL OR date_fermeture>UTC_TIMESTAMP())");
    $catalogue = [];
    foreach ($rows as $r) {
        $catalogue[] = ['id_quiz'=>(int)$r['id_quiz'],'categories'=>[$r['type']]];
    }
    return recommandation($catalogue,$interets,$deja,$limite);
}

// 2. Logique algorithmique (testable sans MySQL)
// Recommandation de quiz
function recommandation($quiz_publics, $interets, $deja_faits, $limite) {
    if ($limite < 0) {
        throw new InvalidArgumentException("Limite invalide");
    }
    $resultats = [];
    foreach ($quiz_publics as $quiz) {
        if (in_array($quiz["id_quiz"], $deja_faits, true)) {
            continue;
        }
        $score = 0;
        foreach (array_unique($quiz["categories"]) as $categorie) {
            if (in_array($categorie, $interets, true)) { $score++; }
        }
        if ($score > 0) {
            $resultats[] = ["id_quiz" => $quiz["id_quiz"],
                            "score" => $score];
        }
    }
    // Tri par sélection, du score le plus élevé au plus faible.
    for ($i = 0; $i < count($resultats) - 1; $i++) {
        $max = $i;
        for ($j = $i + 1; $j < count($resultats); $j++) {
            if ($resultats[$j]["score"] > $resultats[$max]["score"]) {
                $max = $j;
            }
        }
        $temp = $resultats[$i];
        $resultats[$i] = $resultats[$max];
        $resultats[$max] = $temp;
    }
    return array_slice($resultats, 0, $limite);
}
