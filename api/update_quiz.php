<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/quiz_validation.php';
require_once __DIR__ . '/../algo/accessibilite.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// Seuls les rôles école et entreprise modifient leurs quiz.
$user = requireRole(['ecole', 'entreprise']);

// La modification envoie des données : seule la méthode POST est acceptée.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// Lecture des données envoyées, en formulaire ou en JSON.
$data = $_POST;

if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $decoded = json_decode(file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

// On récupère le quiz à modifier et le rôle du créateur (école ou entreprise).
$userId = (int) $user['id_utilisateur'];
$idQuiz = (int) ($data['id_quiz'] ?? 0);
$estEcole = $user['role'] === 'ecole';

// Identifiant absent ou invalide.
if ($idQuiz <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Quiz invalide.']);
    exit;
}

// Validation du contenu du quiz avant toute modification en base.
try {
    $quiz = validerQuiz($data, $estEcole);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

// La modification se fait dans une transaction : tout réussit ou tout est annulé.
try {
    $pdo = getDatabase();
    $pdo->beginTransaction();

    // Vérifie le propriétaire et verrouille la ligne du quiz.
    $check = $pdo->prepare(
        'SELECT statut FROM quiz WHERE id_quiz = ? AND id_createur = ? FOR UPDATE'
    );
    $check->execute([$idQuiz, $userId]);
    $quizRow = $check->fetch();

    // Quiz inexistant ou appartenant à quelqu'un d'autre.
    if (!$quizRow) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Quiz introuvable.']);
        exit;
    }

    // Un quiz terminé ne peut plus être modifié.
    if ($quizRow['statut'] === 'termine') {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Un quiz terminé ne peut plus être modifié.']);
        exit;
    }

    // Un quiz qui a déjà des participations ne peut plus être modifié.
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM participations WHERE id_quiz = ?');
    $countStmt->execute([$idQuiz]);
    if ((int) $countStmt->fetchColumn() > 0) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Ce quiz a déjà des participations et ne peut plus être modifié.']);
        exit;
    }

    // Mise à jour des informations générales du quiz.
    $updateQuiz = $pdo->prepare(
        'UPDATE quiz SET titre = ?, description = ?, tentatives_max = ?, sans_code = ?, date_ouverture = ?, date_fermeture = ?, mode_correction = ?, points_negatifs = ?
         WHERE id_quiz = ? AND id_createur = ?'
    );
    $updateQuiz->execute([
        $quiz['titre'],
        $quiz['description'],
        $quiz['tentatives_max'],
        $quiz['sans_code'],
        $quiz['date_ouverture'],
        $quiz['date_fermeture'],
        $quiz['mode_correction'],
        $quiz['points_negatifs'],
        $idQuiz,
        $userId,
    ]);

    // Remplace les questions et réponses existantes.
    $deleteChoix = $pdo->prepare(
        'DELETE cr FROM choix_reponses cr
         JOIN questions q ON cr.id_question = q.id_question
         WHERE q.id_quiz = ?'
    );
    $deleteChoix->execute([$idQuiz]);

    $deleteQuestions = $pdo->prepare('DELETE FROM questions WHERE id_quiz = ?');
    $deleteQuestions->execute([$idQuiz]);

    $insertQuestion = $pdo->prepare(
        'INSERT INTO questions (id_quiz, enonce, type, points, penalite, ordre) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertChoix = $pdo->prepare(
        'INSERT INTO choix_reponses (id_question, texte, est_correct, ordre) VALUES (?, ?, ?, ?)'
    );

    // On réinsère les questions et leurs réponses dans l'ordre.
    foreach ($quiz['questions'] as $indexQuestion => $question) {
        $insertQuestion->execute([
            $idQuiz,
            $question['enonce'],
            $question['type'],
            $question['points'],
            $question['penalite'],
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

    // Tout est enregistré : on valide puis on remet les statuts à jour selon les dates.
    $pdo->commit();

    sync_statuts_quiz($pdo);

    // On confirme la modification au navigateur.
    echo json_encode([
        'success' => true,
        'message' => 'Quiz modifié avec succès.',
        'id_quiz' => $idQuiz,
    ]);
// Erreur de base de données : on annule la modification et on journalise l'erreur.
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    error_log('Erreur update_quiz.php : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur, veuillez réessayer.']);
}
