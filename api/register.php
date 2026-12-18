<?php

require_once __DIR__ . '/config.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// L'inscription envoie des données : seule la méthode POST est acceptée.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// La session sert à retrouver le captcha affiché sur la page d'inscription.
session_start();

// Lecture des données envoyées, en formulaire ou en JSON.
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$data = $_POST;

if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

// On récupère les champs du formulaire, puis on vérifie le captcha.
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

// Le captcha est à usage unique.
unset($_SESSION['captcha']);

// Validation des champs.
if ($nom === '' || $prenom === '' || $email === '' || $role === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
    exit;
}

// Le rôle doit être l'un des trois rôles autorisés.
if (!in_array($role, ['ecole', 'entreprise', 'utilisateur'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Rôle invalide.']);
    exit;
}

// L'adresse e-mail doit être valide.
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']);
    exit;
}

// Le mot de passe doit contenir au moins 8 caractères.
if (mb_strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 8 caractères.']);
    exit;
}

// Les deux mots de passe doivent être identiques.
if ($password !== $passwordConfirm) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Les mots de passe ne correspondent pas.']);
    exit;
}

// Enregistrement du nouveau compte dans la base.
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

    // Le mot de passe est haché avant d'être enregistré.
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare(
        'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role) VALUES (?, ?, ?, ?, ?)'
    );
    $insert->execute([$nom, $prenom, $email, $hash, $role]);

    // Code 201 : le compte a bien été créé.
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Compte créé avec succès.',
        'id_utilisateur' => (int) $pdo->lastInsertId(),
    ]);
// Gestion des erreurs : e-mail déjà pris (code 23000) ou erreur serveur.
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
