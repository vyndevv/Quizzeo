<?php

require_once __DIR__ . '/config.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// L'administrateur n'a accès qu'à ses deux actions : il ne modifie pas de profil.
$user = requireRole(['utilisateur', 'ecole', 'entreprise']);

// Le profil se modifie avec la méthode POST.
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

// L'action choisit ce que l'on modifie : les informations ou le mot de passe.
$userId = (int) $user['id_utilisateur'];
$action = (string) ($data['action'] ?? 'info');

try {
    $pdo = getDatabase();

    // Action « info » : modification du nom, du prénom et de l'e-mail.
    if ($action === 'info') {
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));

        if ($nom === '' || $prenom === '' || $email === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
            exit;
        }

        // L'adresse e-mail doit être valide.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']);
            exit;
        }

        // On vérifie que l'e-mail n'est pas déjà utilisé par un autre compte.
        $check = $pdo->prepare('SELECT id_utilisateur FROM utilisateurs WHERE email = ? AND id_utilisateur <> ?');
        $check->execute([$email, $userId]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.']);
            exit;
        }

        // On met à jour la base puis la session pour garder les informations à jour.
        $update = $pdo->prepare('UPDATE utilisateurs SET nom = ?, prenom = ?, email = ? WHERE id_utilisateur = ?');
        $update->execute([$nom, $prenom, $email, $userId]);

        $user['nom'] = $nom;
        $user['prenom'] = $prenom;
        $user['email'] = $email;
        $_SESSION['user'] = $user;

        echo json_encode([
            'success' => true,
            'message' => 'Informations mises à jour.',
            'user' => $user,
        ]);
        exit;
    }

    // Action « password » : modification du mot de passe.
    if ($action === 'password') {
        $current = (string) ($data['current_password'] ?? '');
        $new = (string) ($data['new_password'] ?? '');
        $confirm = (string) ($data['confirm_password'] ?? '');

        if ($current === '' || $new === '' || $confirm === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
            exit;
        }

        // Le nouveau mot de passe doit contenir au moins 8 caractères.
        if (mb_strlen($new) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.']);
            exit;
        }

        // Les deux nouveaux mots de passe doivent être identiques.
        if ($new !== $confirm) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Les nouveaux mots de passe ne correspondent pas.']);
            exit;
        }

        // On vérifie d'abord le mot de passe actuel.
        $stmt = $pdo->prepare('SELECT mot_de_passe_hash FROM utilisateurs WHERE id_utilisateur = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($current, $row['mot_de_passe_hash'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Mot de passe actuel incorrect.']);
            exit;
        }

        // Le nouveau mot de passe est haché avant d'être enregistré.
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $update = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe_hash = ? WHERE id_utilisateur = ?');
        $update->execute([$hash, $userId]);

        echo json_encode(['success' => true, 'message' => 'Mot de passe modifié.']);
        exit;
    }

    // Aucune action connue n'a été demandée.
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Action inconnue.']);
// Erreur de base de données : on gère le cas d'un e-mail déjà pris, sinon erreur serveur.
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
