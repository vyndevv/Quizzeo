<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

// Seuls les rôles école et entreprise créent des quiz.
$user = requireRole(['ecole', 'entreprise']);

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

$userId = (int) $user['id_utilisateur'];
$estEcole = $user['role'] === 'ecole';
// École : quiz noté. Entreprise : questionnaire de satisfaction (non noté).
$typeQuiz = $estEcole ? 'note' : 'sondage';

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
    $typeQuestion = 'choix_unique';
    $points = 0.0;
    $choixValides = [];

    if ($enonce === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Chaque question doit avoir un intitulé.']);
        exit;
    }

    if ($estEcole) {
        // École : QCM noté avec des points et une seule bonne réponse.
        $pointsBruts = $question['points'] ?? null;
        if (!is_numeric($pointsBruts) || (float) $pointsBruts < 0.5 || (float) $pointsBruts > 100) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Chaque question doit avoir un nombre de points entre 0,5 et 100.']);
            exit;
        }
        $points = round((float) $pointsBruts, 2);

        if (!is_array($propositions) || count($propositions) < 2 || count($propositions) > 6) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Chaque question doit avoir entre 2 et 6 réponses.']);
            exit;
        }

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
    } else {
        // Entreprise : QCM de satisfaction (sans bonne réponse) ou réponse libre.
        $typeQuestion = (string) ($question['type'] ?? 'choix_unique');
        if (!in_array($typeQuestion, ['choix_unique', 'libre'], true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Type de question invalide.']);
            exit;
        }

        if ($typeQuestion === 'choix_unique') {
            if (!is_array($propositions) || count($propositions) < 2 || count($propositions) > 6) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Chaque question QCM doit avoir entre 2 et 6 réponses.']);
                exit;
            }

            foreach ($propositions as $proposition) {
                $texte = trim((string) ($proposition['texte'] ?? ''));
                if ($texte === '') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Toutes les réponses doivent être remplies.']);
                    exit;
                }
                $choixValides[] = ['texte' => $texte, 'correcte' => false];
            }
        }
    }

    $questionsValidees[] = [
        'enonce' => $enonce,
        'type' => $typeQuestion,
        'points' => $points,
        'choix' => $choixValides,
    ];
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
        $typeQuiz,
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
            $question['type'],
            $question['points'],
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
