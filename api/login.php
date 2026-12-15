<?php
require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    foreach (lireLignes('users.txt') as $u) {
        if ($u[3] === $email && password_verify($pass, $u[4])) {
            // Rejet si désactivé par l'admin
            if ($u[6] == 0) {
                header('Location: ../index.html?error=disabled');
                exit();
            }

            $_SESSION['user'] = [
                'id' => $u[0], 'nom' => $u[1], 'prenom' => $u[2],
                'email' => $u[3], 'role' => $u[5]
            ];
            header('Location: ../dashboard.html');
            exit();
        }
    }

    header('Location: ../index.html?error=invalid');
    exit();
}
