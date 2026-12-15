<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non connecté.']);
    exit;
}

$user = $_SESSION['user'];

try {
    $pdo = getDatabase();
    $stmt = $pdo->prepare(
        'SELECT id_utilisateur, nom, prenom, email, role, actif, date_creation, derniere_connexion
         FROM utilisateurs WHERE id_utilisateur = ?'
    );
    $stmt->execute([(int) $user['id_utilisateur']]);
    $row = $stmt->fetch();

    if (!$row) {
        session_destroy();
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Non connecté.']);
        exit;
    }

    $user = [
        'id_utilisateur' => (int) $row['id_utilisateur'],
        'nom' => $row['nom'],
        'prenom' => $row['prenom'],
        'email' => $row['email'],
        'role' => $row['role'],
        'actif' => (bool) $row['actif'],
        'date_creation' => $row['date_creation'],
        'derniere_connexion' => $row['derniere_connexion'],
    ];

    // Garde la session à jour si le profil a changé.
    $_SESSION['user'] = [
        'id_utilisateur' => $user['id_utilisateur'],
        'nom' => $user['nom'],
        'prenom' => $user['prenom'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
} catch (PDOException $e) {
    error_log('Erreur me.php : ' . $e->getMessage());
    $user['actif'] = true;
    $user['date_creation'] = null;
    $user['derniere_connexion'] = null;
}

echo json_encode(['success' => true, 'user' => $user]);
