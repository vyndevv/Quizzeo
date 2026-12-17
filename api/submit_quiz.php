<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../algo/accessibilite.php';

header('Content-Type: application/json; charset=utf-8');

// L'administrateur ne répond pas aux quiz.
$user = requireRole(['utilisateur', 'ecole', 'entreprise']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = $_POST;
}

$userId = (int) $user['id_utilisateur'];
$idQuiz = (int) ($data['id_quiz'] ?? 0);
$answers = $data['answers'] ?? [];
$reponsesLibres = $data['reponses_libres'] ?? [];

if (!is_array($reponsesLibres)) {
    $reponsesLibres = [];
}

if ($idQuiz <= 0 || !is_array($answers)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Requête invalide.']);
    exit;
}

try {
    $pdo = getDatabase();
    sync_statuts_quiz($pdo);
    $pdo->beginTransaction();

    // Verrouille le quiz et vérifie qu'il est toujours jouable.
    $stmt = $pdo->prepare(
        "SELECT id_quiz, titre, type, statut, actif, tentatives_max
         FROM quiz
         WHERE id_quiz = ?
         FOR UPDATE"
    );
    $stmt->execute([$idQuiz]);
    $quiz = $stmt->fetch();

    if (!$quiz || $quiz['statut'] !== 'lance' || (int) $quiz['actif'] !== 1) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => "Ce quiz n'est plus disponible."]);
        exit;
    }

    // Accès autorisé : dates d'ouverture/fermeture et nombre de tentatives.
    $acces = accessibilite_sql($pdo, $userId, $idQuiz);
    if ($acces !== 'OK') {
        $pdo->rollBack();
        http_response_code(403);
        if ($acces === 'Limite de tentatives atteinte') {
            $tentativesMax = $quiz['tentatives_max'];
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

    // Compteur des tentatives pour numéroter celle en cours.
    $stmtTentatives = $pdo->prepare(
        'SELECT COUNT(*) FROM participations WHERE id_utilisateur = ? AND id_quiz = ?'
    );
    $stmtTentatives->execute([$userId, $idQuiz]);
    $nbTentatives = (int) $stmtTentatives->fetchColumn();
    $tentativesMax = $quiz['tentatives_max'];

    $numeroTentative = $nbTentatives + 1;
    $peutRejouer = $tentativesMax === null || $numeroTentative < (int) $tentativesMax;

    // Questions et choix du quiz.
    $stmtQuestions = $pdo->prepare(
        'SELECT id_question, enonce, type, points
         FROM questions
         WHERE id_quiz = ?
         ORDER BY ordre ASC'
    );
    $stmtQuestions->execute([$idQuiz]);
    $questions = $stmtQuestions->fetchAll();

    if (count($questions) === 0) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ce quiz ne contient aucune question.']);
        exit;
    }

    $stmtChoix = $pdo->prepare(
        'SELECT id_choix, id_question, est_correct
         FROM choix_reponses
         WHERE id_question IN (
             SELECT id_question FROM questions WHERE id_quiz = ?
         )
         ORDER BY ordre ASC'
    );
    $stmtChoix->execute([$idQuiz]);

    $choixParQuestion = [];
    $idChoixValides = [];
    foreach ($stmtChoix->fetchAll() as $choix) {
        $idQuestion = (int) $choix['id_question'];
        $idChoix = (int) $choix['id_choix'];
        $choixParQuestion[$idQuestion][] = [
            'id_choix' => $idChoix,
            'est_correct' => (int) $choix['est_correct'] === 1,
        ];
        $idChoixValides[$idChoix] = $idQuestion;
    }

    // Crée la participation (terminée immédiatement, correction immédiate).
    $stmtParticipation = $pdo->prepare(
        "INSERT INTO participations (id_utilisateur, id_quiz, numero_tentative, date_fin, statut)
         VALUES (?, ?, ?, NOW(), 'corrige')"
    );
    $stmtParticipation->execute([$userId, $idQuiz, $numeroTentative]);
    $idParticipation = (int) $pdo->lastInsertId();

    $stmtReponse = $pdo->prepare(
        'INSERT INTO reponses_utilisateurs (id_participation, id_question, id_quiz, reponse_libre, points_obtenus)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmtSelection = $pdo->prepare(
        'INSERT INTO reponses_selectionnees (id_reponse, id_choix, id_question)
         VALUES (?, ?, ?)'
    );

    $score = 0.0;
    $totalPoints = 0.0;
    $correction = [];

    foreach ($questions as $question) {
        $idQuestion = (int) $question['id_question'];
        $typeQuestion = $question['type'];
        $points = (float) $question['points'];
        $totalPoints += $points;

        // Question à réponse libre : le texte saisi est enregistré, sans note.
        if ($typeQuestion === 'libre') {
            $texteLibre = trim((string) ($reponsesLibres[$idQuestion] ?? ''));
            $reponseLibre = $texteLibre !== '' ? $texteLibre : null;

            $stmtReponse->execute([$idParticipation, $idQuestion, $idQuiz, $reponseLibre, 0.0]);

            $correction[] = [
                'id_question' => $idQuestion,
                'type_question' => 'libre',
                'id_choix_selectionne' => 0,
                'id_choix_correct' => 0,
                'est_correct' => false,
                'points_obtenus' => 0.0,
                'points' => $points,
            ];
            continue;
        }

        // Réponse envoyée : un identifiant de choix appartenant bien à cette question.
        $choixChoisi = isset($answers[$idQuestion]) ? (int) $answers[$idQuestion] : 0;
        if ($choixChoisi <= 0 || ($idChoixValides[$choixChoisi] ?? 0) !== $idQuestion) {
            $choixChoisi = 0;
        }

        $estCorrect = false;
        if ($choixChoisi > 0) {
            foreach ($choixParQuestion[$idQuestion] ?? [] as $choix) {
                if ($choix['id_choix'] === $choixChoisi && $choix['est_correct']) {
                    $estCorrect = true;
                    break;
                }
            }
        }

        $pointsObtenus = $estCorrect ? $points : 0.0;
        $score += $pointsObtenus;

        $stmtReponse->execute([$idParticipation, $idQuestion, $idQuiz, null, $pointsObtenus]);
        $idReponse = (int) $pdo->lastInsertId();

        if ($choixChoisi > 0) {
            $stmtSelection->execute([$idReponse, $choixChoisi, $idQuestion]);
        }

        $bonneReponse = 0;
        foreach ($choixParQuestion[$idQuestion] ?? [] as $choix) {
            if ($choix['est_correct']) {
                $bonneReponse = $choix['id_choix'];
                break;
            }
        }

        $correction[] = [
            'id_question' => $idQuestion,
            'type_question' => 'choix_unique',
            'id_choix_selectionne' => $choixChoisi,
            'id_choix_correct' => $bonneReponse,
            'est_correct' => $estCorrect,
            'points_obtenus' => $pointsObtenus,
            'points' => $points,
        ];
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'quiz_type' => $quiz['type'],
        'id_participation' => $idParticipation,
        'numero_tentative' => $numeroTentative,
        'score' => $score,
        'total_points' => $totalPoints,
        'peut_rejouer' => $peutRejouer,
        'correction' => $correction,
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur submit_quiz.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de valider vos réponses.']);
}
