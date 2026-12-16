<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function revision_adaptative_sql($pdo,$uid,$qid,$nombre) {
    compte($pdo,$uid);
    ligne($pdo,"SELECT id_quiz FROM quiz WHERE id_quiz=?
        AND actif=1 AND statut='termine' AND type='note'",[$qid]);
    $rows = lignes($pdo,"SELECT q.id_question, COUNT(r.id_reponse) AS essais,
        SUM(CASE WHEN r.points_obtenus<q.points THEN 1 ELSE 0 END) AS erreurs
        FROM questions q JOIN reponses_utilisateurs r
        ON r.id_question=q.id_question JOIN participations p
        ON p.id_participation=r.id_participation
        WHERE q.id_quiz=? AND p.id_utilisateur=? AND p.statut='corrige'
        AND r.points_obtenus IS NOT NULL AND q.points>0
        GROUP BY q.id_question",[$qid,$uid]);
    return revision_adaptative($rows,$nombre);
}

// 2. Logique algorithmique (testable sans MySQL)
// Révision adaptative
require_once __DIR__ . "/generation_ponderee.php";

function revision_adaptative($historique, $nombre) {
    $questions = [];
    foreach ($historique as $ligne) {
        $essais = $ligne["essais"];
        $erreurs = $ligne["erreurs"];
        if ($essais < 0 || $erreurs < 0 || $erreurs > $essais) {
            throw new InvalidArgumentException("Historique invalide");
        }
        if ($essais == 0) {
            $poids = 5;
        } else {
            $poids = 1 + (int) round(9 * $erreurs / $essais);
        }
        $questions[] = ["id_question" => $ligne["id_question"],
                        "poids" => $poids];
    }
    return generation_ponderee($questions, $nombre);
}
