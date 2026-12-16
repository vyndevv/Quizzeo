<?php
require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDB();
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'utilisateur';

    if (!$nom || !$prenom || !$email || !$pass || !in_array($role, ['ecole', 'entreprise', 'utilisateur'])) {
        header('Location: ../register.html?error=champs');
        exit();
    }

    // Vérifie si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id_utilisateur FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        header('Location: ../register.html?error=email');
        exit();
    }

    // Insertion dans utilisateurs
    $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nom, $prenom, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);

    header('Location: ../index.html?success=1');
    exit();
}
