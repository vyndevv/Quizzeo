<?php

// Passerelle entre les algorithmes du dossier algo/ et la configuration du site.
require_once __DIR__ . '/../api/config.php';

// Retourne toutes les lignes d'une requête préparée.
function lignes($pdo, $sql, $params = [])
{
    $req = $pdo->prepare($sql);
    $req->execute($params);
    return $req->fetchAll();
}

// Retourne une ligne ou null.
function ligne($pdo, $sql, $params = [])
{
    $req = $pdo->prepare($sql);
    $req->execute($params);
    $row = $req->fetch();
    return $row === false ? null : $row;
}

// Vérifie que l'utilisateur est le propriétaire du quiz.
function proprietaire($pdo, $uid, $qid)
{
    $quiz = ligne($pdo, 'SELECT id_createur FROM quiz WHERE id_quiz = ?', [$qid]);
    if (!$quiz || (int) $quiz['id_createur'] !== (int) $uid) {
        throw new RuntimeException('Accès refusé.');
    }
}

// Récupère une participation de l'utilisateur.
function participation($pdo, $uid, $pid)
{
    $p = ligne(
        $pdo,
        'SELECT p.*, q.type AS type_quiz
         FROM participations p
         JOIN quiz q ON q.id_quiz = p.id_quiz
         WHERE p.id_participation = ? AND p.id_utilisateur = ?',
        [$pid, $uid]
    );
    if (!$p) {
        throw new RuntimeException('Participation introuvable.');
    }
    return $p;
}
