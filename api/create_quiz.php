<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/quiz_validation.php';
require_once __DIR__ . '/../algo/accessibilite.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// Seuls les rôles école et entreprise créent des quiz.
$user = requireRole(['ecole', 'entreprise']);

// La création modifie la base : seule la méthode POST est acceptée.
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

// On prépare les informations du créateur et le type de quiz selon son rôle.
$userId = (int) $user['id_utilisateur'];
$estEcole = $user['role'] === 'ecole';
// École : quiz noté. Entreprise : questionnaire de satisfaction (non noté).
$typeQuiz = $estEcole ? 'note' : 'sondage';

// Validation des données : titre, dates, questions, réponses et options.
try {
    $quiz = validerQuiz($data, $estEcole);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

try {
    // On ouvre une transaction pour créer tout le quiz d'un seul coup.
    $pdo = getDatabase();
    $pdo->beginTransaction();

    // Code d'accès unique, 32 octets en hexadécimal.
    $codeAcces = bin2hex(random_bytes(32));

    // On enregistre le quiz avec le statut brouillon, puis on récupère son identifiant.
    $insertQuiz = $pdo->prepare(
        'INSERT INTO quiz (id_createur, titre, description, type, statut, visibilite, code_acces, tentatives_max, sans_code, date_ouverture, date_fermeture, mode_correction, points_negatifs)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertQuiz->execute([
        $userId,
        $quiz['titre'],
        $quiz['description'],
        $typeQuiz,
        'brouillon',
        'non_repertorie',
        $codeAcces,
        $quiz['tentatives_max'],
        $quiz['sans_code'],
        $quiz['date_ouverture'],
        $quiz['date_fermeture'],
        $quiz['mode_correction'],
        $quiz['points_negatifs'],
    ]);
    $quizId = (int) $pdo->lastInsertId();

    // Préparation des requêtes pour ajouter les questions et leurs réponses.
    $insertQuestion = $pdo->prepare(
        'INSERT INTO questions (id_quiz, enonce, type, points, penalite, ordre) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertChoix = $pdo->prepare(
        'INSERT INTO choix_reponses (id_question, texte, est_correct, ordre) VALUES (?, ?, ?, ?)'
    );

    // Chaque question est enregistrée, puis chacune de ses réponses avec son ordre.
    foreach ($quiz['questions'] as $indexQuestion => $question) {
        $insertQuestion->execute([
            $quizId,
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

    // Tout est enregistré : on valide la transaction et on met à jour les statuts.
    $pdo->commit();

    sync_statuts_quiz($pdo);

    // Réponse de succès avec l'identifiant du quiz créé.
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Quiz créé avec succès.',
        'id_quiz' => $quizId,
    ]);

// En cas d'erreur SQL, on annule toute la création pour éviter un quiz incomplet.
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // On journalise l'erreur côté serveur et on renvoie un message générique.
    http_response_code(500);
    error_log('Erreur création quiz : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur, veuillez réessayer.']);
}
