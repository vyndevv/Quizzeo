<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/quiz_code.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non connecté.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$userId = (int) $_SESSION['user']['id_utilisateur'];

try {
    $pdo = getDatabase();
    $stmt = $pdo->prepare(
        'SELECT q.id_quiz, q.titre, q.description, q.statut, q.visibilite, q.code_acces, q.sans_code, q.date_creation,
                (SELECT COUNT(*) FROM questions qs WHERE qs.id_quiz = q.id_quiz) AS nb_questions
         FROM quiz q
         WHERE q.id_createur = ?
         ORDER BY q.date_creation DESC'
    );
    $stmt->execute([$userId]);
    $quizzes = [];

    foreach ($stmt->fetchAll() as $row) {
        $quizzes[] = [
            'id_quiz' => (int) $row['id_quiz'],
            'titre' => $row['titre'],
            'description' => $row['description'],
            'statut' => $row['statut'],
            'visibilite' => $row['visibilite'],
            'date_creation' => $row['date_creation'],
            'nb_questions' => (int) $row['nb_questions'],
            'sans_code' => (int) $row['sans_code'] === 1,
            'code' => $row['statut'] === 'lance' ? quizCodeFromAccess($row['code_acces']) : null,
        ];
    }

    echo json_encode(['success' => true, 'quizzes' => $quizzes]);
} catch (PDOException $e) {
    error_log('Erreur my_quizzes.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de charger vos quiz.']);
}
