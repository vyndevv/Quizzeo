<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/quiz_code.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Connectez-vous pour rejoindre un quiz.']);
    exit;
}

$data = $_POST;

if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $decoded = json_decode(file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

$code = trim((string) ($_GET['code'] ?? $data['code'] ?? ''));

if (!preg_match('/^\d{6}$/', $code)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Entrez un code à 6 chiffres.']);
    exit;
}

try {
    $pdo = getDatabase();

    // Seuls les quiz publiés (statut lancé et actifs) sont rejoignables.
    $stmt = $pdo->prepare(
        "SELECT id_quiz, titre, description, code_acces, tentatives_max
         FROM quiz
         WHERE statut = 'lance' AND actif = 1"
    );
    $stmt->execute();

    $quizTrouve = null;
    foreach ($stmt->fetchAll() as $row) {
        if (quizCodeFromAccess($row['code_acces']) === $code) {
            $quizTrouve = $row;
            break;
        }
    }

    if (!$quizTrouve) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Aucun quiz publié ne correspond à ce code.']);
        exit;
    }

    $idQuiz = (int) $quizTrouve['id_quiz'];

    // Le nombre de tentatives est limité par tentatives_max (NULL = illimité).
    $stmtDeja = $pdo->prepare(
        'SELECT COUNT(*) FROM participations WHERE id_utilisateur = ? AND id_quiz = ?'
    );
    $stmtDeja->execute([(int) $_SESSION['user']['id_utilisateur'], $idQuiz]);
    $nbTentatives = (int) $stmtDeja->fetchColumn();
    $tentativesMax = $quizTrouve['tentatives_max'];
    if ($tentativesMax !== null && $nbTentatives >= (int) $tentativesMax) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => $tentativesMax === 1
                ? 'Vous avez déjà répondu à ce quiz. Il ne peut pas être rejoué.'
                : 'Vous avez atteint le nombre maximum de tentatives pour ce quiz.',
        ]);
        exit;
    }

    $stmtQuestions = $pdo->prepare(
        'SELECT id_question, enonce, type, points, ordre
         FROM questions
         WHERE id_quiz = ?
         ORDER BY ordre ASC'
    );
    $stmtQuestions->execute([$idQuiz]);
    $questionsRows = $stmtQuestions->fetchAll();

    $questions = [];
    $indexParId = [];

    foreach ($questionsRows as $row) {
        $idQuestion = (int) $row['id_question'];
        $indexParId[$idQuestion] = count($questions);
        $questions[] = [
            'id_question' => $idQuestion,
            'enonce' => $row['enonce'],
            'type' => $row['type'],
            'points' => (float) $row['points'],
            'choix' => [],
        ];
    }

    if (count($questions) > 0) {
        $ids = implode(',', array_map('intval', array_keys($indexParId)));
        $stmtChoix = $pdo->query(
            'SELECT id_choix, id_question, texte
             FROM choix_reponses
             WHERE id_question IN (' . $ids . ')
             ORDER BY ordre ASC'
        );

        foreach ($stmtChoix->fetchAll() as $choix) {
            $idQuestion = (int) $choix['id_question'];
            if (!isset($indexParId[$idQuestion])) {
                continue;
            }
            $questions[$indexParId[$idQuestion]]['choix'][] = [
                'id_choix' => (int) $choix['id_choix'],
                'texte' => $choix['texte'],
            ];
        }
    }

    echo json_encode([
        'success' => true,
        'quiz' => [
            'id_quiz' => $idQuiz,
            'titre' => $quizTrouve['titre'],
            'description' => $quizTrouve['description'],
            'nb_questions' => count($questions),
        ],
        'questions' => $questions,
    ]);
} catch (PDOException $e) {
    error_log('Erreur join_quiz.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de rejoindre le quiz.']);
}
