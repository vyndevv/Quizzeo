<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../algo/accessibilite.php';
require_once __DIR__ . '/../algo/classement.php';
require_once __DIR__ . '/../algo/statistiques.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// Seuls les rôles école et entreprise consultent les résultats de leurs quiz.
$user = requireRole(['ecole', 'entreprise']);

// Les résultats se consultent avec la méthode GET.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// On récupère l'identifiant du quiz dans l'URL.
$idQuiz = (int) ($_GET['id_quiz'] ?? 0);
if ($idQuiz <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Quiz invalide.']);
    exit;
}

$userId = (int) $user['id_utilisateur'];

// On met les statuts à jour selon les dates, puis on charge les résultats du quiz.
try {
    $pdo = getDatabase();
    sync_statuts_quiz($pdo);

    // Réservé au propriétaire du quiz.
    $stmt = $pdo->prepare(
        'SELECT id_quiz, id_createur, titre, description, type, statut, actif
         FROM quiz
         WHERE id_quiz = ?'
    );
    $stmt->execute([$idQuiz]);
    $quiz = $stmt->fetch();

    // Quiz inexistant.
    if (!$quiz) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Quiz introuvable.']);
        exit;
    }

    // Un créateur ne voit que les résultats de ses propres quiz.
    if ((int) $quiz['id_createur'] !== $userId) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas consulter les résultats de ce quiz.']);
        exit;
    }

    // Participations terminées avec score et note sur 20 (pour un quiz noté).
    $stmt = $pdo->prepare(
        "SELECT p.id_participation, p.numero_tentative, p.date_fin, p.statut,
                u.nom, u.prenom,
                COALESCE(r.score, 0) AS score_brut,
                b.total_points,
                CASE WHEN ? = 'note'
                     THEN ROUND(20 * GREATEST(0, COALESCE(r.score, 0)) / NULLIF(b.total_points, 0), 2)
                     ELSE NULL END AS note_sur_20
         FROM participations p
         JOIN utilisateurs u ON u.id_utilisateur = p.id_utilisateur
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
         WHERE p.id_quiz = ? AND p.statut IN ('soumis', 'corrige')
         ORDER BY p.date_fin DESC, p.id_participation DESC"
    );
    $stmt->execute([$quiz['type'], $idQuiz]);

    $participations = [];
    foreach ($stmt->fetchAll() as $row) {
        $participations[] = [
            'id_participation' => (int) $row['id_participation'],
            'nom' => $row['nom'],
            'prenom' => $row['prenom'],
            'numero_tentative' => (int) $row['numero_tentative'],
            'date_fin' => $row['date_fin'],
            'statut' => $row['statut'],
            'score' => (float) $row['score_brut'],
            'total_points' => $row['total_points'] !== null ? (float) $row['total_points'] : null,
            'note_sur_20' => $row['note_sur_20'] !== null ? (float) $row['note_sur_20'] : null,
        ];
    }

    // Questions du quiz, avec leurs choix et leurs réponses libres.
    $stmt = $pdo->prepare(
        'SELECT id_question, enonce, type, points, ordre
         FROM questions
         WHERE id_quiz = ?
         ORDER BY ordre ASC'
    );
    $stmt->execute([$idQuiz]);
    $questions = [];
    foreach ($stmt->fetchAll() as $row) {
        $questions[] = [
            'id_question' => (int) $row['id_question'],
            'enonce' => $row['enonce'],
            'type' => $row['type'],
            'points' => (float) $row['points'],
            'ordre' => (int) $row['ordre'],
            'nb_reponses' => 0,
            'choix' => [],
            'reponses_libres' => [],
        ];
    }

    // Nombre de participations ayant répondu à chaque question.
    $stmt = $pdo->prepare(
        "SELECT r.id_question, COUNT(DISTINCT r.id_participation) AS nb_reponses
         FROM reponses_utilisateurs r
         JOIN participations p ON p.id_participation = r.id_participation
         WHERE p.id_quiz = ? AND p.statut IN ('soumis', 'corrige')
         GROUP BY r.id_question"
    );
    $stmt->execute([$idQuiz]);
    $nbParQuestion = [];
    foreach ($stmt->fetchAll() as $row) {
        $nbParQuestion[(int) $row['id_question']] = (int) $row['nb_reponses'];
    }

    // Choix de chaque question avec le nombre de sélections.
    $stmt = $pdo->prepare(
        'SELECT c.id_choix, c.id_question, c.texte, c.est_correct, c.ordre,
                COUNT(DISTINCT CASE WHEN p.id_participation IS NOT NULL THEN r.id_participation END) AS nb_selections
         FROM choix_reponses c
         JOIN questions qu ON qu.id_question = c.id_question AND qu.id_quiz = ?
         LEFT JOIN reponses_selectionnees s ON s.id_choix = c.id_choix
         LEFT JOIN reponses_utilisateurs r ON r.id_reponse = s.id_reponse
         LEFT JOIN participations p ON p.id_participation = r.id_participation
              AND p.statut IN (\'soumis\', \'corrige\')
         GROUP BY c.id_choix, c.id_question, c.texte, c.est_correct, c.ordre
         ORDER BY c.id_question ASC, c.ordre ASC'
    );
    $stmt->execute([$idQuiz]);
    $choixParQuestion = [];
    foreach ($stmt->fetchAll() as $row) {
        $idQuestion = (int) $row['id_question'];
        $nbSelections = (int) $row['nb_selections'];
        $nbReponses = $nbParQuestion[$idQuestion] ?? 0;
        $choixParQuestion[$idQuestion][] = [
            'id_choix' => (int) $row['id_choix'],
            'texte' => $row['texte'],
            'est_correct' => (int) $row['est_correct'] === 1,
            'nb_selections' => $nbSelections,
            'pourcentage' => $nbReponses > 0 ? round(100 * $nbSelections / $nbReponses, 2) : 0.0,
        ];
    }

    // Réponses libres collectées.
    $stmt = $pdo->prepare(
        "SELECT r.id_question, r.reponse_libre, p.date_fin, u.nom, u.prenom
         FROM reponses_utilisateurs r
         JOIN participations p ON p.id_participation = r.id_participation
         JOIN utilisateurs u ON u.id_utilisateur = p.id_utilisateur
         WHERE p.id_quiz = ? AND p.statut IN ('soumis', 'corrige')
           AND r.reponse_libre IS NOT NULL AND TRIM(r.reponse_libre) <> ''
         ORDER BY p.date_fin DESC"
    );
    $stmt->execute([$idQuiz]);
    $libresParQuestion = [];
    foreach ($stmt->fetchAll() as $row) {
        $libresParQuestion[(int) $row['id_question']][] = [
            'texte' => $row['reponse_libre'],
            'nom' => $row['nom'],
            'prenom' => $row['prenom'],
            'date_fin' => $row['date_fin'],
        ];
    }

    // On ajoute à chaque question ses réponses et ses statistiques.
    foreach ($questions as &$question) {
        $idQuestion = $question['id_question'];
        $question['nb_reponses'] = $nbParQuestion[$idQuestion] ?? 0;
        $question['choix'] = $choixParQuestion[$idQuestion] ?? [];
        $question['reponses_libres'] = $libresParQuestion[$idQuestion] ?? [];
    }
    unset($question);

    // Classement (meilleure tentative par participant, égalités gérées) et statistiques.
    $classement = [];
    $statistiques = null;
    $nbTentativesCorrigees = 0;

    if ($quiz['type'] === 'note') {
        $lignesClassement = classement_sql($pdo, $userId, $idQuiz);

        $noms = [];
        foreach ($pdo->query('SELECT id_utilisateur, nom, prenom FROM utilisateurs')->fetchAll() as $u) {
            $noms[(int) $u['id_utilisateur']] = $u;
        }

        foreach ($lignesClassement as $ligne) {
            $idUtilisateur = (int) $ligne['id_utilisateur'];
            $classement[] = [
                'rang' => (int) $ligne['rang'],
                'id_utilisateur' => $idUtilisateur,
                'nom' => $noms[$idUtilisateur]['nom'] ?? '',
                'prenom' => $noms[$idUtilisateur]['prenom'] ?? '',
                'numero_tentative' => (int) $ligne['numero_tentative'],
                'note_sur_20' => (float) $ligne['note'],
            ];
        }

        $statistiques = statistiques_sql($pdo, $userId, $idQuiz);

        $stmtCount = $pdo->prepare(
            'SELECT COUNT(*) FROM v_notes WHERE id_quiz = ? AND note_sur_20 IS NOT NULL'
        );
        $stmtCount->execute([$idQuiz]);
        $nbTentativesCorrigees = (int) $stmtCount->fetchColumn();
    }

    // On renvoie les résultats complets au navigateur.
    echo json_encode([
        'success' => true,
        'quiz' => [
            'id_quiz' => (int) $quiz['id_quiz'],
            'titre' => $quiz['titre'],
            'description' => $quiz['description'],
            'type' => $quiz['type'],
            'statut' => $quiz['statut'],
            'actif' => (int) $quiz['actif'] === 1,
        ],
        'nb_reponses' => count($participations),
        'nb_tentatives_corrigees' => $nbTentativesCorrigees,
        'statistiques' => $statistiques,
        'classement' => $classement,
        'participations' => $participations,
        'questions' => $questions,
    ]);
// Erreur de base de données : on journalise le détail et on renvoie un message générique.
} catch (PDOException $e) {
    error_log('Erreur quiz_results.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Impossible de charger les résultats.']);
}
