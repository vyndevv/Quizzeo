<?php
require_once 'functions.php';
if (!isset($_SESSION['user'])) { header('Location: ../index.html'); exit(); }

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Créer un quiz
if ($action === 'create') {
    ajouterLigne('quizzes.txt', [uniqid('quiz_'), $_SESSION['user']['id'], $_POST['titre'] ?? 'Quiz', 'ecriture', 1, $_POST['questions'] ?? '']);
}

// Changer le statut (ecriture / lance / termine)
if ($action === 'status') {
    $quizzes = lireLignes('quizzes.txt');
    foreach ($quizzes as &$q) {
        if ($q[0] === ($_GET['id'] ?? '')) $q[3] = $_GET['val'] ?? $q[3];
    }
    sauverTout('quizzes.txt', $quizzes);
}

// Enregistrer une réponse
if ($action === 'answer') {
    ajouterLigne('responses.txt', [$_POST['quiz_id'] ?? '', $_SESSION['user']['id'], $_POST['reponses'] ?? '', $_POST['note'] ?? '0']);
}

header('Location: ../dashboard.html');
exit();
