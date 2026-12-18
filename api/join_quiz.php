<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/quiz_code.php';
require_once __DIR__ . '/../algo/accessibilite.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// L'administrateur ne répond pas aux quiz.
$user = requireRole(['utilisateur', 'ecole', 'entreprise']);

// Lecture des données envoyées, en formulaire ou en JSON (le code peut aussi venir de l'URL).
$data = $_POST;

if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $decoded = json_decode(file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

// On récupère le code et on vérifie qu'il contient bien 6 chiffres.
$code = trim((string) ($_GET['code'] ?? $data['code'] ?? ''));

if (!preg_match('/^\d{6}$/', $code)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Entrez un code à 6 chiffres.']);
    exit;
}

// Recherche du quiz correspondant au code parmi les quiz publiés et actifs.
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

    // Le code à 6 chiffres est calculé à partir du code d'accès de chaque quiz.
    $quizTrouve = null;
    foreach ($stmt->fetchAll() as $row) {
        if (quizCodeFromAccess($row['code_acces']) === $code) {
            $quizTrouve = $row;
            break;
        }
    }

    // Aucun quiz ne correspond au code saisi.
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

    // On charge les questions du quiz, dans l'ordre prévu par le créateur.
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

    // On charge ensuite les choix de réponses de toutes les questions en une requête.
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

    // On renvoie le quiz et ses questions pour afficher le formulaire de réponse.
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
// Erreur de base de données : on journalise le détail et on renvoie un message générique.
} catch (PDOException $e) {
    error_log('Erreur join_quiz.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de rejoindre le quiz.']);
}
