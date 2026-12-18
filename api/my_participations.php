<?php

require_once __DIR__ . '/config.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// Seul un utilisateur connecté et actif peut voir ses participations.
$user = requireActiveUser();

// La lecture des participations se fait avec la méthode GET.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$userId = (int) $user['id_utilisateur'];

// On récupère les quiz rejoints par l'utilisateur, avec leur score et leur note sur 20.
try {
    $pdo = getDatabase();
    $stmt = $pdo->prepare(
        "SELECT p.id_participation, p.numero_tentative, p.date_fin, p.statut,
                q.id_quiz, q.titre, q.type,
                COALESCE(r.score, 0) AS score_brut,
                b.total_points,
                CASE WHEN q.type = 'note'
                     THEN ROUND(20 * GREATEST(0, COALESCE(r.score, 0)) / NULLIF(b.total_points, 0), 2)
                     ELSE NULL END AS note_sur_20
         FROM participations p
         JOIN quiz q ON q.id_quiz = p.id_quiz
         LEFT JOIN (
             SELECT id_participation, SUM(points_obtenus) AS score
             FROM reponses_utilisateurs
             GROUP BY id_participation
         ) r ON r.id_participation = p.id_participation
         LEFT JOIN (
             SELECT id_quiz, SUM(points) AS total_points
             FROM questions
             GROUP BY id_quiz
         ) b ON b.id_quiz = p.id_quiz
         WHERE p.id_utilisateur = ? AND p.statut IN ('soumis', 'corrige')
         ORDER BY p.date_fin DESC, p.id_participation DESC"
    );
    $stmt->execute([$userId]);

    // Mise en forme des résultats pour le navigateur.
    $participations = [];
    foreach ($stmt->fetchAll() as $row) {
        $participations[] = [
            'id_participation' => (int) $row['id_participation'],
            'id_quiz' => (int) $row['id_quiz'],
            'titre' => $row['titre'],
            'type' => $row['type'],
            'numero_tentative' => (int) $row['numero_tentative'],
            'date_fin' => $row['date_fin'],
            'statut' => $row['statut'],
            'score' => (float) $row['score_brut'],
            'total_points' => $row['total_points'] !== null ? (float) $row['total_points'] : null,
            'note_sur_20' => $row['note_sur_20'] !== null ? (float) $row['note_sur_20'] : null,
        ];
    }

    // On renvoie la liste des participations.
    echo json_encode(['success' => true, 'participations' => $participations]);
// Erreur de base de données : on journalise le détail et on renvoie un message générique.
} catch (PDOException $e) {
    error_log('Erreur my_participations.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de charger vos participations.']);
}
