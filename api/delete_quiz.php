<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non connecté.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$data = $_POST;

if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $decoded = json_decode(file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

$userId = (int) $_SESSION['user']['id_utilisateur'];
$idQuiz = (int) ($data['id_quiz'] ?? 0);

if ($idQuiz <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Demande invalide.']);
    exit;
}

try {
    $pdo = getDatabase();
    $pdo->beginTransaction();

    // Vérifie que le quiz appartient à l'utilisateur et qu'il est terminé.
    $check = $pdo->prepare('SELECT statut FROM quiz WHERE id_quiz = ? AND id_createur = ? FOR UPDATE');
    $check->execute([$idQuiz, $userId]);
    $row = $check->fetch();

    if (!$row) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Quiz introuvable.']);
        exit;
    }

    if ($row['statut'] !== 'termine') {
        $pdo->rollBack();
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Seuls les quiz terminés peuvent être supprimés.']);
        exit;
    }

    // Supprime d'abord les données liées pour respecter les clés étrangères.
    $pdo->prepare('DELETE FROM reponses_selectionnees WHERE id_question IN (SELECT id_question FROM questions WHERE id_quiz = ?)')
        ->execute([$idQuiz]);
    $pdo->prepare('DELETE FROM reponses_utilisateurs WHERE id_quiz = ?')->execute([$idQuiz]);
    $pdo->prepare('DELETE FROM participations WHERE id_quiz = ?')->execute([$idQuiz]);
    $pdo->prepare('DELETE FROM choix_reponses WHERE id_question IN (SELECT id_question FROM questions WHERE id_quiz = ?)')
        ->execute([$idQuiz]);
    $pdo->prepare('DELETE FROM questions WHERE id_quiz = ?')->execute([$idQuiz]);
    $pdo->prepare('DELETE FROM acces_quiz WHERE id_quiz = ?')->execute([$idQuiz]);
    $pdo->prepare('DELETE FROM quiz WHERE id_quiz = ? AND id_createur = ?')->execute([$idQuiz, $userId]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Quiz supprimé.']);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur delete_quiz.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de supprimer le quiz.']);
}
