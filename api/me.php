<?php

require_once __DIR__ . '/config.php';

// Toutes les réponses de ce fichier sont envoyées au format JSON.
header('Content-Type: application/json; charset=utf-8');

// Renvoie l'utilisateur connecté et actif, ou une erreur s'il n'est pas connecté.
$user = requireActiveUser();

// On complète la session avec les dates de création et de dernière connexion.
try {
    $pdo = getDatabase();
    $stmt = $pdo->prepare(
        'SELECT date_creation, derniere_connexion FROM utilisateurs WHERE id_utilisateur = ?'
    );
    $stmt->execute([(int) $user['id_utilisateur']]);
    $row = $stmt->fetch() ?: [];

    $user['actif'] = true;
    $user['date_creation'] = $row['date_creation'] ?? null;
    $user['derniere_connexion'] = $row['derniere_connexion'] ?? null;
// Si la base ne répond pas, on renvoie quand même les informations de session.
} catch (PDOException $e) {
    error_log('Erreur me.php : ' . $e->getMessage());
    $user['actif'] = true;
    $user['date_creation'] = null;
    $user['derniere_connexion'] = null;
}

// On renvoie l'utilisateur au navigateur.
echo json_encode(['success' => true, 'user' => $user]);
