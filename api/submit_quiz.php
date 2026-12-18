<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../algo/accessibilite.php';
require_once __DIR__ . '/../algo/correction.php';
require_once __DIR__ . '/../algo/notation.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// L'administrateur ne répond pas aux quiz.
$user = requireRole(['utilisateur', 'ecole', 'entreprise']);

// L'envoi des réponses se fait avec la méthode POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// Lecture des réponses envoyées en JSON, ou à défaut en formulaire.
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = $_POST;
}

// On récupère le quiz, les réponses aux QCM et les réponses libres.
$userId = (int) $user['id_utilisateur'];
$idQuiz = (int) ($data['id_quiz'] ?? 0);
$answers = $data['answers'] ?? [];
$reponsesLibres = $data['reponses_libres'] ?? [];

if (!is_array($reponsesLibres)) {
    $reponsesLibres = [];
}

// Demande incomplète ou mal formée.
if ($idQuiz <= 0 || !is_array($answers)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Requête invalide.']);
    exit;
}

// Tout l'envoi se fait dans une transaction : tout est enregistré ou rien ne l'est.
try {
    $pdo = getDatabase();
    sync_statuts_quiz($pdo);
    $pdo->beginTransaction();

    // Verrouille le quiz et vérifie qu'il est toujours jouable.
    $stmt = $pdo->prepare(
        "SELECT id_quiz, titre, type, statut, actif, tentatives_max, mode_correction, points_negatifs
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
        'SELECT id_question, enonce, type, points, penalite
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

    // Paramètres utilisés pour corriger le quiz.
$estQuizNote = $quiz['type'] === 'note';
    $modeCorrection = $quiz['mode_correction'] ?: 'strict';
    $pointsNegatifs = (int) $quiz['points_negatifs'] === 1;

    // Crée la participation (correction immédiate pour les QCM).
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

    // On prépare les requêtes et on parcourt chaque question pour enregistrer la réponse et calculer les points.
    $score = 0.0;
    $totalPoints = 0.0;
    $scoresQuestions = [];
    $correction = [];

    foreach ($questions as $question) {
        $idQuestion = (int) $question['id_question'];
        $typeQuestion = $question['type'];
        $points = (float) $question['points'];
        $penalite = (float) $question['penalite'];
        $totalPoints += $points;

        // Question à réponse libre : le texte saisi est enregistré, sans note.
        if ($typeQuestion === 'libre') {
            $texteLibre = trim((string) ($reponsesLibres[$idQuestion] ?? ''));
            $reponseLibre = $texteLibre !== '' ? $texteLibre : null;

            $stmtReponse->execute([$idParticipation, $idQuestion, $idQuiz, $reponseLibre, 0.0]);
            $scoresQuestions[] = 0.0;

            $correction[] = [
                'id_question' => $idQuestion,
                'type_question' => 'libre',
                'id_choix_selectionne' => 0,
                'id_choix_selectionnes' => [],
                'id_choix_correct' => 0,
                'est_correct' => false,
                'points_obtenus' => 0.0,
                'points' => $points,
            ];
            continue;
        }

        // Réponses envoyées : on ne garde que des choix appartenant à la question.
        $brut = $answers[$idQuestion] ?? [];
        if (!is_array($brut)) {
            $brut = $brut === null || $brut === '' ? [] : [$brut];
        }

        $choix = [];
        foreach ($brut as $valeur) {
            $idChoix = (int) $valeur;
            if ($idChoix > 0 && ($idChoixValides[$idChoix] ?? 0) === $idQuestion && !in_array($idChoix, $choix, true)) {
                $choix[] = $idChoix;
            }
        }

        $valides = [];
        $bonnes = [];
        foreach ($choixParQuestion[$idQuestion] ?? [] as $option) {
            $valides[] = $option['id_choix'];
            if ($option['est_correct']) {
                $bonnes[] = $option['id_choix'];
            }
        }

        if ($typeQuestion === 'choix_unique' && count($choix) > 1) {
            $choix = [$choix[0]];
        }

        // Calcul des points avec l'algorithme de correction.
        if ($estQuizNote && count($bonnes) > 0) {
            $pointsObtenus = correction(
                $bonnes,
                $choix,
                $valides,
                $points,
                $penalite,
                $modeCorrection,
                $pointsNegatifs
            );
        } else {
            $pointsObtenus = 0.0;
        }

        $pointsObtenus = round((float) $pointsObtenus, 2);
        $estCorrect = $estQuizNote && count($bonnes) > 0 && $points > 0 && $pointsObtenus >= $points;
        $score += $pointsObtenus;
        $scoresQuestions[] = $pointsObtenus;

        $stmtReponse->execute([$idParticipation, $idQuestion, $idQuiz, null, $pointsObtenus]);
        $idReponse = (int) $pdo->lastInsertId();

        foreach ($choix as $idChoix) {
            $stmtSelection->execute([$idReponse, $idChoix, $idQuestion]);
        }

        $bonneReponse = $bonnes[0] ?? 0;

        $correction[] = [
            'id_question' => $idQuestion,
            'type_question' => $typeQuestion,
            'id_choix_selectionne' => $choix[0] ?? 0,
            'id_choix_selectionnes' => $choix,
            'id_choix_correct' => $bonneReponse,
            'id_choix_corrects' => $bonnes,
            'est_correct' => $estCorrect,
            'points_obtenus' => $pointsObtenus,
            'points' => $points,
        ];
    }

    // Note finale sur 20 avec l'algorithme de notation.
    $noteSur20 = null;
    if ($estQuizNote) {
        try {
            $noteSur20 = notation($scoresQuestions, $totalPoints);
        } catch (InvalidArgumentException $e) {
            $noteSur20 = null;
        }
    }

    // Tout est enregistré : on valide la transaction.
    $pdo->commit();

    // On renvoie le score, la note sur 20 et la correction détaillée.
    echo json_encode([
        'success' => true,
        'quiz_type' => $quiz['type'],
        'id_participation' => $idParticipation,
        'numero_tentative' => $numeroTentative,
        'score' => round($score, 2),
        'total_points' => round($totalPoints, 2),
        'note_sur_20' => $noteSur20,
        'peut_rejouer' => $peutRejouer,
        'correction' => $correction,
    ]);
// Erreur SQL : on annule l'envoi et on journalise l'erreur.
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur submit_quiz.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de valider vos réponses.']);
// Autre erreur, par exemple pendant la correction : on annule tout.
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur submit_quiz.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de corriger vos réponses.']);
}
