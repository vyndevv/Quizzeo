<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

session_start();

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$data = $_POST;

if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

$nom = trim((string) ($data['nom'] ?? ''));
$prenom = trim((string) ($data['prenom'] ?? ''));
$email = trim((string) ($data['email'] ?? ''));
$role = trim((string) ($data['role'] ?? ''));
$password = (string) ($data['password'] ?? '');
$passwordConfirm = (string) ($data['password_confirm'] ?? '');
$captcha = trim((string) ($data['captcha'] ?? ''));

// Vérifie la réponse au captcha (addition).
if (!isset($_SESSION['captcha']) || !ctype_digit($captcha) || (int) $captcha !== (int) $_SESSION['captcha']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Réponse au captcha incorrecte.']);
    exit;
}

unset($_SESSION['captcha']);

// Validation des champs.
if ($nom === '' || $prenom === '' || $email === '' || $role === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
    exit;
}

if (!in_array($role, ['ecole', 'entreprise', 'utilisateur'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Rôle invalide.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']);
    exit;
}

if (mb_strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 8 caractères.']);
    exit;
}

if ($password !== $passwordConfirm) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Les mots de passe ne correspondent pas.']);
    exit;
}

try {
    $pdo = getDatabase();

    // Vérifie si l'e-mail existe déjà.
    $check = $pdo->prepare('SELECT id_utilisateur FROM utilisateurs WHERE email = ?');
    $check->execute([$email]);

    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare(
        'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role) VALUES (?, ?, ?, ?, ?)'
    );
    $insert->execute([$nom, $prenom, $email, $hash, $role]);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Compte créé avec succès.',
        'id_utilisateur' => (int) $pdo->lastInsertId(),
    ]);
} catch (PDOException $e) {
    // Code 23000 : e-mail déjà pris (contrainte UNIQUE).
    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.']);
    } else {
        http_response_code(500);
        error_log('Erreur inscription : ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Erreur serveur, veuillez réessayer.']);
    }
}
