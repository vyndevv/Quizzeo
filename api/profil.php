<?php
require_once 'functions.php';

if (!isset($_SESSION['user']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.html');
    exit();
}

$nom = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$email = trim($_POST['email'] ?? '');
$pass = $_POST['password'] ?? '';

$users = lireLignes('users.txt');
foreach ($users as &$u) {
    if ($u[0] === $_SESSION['user']['id']) {
        if ($nom) $u[1] = $nom;
        if ($prenom) $u[2] = $prenom;
        if ($email) $u[3] = $email;
        if ($pass) $u[4] = password_hash($pass, PASSWORD_DEFAULT);

        // Met à jour la session
        $_SESSION['user']['nom'] = $u[1];
        $_SESSION['user']['prenom'] = $u[2];
        $_SESSION['user']['email'] = $u[3];
        break;
    }
}

sauverTout('users.txt', $users);
header('Location: ../profil.html?updated=1');
exit();
