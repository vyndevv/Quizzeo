<?php

header('Content-Type: application/json; charset=utf-8');

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$_SESSION = [];
session_destroy();

echo json_encode(['success' => true, 'message' => 'Déconnexion réussie.']);
