<?php
require_once __DIR__ . "/../config/connexion.php";

// 1. Requêtes SQL et appel du calcul
function accessibilite_sql($pdo,$uid,$qid,$code) {
    $u = compte($pdo,$uid);
    $q = ligne($pdo,'SELECT * FROM quiz WHERE id_quiz=?',[$qid]);
    $inv = lignes($pdo,'SELECT id_quiz FROM acces_quiz
        WHERE id_quiz=? AND id_utilisateur=?',[$qid,$uid]);
    $n = ligne($pdo,'SELECT COUNT(*) AS n FROM participations
        WHERE id_quiz=? AND id_utilisateur=?',[$qid,$uid]);
    $lien = is_string($code) && hash_equals($q['code_acces'],$code);
    return acces_quiz(true,(bool)$u['actif'],$u['role'],$q,
        count($inv)>0,$lien,$n['n'],gmdate('Y-m-d H:i:s'));
}

// 2. Logique algorithmique (testable sans MySQL)
// Vérification des accès
function acces_quiz($connecte, $compte_actif, $role, $quiz,
                   $invitation, $lien_valide, $nb_tentatives, $maintenant) {
    if (!$connecte || !$compte_actif || $role == "admin") {
        return "Compte non autorisé";
    }
    if (!$quiz["actif"] || $quiz["est_template"] ||
        $quiz["statut"] != "lance") {
        return "Quiz indisponible";
    }
    if ($quiz["date_ouverture"] !== null &&
        $maintenant < $quiz["date_ouverture"]) {
        return "Quiz pas encore ouvert";
    }
    if ($quiz["date_fermeture"] !== null &&
        $maintenant >= $quiz["date_fermeture"]) {
        return "Quiz fermé";
    }
    if ($quiz["visibilite"] == "prive" && !$invitation) {
        return "Invitation nécessaire";
    }
    if ($quiz["visibilite"] == "non_repertorie" && !$lien_valide) {
        return "Lien nécessaire";
    }
    if ($quiz["tentatives_max"] !== null &&
        $nb_tentatives >= $quiz["tentatives_max"]) {
        return "Limite de tentatives atteinte";
    }
    return "OK";
}
