<?php
require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'utilisateur';
    $captcha = intval($_POST['captcha'] ?? -1);

    // Vérifie le captcha et les champs
    if ($captcha !== ($_SESSION['captcha'] ?? -2)) {
        header('Location: ../register.html?error=captcha');
        exit();
    }
    if (!$nom || !$prenom || !$email || !$pass || !in_array($role, ['ecole', 'entreprise', 'utilisateur'])) {
        header('Location: ../register.html?error=champs');
        exit();
    }

    // Vérifie si l'email existe déjà
    foreach (lireLignes('users.txt') as $u) {
        if ($u[3] === $email) {
            header('Location: ../register.html?error=email');
            exit();
        }
    }

    // Enregistre l'utilisateur (1 = actif)
    ajouterLigne('users.txt', [
        uniqid('user_'), $nom, $prenom, $email,
        password_hash($pass, PASSWORD_DEFAULT), $role, 1
    ]);

    header('Location: ../index.html?success=1');
    exit();
}
