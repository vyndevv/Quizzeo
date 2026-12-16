<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function repetition_espacee_sql($pdo,$uid,$id) {
    compte($pdo,$uid);
    $rows = lignes($pdo,"SELECT p.date_fin, (r.points_obtenus=q.points) AS ok
        FROM reponses_utilisateurs r JOIN questions q
        ON q.id_question=r.id_question JOIN participations p
        ON p.id_participation=r.id_participation JOIN quiz z ON z.id_quiz=q.id_quiz
        WHERE q.id_question=? AND p.id_utilisateur=? AND p.statut='corrige'
        AND z.statut='termine' AND z.actif=1 AND q.points>0
        AND r.points_obtenus IS NOT NULL ORDER BY p.date_fin,p.id_participation",
        [$id,$uid]);
    $intervalle = 0; $resultat = null;
    foreach ($rows as $r) {
        $resultat = repetition_espacee($r['date_fin'],$intervalle,(bool)$r['ok']);
        $intervalle = $resultat['intervalle'];
    }
    return $resultat;
}

// 2. Logique algorithmique (testable sans MySQL)
// Répétition espacée
function repetition_espacee($date, $intervalle, $reussite) {
    if ($intervalle < 0) {
        throw new InvalidArgumentException("Intervalle invalide");
    }
    if (!$reussite || $intervalle == 0) {
        $jours = 1;
    } else {
        $jours = min(90, $intervalle * 2);
    }
    $prochaine = new DateTimeImmutable($date);
    $prochaine = $prochaine->modify("+" . $jours . " days");
    return ["intervalle" => $jours,
            "date" => $prochaine->format("Y-m-d")];
}
