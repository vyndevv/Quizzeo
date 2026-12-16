<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$data = $_POST;

if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

$email = trim((string) ($data['email'] ?? ''));
$password = (string) ($data['password'] ?? '');

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
    exit;
}

try {
    $pdo = getDatabase();

    $stmt = $pdo->prepare(
        'SELECT id_utilisateur, nom, prenom, email, mot_de_passe_hash, role, actif FROM utilisateurs WHERE email = ?'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['mot_de_passe_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'E-mail ou mot de passe incorrect.']);
        exit;
    }

    if ((int) $user['actif'] !== 1) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Votre compte a été désactivé. Contactez un administrateur.']);
        exit;
    }

    session_start();
    session_regenerate_id(true);

    $pdo->prepare('UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id_utilisateur = ?')
        ->execute([(int) $user['id_utilisateur']]);

    $_SESSION['user'] = [
        'id_utilisateur' => (int) $user['id_utilisateur'],
        'nom' => $user['nom'],
        'prenom' => $user['prenom'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];

    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie.',
        'user' => $_SESSION['user'],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Erreur connexion : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur, veuillez réessayer.']);
}
