<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../algo/accessibilite.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// Seuls les rôles école et entreprise modifient leurs quiz.
$user = requireRole(['ecole', 'entreprise']);

// Le quiz à modifier se lit avec la méthode GET.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// On récupère l'identifiant du quiz à modifier.
$userId = (int) $user['id_utilisateur'];
$idQuiz = (int) ($_GET['id_quiz'] ?? 0);

// Identifiant absent ou invalide.
if ($idQuiz <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Quiz invalide.']);
    exit;
}

try {
    $pdo = getDatabase();
    sync_statuts_quiz($pdo);

    // Le quiz doit appartenir à l'utilisateur connecté.
    // On met d'abord les statuts à jour selon les dates.
    $stmt = $pdo->prepare(
        'SELECT id_quiz, titre, description, type, statut, tentatives_max, sans_code, date_ouverture, date_fermeture, mode_correction, points_negatifs
         FROM quiz
         WHERE id_quiz = ? AND id_createur = ?'
    );
    $stmt->execute([$idQuiz, $userId]);
    $quizRow = $stmt->fetch();

    if (!$quizRow) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Quiz introuvable.']);
        exit;
    }

    // Un quiz ne se modifie pas s'il est terminé ou s'il a déjà des participations.
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM participations WHERE id_quiz = ?');
    $countStmt->execute([$idQuiz]);
    $nbParticipations = (int) $countStmt->fetchColumn();

    $editable = $quizRow['statut'] !== 'termine' && $nbParticipations === 0;

    // On charge les questions puis leurs propositions de réponse.
    $questions = [];
    $qStmt = $pdo->prepare(
        'SELECT id_question, enonce, type, points, penalite
         FROM questions
         WHERE id_quiz = ?
         ORDER BY ordre ASC'
    );
    $qStmt->execute([$idQuiz]);

    $cStmt = $pdo->prepare(
        'SELECT texte, est_correct
         FROM choix_reponses
         WHERE id_question = ?
         ORDER BY ordre ASC'
    );

    foreach ($qStmt->fetchAll() as $qRow) {
        $cStmt->execute([$qRow['id_question']]);
        $propositions = [];
        foreach ($cStmt->fetchAll() as $cRow) {
            $propositions[] = [
                'texte' => $cRow['texte'],
                'correcte' => (int) $cRow['est_correct'] === 1,
            ];
        }

        $questions[] = [
            'id_question' => (int) $qRow['id_question'],
            'enonce' => $qRow['enonce'],
            'type' => $qRow['type'],
            'points' => (float) $qRow['points'],
            'penalite' => (float) $qRow['penalite'],
            'propositions' => $propositions,
        ];
    }

    // On renvoie le quiz, ses questions et l'indication s'il peut encore être modifié.
    echo json_encode([
        'success' => true,
        'editable' => $editable,
        'message' => $editable ? null : 'Ce quiz ne peut plus être modifié (terminé ou déjà des participations).',
        'quiz' => [
            'id_quiz' => (int) $quizRow['id_quiz'],
            'titre' => $quizRow['titre'],
            'description' => $quizRow['description'] ?? '',
            'type' => $quizRow['type'],
            'statut' => $quizRow['statut'],
            'tentatives_max' => (int) $quizRow['tentatives_max'],
            'date_ouverture' => $quizRow['date_ouverture'],
            'date_fermeture' => $quizRow['date_fermeture'],
            'sans_code' => (int) $quizRow['sans_code'] === 1,
            'mode_correction' => $quizRow['mode_correction'],
            'points_negatifs' => (int) $quizRow['points_negatifs'] === 1,
            'questions' => $questions,
        ],
    ]);
// Erreur de base de données : on journalise le détail et on renvoie un message générique.
} catch (PDOException $e) {
    error_log('Erreur quiz_edit.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de charger le quiz.']);
}
