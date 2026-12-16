<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$user = requireActiveUser();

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
} catch (PDOException $e) {
    error_log('Erreur me.php : ' . $e->getMessage());
    $user['actif'] = true;
    $user['date_creation'] = null;
    $user['derniere_connexion'] = null;
}

echo json_encode(['success' => true, 'user' => $user]);
