<?php
require_once 'functions.php';

// Vérifie que c'est bien l'admin
if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ../index.html');
    exit();
}

// Activer / Désactiver un utilisateur (colonne 6 dans users.txt)
if (isset($_GET['toggle_user'])) {
    $users = lireLignes('users.txt');
    foreach ($users as &$u) {
        if ($u[0] === $_GET['toggle_user'] && $u[5] !== 'admin') {
            $u[6] = ($u[6] == 1) ? 0 : 1;
        }
    }
    sauverTout('users.txt', $users);
}

// Activer / Désactiver un quiz (colonne 4 dans quizzes.txt)
if (isset($_GET['toggle_quiz'])) {
    $quizzes = lireLignes('quizzes.txt');
    foreach ($quizzes as &$q) {
        if ($q[0] === $_GET['toggle_quiz']) {
            $q[4] = ($q[4] == 1) ? 0 : 1;
        }
    }
    sauverTout('quizzes.txt', $quizzes);
}

header('Location: ../admin.html');
exit();
