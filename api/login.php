<?php
require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDB();
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($pass, $user['mot_de_passe_hash'])) {
        // Bloque si désactivé par l'admin
        if (!$user['actif']) {
            header('Location: ../index.html?error=disabled');
            exit();
        }

        // Met à jour la date de dernière connexion
        $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id_utilisateur = ?")->execute([$user['id_utilisateur']]);

        $_SESSION['user'] = $user;
        header('Location: ../dashboard.html');
        exit();
    }

    header('Location: ../index.html?error=invalid');
    exit();
}
