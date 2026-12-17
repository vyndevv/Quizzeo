<?php
// Retrouve le code à 6 chiffres d'un quiz publié à partir de son id (lien de partage).

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/quiz_code.php';
require_once __DIR__ . '/../algo/accessibilite.php';

header('Content-Type: application/json; charset=utf-8');

requireActiveUser();

$idQuiz = (int) ($_GET['id'] ?? 0);

if ($idQuiz <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Quiz invalide.']);
    exit;
}

try {
    $pdo = getDatabase();
    sync_statuts_quiz($pdo);
    $stmt = $pdo->prepare(
        "SELECT id_quiz, titre, code_acces, sans_code
         FROM quiz
         WHERE id_quiz = ? AND statut = 'lance' AND actif = 1"
    );
    $stmt->execute([$idQuiz]);
    $quiz = $stmt->fetch();

    if (!$quiz) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => "Ce quiz n'est plus disponible."]);
        exit;
    }

    // Un quiz qui exige un code n'est pas rejoignable par le seul lien.
    if ((int) $quiz['sans_code'] !== 1) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Ce quiz nécessite un code à 6 chiffres.']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'quiz' => [
            'id_quiz' => (int) $quiz['id_quiz'],
            'titre' => $quiz['titre'],
            'code' => quizCodeFromAccess($quiz['code_acces']),
        ],
    ]);
} catch (PDOException $e) {
    error_log('Erreur quiz_by_id.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de charger le quiz.']);
}
