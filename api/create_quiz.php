<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Connectez-vous pour créer un quiz.']);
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

$titre = trim((string) ($data['titre'] ?? ''));
$description = trim((string) ($data['description'] ?? ''));
$tentativesMultiples = !empty($data['tentatives_multiples']);
$limiteTentatives = (int) ($data['limite_tentatives'] ?? 1);
$sansCode = !empty($data['sans_code']);
$questions = $data['questions'] ?? null;

// Validation du quiz.
if ($titre === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le titre du quiz est obligatoire.']);
    exit;
}

if (mb_strlen($titre) > 255) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le titre du quiz est trop long.']);
    exit;
}

if (!is_array($questions) || count($questions) === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ajoutez au moins une question.']);
    exit;
}

// tentatives_max : 1 par défaut, nombre choisi si tentatives multiples, sinon 1.
$tentativesMax = $tentativesMultiples ? $limiteTentatives : 1;
if ($tentativesMax < 1 || $tentativesMax > 20) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le nombre de tentatives est invalide.']);
    exit;
}

// Validation des questions et des réponses.
$questionsValidees = [];
foreach ($questions as $question) {
    $enonce = trim((string) ($question['intitule'] ?? ''));
    $propositions = $question['propositions'] ?? null;

    if ($enonce === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Chaque question doit avoir un intitulé.']);
        exit;
    }

    if (!is_array($propositions) || count($propositions) < 2 || count($propositions) > 6) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Chaque question doit avoir entre 2 et 6 réponses.']);
        exit;
    }

    $choixValides = [];
    $bonnesReponses = 0;
    foreach ($propositions as $proposition) {
        $texte = trim((string) ($proposition['texte'] ?? ''));
        $correcte = !empty($proposition['correcte']);

        if ($texte === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Toutes les réponses doivent être remplies.']);
            exit;
        }

        if ($correcte) {
            $bonnesReponses++;
        }

        $choixValides[] = ['texte' => $texte, 'correcte' => $correcte];
    }

    if ($bonnesReponses !== 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Chaque question doit avoir une seule bonne réponse.']);
        exit;
    }

    $questionsValidees[] = ['enonce' => $enonce, 'choix' => $choixValides];
}

try {
    $pdo = getDatabase();
    $pdo->beginTransaction();

    // Code d'accès unique, 32 octets en hexadécimal.
    $codeAcces = bin2hex(random_bytes(32));

    $insertQuiz = $pdo->prepare(
        'INSERT INTO quiz (id_createur, titre, description, type, statut, visibilite, code_acces, tentatives_max, sans_code)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertQuiz->execute([
        $userId,
        $titre,
        $description !== '' ? $description : null,
        'note',
        'brouillon',
        'non_repertorie',
        $codeAcces,
        $tentativesMax,
        $sansCode ? 1 : 0,
    ]);
    $quizId = (int) $pdo->lastInsertId();

    $insertQuestion = $pdo->prepare(
        'INSERT INTO questions (id_quiz, enonce, type, points, ordre) VALUES (?, ?, ?, ?, ?)'
    );
    $insertChoix = $pdo->prepare(
        'INSERT INTO choix_reponses (id_question, texte, est_correct, ordre) VALUES (?, ?, ?, ?)'
    );

    foreach ($questionsValidees as $indexQuestion => $question) {
        $insertQuestion->execute([
            $quizId,
            $question['enonce'],
            'choix_unique',
            1,
            $indexQuestion + 1,
        ]);
        $questionId = (int) $pdo->lastInsertId();

        foreach ($question['choix'] as $indexChoix => $choix) {
            $insertChoix->execute([
                $questionId,
                $choix['texte'],
                $choix['correcte'] ? 1 : 0,
                $indexChoix + 1,
            ]);
        }
    }

    $pdo->commit();

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Quiz créé avec succès.',
        'id_quiz' => $quizId,
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    error_log('Erreur création quiz : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur, veuillez réessayer.']);
}
