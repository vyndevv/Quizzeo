<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../algo/accessibilite.php';

header('Content-Type: application/json; charset=utf-8');

// Réservé au compte administrateur actif.
$user = requireActiveUser();

if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès réservé à l\'administrateur.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDatabase();
    sync_statuts_quiz($pdo);

    if ($method === 'GET') {
        $users = [];
        $stmt = $pdo->query(
            'SELECT id_utilisateur, nom, prenom, email, role, actif, date_creation, derniere_connexion
             FROM utilisateurs
             ORDER BY date_creation DESC, id_utilisateur DESC'
        );
        foreach ($stmt->fetchAll() as $row) {
            $users[] = [
                'id_utilisateur' => (int) $row['id_utilisateur'],
                'nom' => $row['nom'],
                'prenom' => $row['prenom'],
                'email' => $row['email'],
                'role' => $row['role'],
                'actif' => (int) $row['actif'] === 1,
                'date_creation' => $row['date_creation'],
                'derniere_connexion' => $row['derniere_connexion'],
            ];
        }

        $quizzes = [];
        $stmt = $pdo->query(
            'SELECT q.id_quiz, q.titre, q.statut, q.actif, q.date_creation,
                    u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom, u.email AS proprietaire_email,
                    (SELECT COUNT(*) FROM questions qs WHERE qs.id_quiz = q.id_quiz) AS nb_questions
             FROM quiz q
             JOIN utilisateurs u ON u.id_utilisateur = q.id_createur
             ORDER BY q.date_creation DESC, q.id_quiz DESC'
        );
        foreach ($stmt->fetchAll() as $row) {
            $quizzes[] = [
                'id_quiz' => (int) $row['id_quiz'],
                'titre' => $row['titre'],
                'statut' => $row['statut'],
                'actif' => (int) $row['actif'] === 1,
                'date_creation' => $row['date_creation'],
                'proprietaire_nom' => $row['proprietaire_nom'],
                'proprietaire_prenom' => $row['proprietaire_prenom'],
                'proprietaire_email' => $row['proprietaire_email'],
                'nb_questions' => (int) $row['nb_questions'],
            ];
        }

        echo json_encode(['success' => true, 'user' => $user, 'users' => $users, 'quizzes' => $quizzes]);
        exit;
    }

    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
        exit;
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $data = $_POST;
    if (stripos($contentType, 'application/json') !== false) {
        $decoded = json_decode(file_get_contents('php://input'), true);
        if (is_array($decoded)) {
            $data = $decoded;
        }
    }

    $action = (string) ($data['action'] ?? '');

    if ($action === 'toggle_user') {
        $id = (int) ($data['id_utilisateur'] ?? 0);
        $stmt = $pdo->prepare('SELECT role, actif FROM utilisateurs WHERE id_utilisateur = ?');
        $stmt->execute([$id]);
        $target = $stmt->fetch();

        if (!$target) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable.']);
            exit;
        }

        if ($target['role'] === 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Le compte administrateur ne peut pas être désactivé.']);
            exit;
        }

        $newActif = (int) $target['actif'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE utilisateurs SET actif = ? WHERE id_utilisateur = ?')->execute([$newActif, $id]);

        echo json_encode([
            'success' => true,
            'actif' => $newActif === 1,
            'message' => $newActif === 1 ? 'Compte activé.' : 'Compte désactivé.',
        ]);
        exit;
    }

    if ($action === 'toggle_quiz') {
        $id = (int) ($data['id_quiz'] ?? 0);
        $stmt = $pdo->prepare('SELECT actif FROM quiz WHERE id_quiz = ?');
        $stmt->execute([$id]);
        $target = $stmt->fetch();

        if (!$target) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Quiz introuvable.']);
            exit;
        }

        $newActif = (int) $target['actif'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE quiz SET actif = ? WHERE id_quiz = ?')->execute([$newActif, $id]);

        echo json_encode([
            'success' => true,
            'actif' => $newActif === 1,
            'message' => $newActif === 1 ? 'Quiz activé.' : 'Quiz désactivé.',
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Action inconnue.']);
} catch (PDOException $e) {
    error_log('Erreur admin.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur, veuillez réessayer.']);
}
