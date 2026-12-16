<?php
require_once 'functions.php';
if (($_SESSION['user']['role'] ?? '') !== 'admin') { header('Location: ../index.html'); exit(); }

$pdo = getDB();

// Activer / Désactiver un compte
if (isset($_GET['toggle_user'])) {
    $stmt = $pdo->prepare("UPDATE utilisateurs SET actif = NOT actif WHERE id_utilisateur = ? AND role != 'admin'");
    $stmt->execute([$_GET['toggle_user']]);
}

// Activer / Désactiver un quiz
if (isset($_GET['toggle_quiz'])) {
    $stmt = $pdo->prepare("UPDATE quiz SET actif = NOT actif WHERE id_quiz = ?");
    $stmt->execute([$_GET['toggle_quiz']]);
}

header('Location: ../admin.html');
exit();
