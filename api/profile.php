<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non connecté.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$data = $_POST;

if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $decoded = json_decode(file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

$userId = (int) $_SESSION['user']['id_utilisateur'];
$action = (string) ($data['action'] ?? 'info');

try {
    $pdo = getDatabase();

    if ($action === 'info') {
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));

        if ($nom === '' || $prenom === '' || $email === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']);
            exit;
        }

        $check = $pdo->prepare('SELECT id_utilisateur FROM utilisateurs WHERE email = ? AND id_utilisateur <> ?');
        $check->execute([$email, $userId]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.']);
            exit;
        }

        $update = $pdo->prepare('UPDATE utilisateurs SET nom = ?, prenom = ?, email = ? WHERE id_utilisateur = ?');
        $update->execute([$nom, $prenom, $email, $userId]);

        $_SESSION['user']['nom'] = $nom;
        $_SESSION['user']['prenom'] = $prenom;
        $_SESSION['user']['email'] = $email;

        echo json_encode([
            'success' => true,
            'message' => 'Informations mises à jour.',
            'user' => $_SESSION['user'],
        ]);
        exit;
    }

    if ($action === 'password') {
        $current = (string) ($data['current_password'] ?? '');
        $new = (string) ($data['new_password'] ?? '');
        $confirm = (string) ($data['confirm_password'] ?? '');

        if ($current === '' || $new === '' || $confirm === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
            exit;
        }

        if (mb_strlen($new) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.']);
            exit;
        }

        if ($new !== $confirm) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Les nouveaux mots de passe ne correspondent pas.']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT mot_de_passe_hash FROM utilisateurs WHERE id_utilisateur = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($current, $row['mot_de_passe_hash'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Mot de passe actuel incorrect.']);
            exit;
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        $update = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe_hash = ? WHERE id_utilisateur = ?');
        $update->execute([$hash, $userId]);

        echo json_encode(['success' => true, 'message' => 'Mot de passe modifié.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Action inconnue.']);
} catch (PDOException $e) {
    if ($action === 'info' && $e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.']);
        exit;
    }

    http_response_code(500);
    error_log('Erreur profil : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur, veuillez réessayer.']);
}
