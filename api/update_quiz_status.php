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
$statut = (string) ($data['statut'] ?? '');

$statutsValides = ['brouillon', 'lance', 'termine'];

if ($idQuiz <= 0 || !in_array($statut, $statutsValides, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Demande invalide.']);
    exit;
}

try {
    $pdo = getDatabase();

    // Vérifie que le quiz appartient à l'utilisateur connecté.
    $check = $pdo->prepare('SELECT statut FROM quiz WHERE id_quiz = ? AND id_createur = ?');
    $check->execute([$idQuiz, $userId]);
    $row = $check->fetch();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Quiz introuvable.']);
        exit;
    }

    $update = $pdo->prepare('UPDATE quiz SET statut = ? WHERE id_quiz = ? AND id_createur = ?');
    $update->execute([$statut, $idQuiz, $userId]);

    echo json_encode(['success' => true, 'statut' => $statut, 'message' => 'Statut du quiz mis à jour.']);
} catch (PDOException $e) {
    error_log('Erreur update_quiz_status.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de modifier le statut.']);
}
