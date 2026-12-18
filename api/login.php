<?php

require_once __DIR__ . '/config.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// La connexion envoie des données : seule la méthode POST est acceptée.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// Lecture des identifiants, en formulaire ou en JSON.
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$data = $_POST;

if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

// On vérifie que l'e-mail et le mot de passe sont remplis.
$email = trim((string) ($data['email'] ?? ''));
$password = (string) ($data['password'] ?? '');

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
    exit;
}

// Vérification des identifiants, du compte actif, puis ouverture de la session.
try {
    $pdo = getDatabase();

    $stmt = $pdo->prepare(
        'SELECT id_utilisateur, nom, prenom, email, mot_de_passe_hash, role, actif FROM utilisateurs WHERE email = ?'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // E-mail inconnu ou mot de passe incorrect.
    if (!$user || !password_verify($password, $user['mot_de_passe_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'E-mail ou mot de passe incorrect.']);
        exit;
    }

    // Un compte désactivé par l'administrateur ne peut pas se connecter.
    if ((int) $user['actif'] !== 1) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Votre compte a été désactivé. Contactez un administrateur.']);
        exit;
    }

    // On ouvre la session et on change son identifiant pour éviter les vols de session.
    session_start();
    session_regenerate_id(true);

    // On enregistre la date de cette connexion.
    $pdo->prepare('UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id_utilisateur = ?')
        ->execute([(int) $user['id_utilisateur']]);

    // Les informations utiles de l'utilisateur sont stockées dans la session.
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
// Erreur de base de données : on journalise le détail et on renvoie un message générique.
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Erreur connexion : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur, veuillez réessayer.']);
}
