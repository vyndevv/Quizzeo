<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../algo/notation.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// Le participant (ou tout utilisateur connecté pour ses propres tentatives) consulte sa correction.
$user = requireActiveUser();

// La correction se consulte avec la méthode GET.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// On récupère l'identifiant de la participation à afficher.
$userId = (int) $user['id_utilisateur'];
$idParticipation = (int) ($_GET['id_participation'] ?? 0);

if ($idParticipation <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Participation invalide.']);
    exit;
}

// On charge la participation, mais seulement si elle appartient à l'utilisateur connecté.
try {
    $pdo = getDatabase();

    $stmt = $pdo->prepare(
        'SELECT p.id_participation, p.id_utilisateur, p.id_quiz, p.numero_tentative,
                p.date_fin, p.statut,
                q.titre, q.type, q.mode_correction, q.points_negatifs
         FROM participations p
         JOIN quiz q ON q.id_quiz = p.id_quiz
         WHERE p.id_participation = ? AND p.id_utilisateur = ?'
    );
    $stmt->execute([$idParticipation, $userId]);
    $participation = $stmt->fetch();

    // Participation inexistante ou appartenant à quelqu'un d'autre.
    if (!$participation) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Participation introuvable.']);
        exit;
    }

    $idQuiz = (int) $participation['id_quiz'];

    // Questions du quiz avec le barème.
    $stmt = $pdo->prepare(
        'SELECT id_question, enonce, type, points, penalite, ordre
         FROM questions
         WHERE id_quiz = ?
         ORDER BY ordre ASC'
    );
    $stmt->execute([$idQuiz]);
    $questionsRows = $stmt->fetchAll();

    // Choix de réponses.
    $stmt = $pdo->prepare(
        'SELECT c.id_choix, c.id_question, c.texte, c.est_correct, c.ordre
         FROM choix_reponses c
         JOIN questions qu ON qu.id_question = c.id_question
         WHERE qu.id_quiz = ?
         ORDER BY c.id_question ASC, c.ordre ASC'
    );
    $stmt->execute([$idQuiz]);
    $choixParQuestion = [];
    foreach ($stmt->fetchAll() as $row) {
        $choixParQuestion[(int) $row['id_question']][] = $row;
    }

    // Réponses du participant.
    $stmt = $pdo->prepare(
        'SELECT r.id_reponse, r.id_question, r.reponse_libre, r.points_obtenus
         FROM reponses_utilisateurs r
         WHERE r.id_participation = ?'
    );
    $stmt->execute([$idParticipation]);
    $reponsesParQuestion = [];
    $idReponses = [];
    foreach ($stmt->fetchAll() as $row) {
        $idQuestion = (int) $row['id_question'];
        $reponsesParQuestion[$idQuestion] = $row;
        $idReponses[(int) $row['id_reponse']] = $idQuestion;
    }

    // Choix sélectionnés par le participant.
    $selectionsParQuestion = [];
    if (count($idReponses) > 0) {
        $ids = implode(',', array_map('intval', array_keys($idReponses)));
        $stmt = $pdo->query(
            'SELECT id_reponse, id_choix FROM reponses_selectionnees WHERE id_reponse IN (' . $ids . ')'
        );
        foreach ($stmt->fetchAll() as $row) {
            $idQuestion = $idReponses[(int) $row['id_reponse']] ?? 0;
            if ($idQuestion > 0) {
                $selectionsParQuestion[$idQuestion][] = (int) $row['id_choix'];
            }
        }
    }

    // On assemble le détail de chaque question avec les choix et la réponse du participant.
    $questions = [];
    $scores = [];
    $score = 0.0;
    $totalPoints = 0.0;

    foreach ($questionsRows as $qRow) {
        $idQuestion = (int) $qRow['id_question'];
        $points = (float) $qRow['points'];
        $totalPoints += $points;

        $reponse = $reponsesParQuestion[$idQuestion] ?? null;
        $pointsObtenus = $reponse && $reponse['points_obtenus'] !== null
            ? (float) $reponse['points_obtenus']
            : null;
        if ($pointsObtenus !== null) {
            $scores[] = $pointsObtenus;
            $score += $pointsObtenus;
        }

        $selectionnes = $selectionsParQuestion[$idQuestion] ?? [];
        $choixListe = [];
        foreach ($choixParQuestion[$idQuestion] ?? [] as $cRow) {
            $idChoix = (int) $cRow['id_choix'];
            $choixListe[] = [
                'id_choix' => $idChoix,
                'texte' => $cRow['texte'],
                'est_correct' => (int) $cRow['est_correct'] === 1,
                'selectionne' => in_array($idChoix, $selectionnes, true),
            ];
        }

        $estCorrect = $participation['type'] === 'note'
            && $pointsObtenus !== null
            && $points > 0
            && round($pointsObtenus, 2) >= round($points, 2);

        $questions[] = [
            'id_question' => $idQuestion,
            'enonce' => $qRow['enonce'],
            'type' => $qRow['type'],
            'points' => $points,
            'penalite' => (float) $qRow['penalite'],
            'points_obtenus' => $pointsObtenus,
            'est_correct' => $estCorrect,
            'reponse_libre' => $reponse ? $reponse['reponse_libre'] : null,
            'choix' => $choixListe,
        ];
    }

    // Note finale sur 20 avec l'algorithme de notation.
    $noteSur20 = null;
    if ($participation['type'] === 'note' && $participation['statut'] === 'corrige') {
        try {
            $noteSur20 = notation($scores, $totalPoints);
        } catch (InvalidArgumentException $e) {
            $noteSur20 = null;
        }
    }

    // On renvoie le quiz, le score, la note sur 20 et le détail des questions.
    echo json_encode([
        'success' => true,
        'participation' => [
            'id_participation' => (int) $participation['id_participation'],
            'id_quiz' => $idQuiz,
            'numero_tentative' => (int) $participation['numero_tentative'],
            'date_fin' => $participation['date_fin'],
            'statut' => $participation['statut'],
        ],
        'quiz' => [
            'id_quiz' => $idQuiz,
            'titre' => $participation['titre'],
            'type' => $participation['type'],
            'mode_correction' => $participation['mode_correction'],
            'points_negatifs' => (int) $participation['points_negatifs'] === 1,
        ],
        'score' => round($score, 2),
        'total_points' => round($totalPoints, 2),
        'note_sur_20' => $noteSur20,
        'questions' => $questions,
    ]);
// Erreur de base de données : on journalise le détail et on renvoie un message générique.
} catch (PDOException $e) {
    error_log('Erreur participation_result.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de charger la correction.']);
}
