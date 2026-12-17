<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/quiz_code.php';
require_once __DIR__ . '/../algo/accessibilite.php';

header('Content-Type: application/json; charset=utf-8');

// L'administrateur ne répond pas aux quiz.
$user = requireRole(['utilisateur', 'ecole', 'entreprise']);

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
    sync_statuts_quiz($pdo);

    // Seuls les quiz publiés (statut lancé et actifs) sont rejoignables.
    $stmt = $pdo->prepare(
        "SELECT id_quiz, titre, description, type, code_acces, tentatives_max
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

    // Accès autorisé : dates d'ouverture/fermeture et nombre de tentatives.
    $acces = accessibilite_sql($pdo, (int) $user['id_utilisateur'], $idQuiz);
    if ($acces !== 'OK') {
        http_response_code(403);
        if ($acces === 'Limite de tentatives atteinte') {
            $tentativesMax = $quizTrouve['tentatives_max'];
            $message = (int) $tentativesMax === 1
                ? 'Vous avez déjà répondu à ce quiz. Il ne peut pas être rejoué.'
                : 'Vous avez atteint le nombre maximum de tentatives pour ce quiz.';
        } elseif ($acces === 'Quiz pas encore ouvert') {
            $message = "Ce quiz n'est pas encore ouvert.";
        } elseif ($acces === 'Quiz fermé') {
            $message = 'Ce quiz est fermé.';
        } else {
            $message = "Ce quiz n'est plus disponible.";
        }
        echo json_encode(['success' => false, 'message' => $message]);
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
            'type' => $quizTrouve['type'],
            'nb_questions' => count($questions),
        ],
        'questions' => $questions,
    ]);
} catch (PDOException $e) {
    error_log('Erreur join_quiz.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de rejoindre le quiz.']);
}
