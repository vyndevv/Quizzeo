<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/quiz_code.php';
require_once __DIR__ . '/../algo/accessibilite.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// Seuls les rôles école et entreprise ont des quiz.
$user = requireRole(['ecole', 'entreprise']);

// La liste des quiz se lit avec la méthode GET.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$userId = (int) $user['id_utilisateur'];

// Met à jour les statuts selon les dates, puis charge les quiz du créateur.
try {
    $pdo = getDatabase();
    sync_statuts_quiz($pdo);
    $stmt = $pdo->prepare(
        'SELECT q.id_quiz, q.titre, q.description, q.type, q.statut, q.actif, q.visibilite, q.code_acces,
                q.sans_code, q.date_creation,
                (SELECT COUNT(*) FROM questions qs WHERE qs.id_quiz = q.id_quiz) AS nb_questions,
                (SELECT COUNT(*) FROM participations p
                  WHERE p.id_quiz = q.id_quiz AND p.statut IN (\'soumis\', \'corrige\')) AS nb_reponses,
                (SELECT COUNT(DISTINCT p.id_utilisateur) FROM participations p
                  WHERE p.id_quiz = q.id_quiz AND p.statut IN (\'soumis\', \'corrige\')) AS nb_participants
         FROM quiz q
         WHERE q.id_createur = ?
         ORDER BY q.date_creation DESC'
    );
    $stmt->execute([$userId]);
    // Mise en forme des quiz avec le nombre de questions, de réponses et de participants.
    $quizzes = [];

    foreach ($stmt->fetchAll() as $row) {
        $quizzes[] = [
            'id_quiz' => (int) $row['id_quiz'],
            'titre' => $row['titre'],
            'description' => $row['description'],
            'type' => $row['type'],
            'statut' => $row['statut'],
            'actif' => (int) $row['actif'] === 1,
            'visibilite' => $row['visibilite'],
            'date_creation' => $row['date_creation'],
            'nb_questions' => (int) $row['nb_questions'],
            'nb_reponses' => (int) $row['nb_reponses'],
            'nb_participants' => (int) $row['nb_participants'],
            'sans_code' => (int) $row['sans_code'] === 1,
            // Le code à 6 chiffres n'est affiché que pour un quiz publié.
            'code' => $row['statut'] === 'lance' ? quizCodeFromAccess($row['code_acces']) : null,
        ];
    }

    // On renvoie la liste des quiz au navigateur.
    echo json_encode(['success' => true, 'quizzes' => $quizzes]);
// Erreur de base de données : on journalise le détail et on renvoie un message générique.
} catch (PDOException $e) {
    error_log('Erreur my_quizzes.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de charger vos quiz.']);
}
