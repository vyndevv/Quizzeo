<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Recuperation des informations dans la BDD

function accessibilite_sql($pdo, $uid, $qid) {

    // Recuperation des parametres du quiz
    $quiz = ligne($pdo, 'SELECT date_ouverture,
        date_fermeture, tentatives_max
        FROM quiz WHERE id_quiz=?', [$qid]);

    // Nombre de tentatives deja effectuees
    $n = ligne($pdo, 'SELECT COUNT(*) AS n
        FROM participations
        WHERE id_quiz=? AND id_utilisateur=?',
        [$qid, $uid]);

    // Appel de l'algorithme
    return acces_quiz(
        $quiz['date_ouverture'],
        $quiz['date_fermeture'],
        $quiz['tentatives_max'],
        (int)$n['n'],
        gmdate('Y-m-d H:i:s')
    );
}

// 2. Logique algorithmique

function acces_quiz($date_ouverture, $date_limite,
    $tentatives_max, $nb_tentatives, $maintenant) {

    // Verification de la date d'ouverture
    if ($date_ouverture !== null &&
        $maintenant < $date_ouverture) {
        return 'Quiz pas encore ouvert';
    }

    // Verification de la date de fermeture
    if ($date_limite !== null &&
        $maintenant >= $date_limite) {
        return 'Quiz fermé';
    }

    // Verification du nombre de tentatives
    if ($tentatives_max !== null &&
        $nb_tentatives >= $tentatives_max) {
        return 'Limite de tentatives atteinte';
    }

    // Toutes les conditions sont respectees
    return 'OK';
}