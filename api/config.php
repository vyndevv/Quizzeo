<?php
// config de la base de données


const DB_HOST = 'mysql-kodo.alwaysdata.net';
const DB_PORT = '3306';
const DB_NAME = 'kodo_quizzeo';
const DB_USER = 'kodo';
const DB_PASS = 'Qw9XIZshDxoHId4';


//connexion PDO partagée vers la base de données distante (alwaysdata)

function getDatabase(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        error_log('ok');
    }

    return $pdo;
}

// Si le fichier est ouvert directement dans le navigateur, testez la connexion.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    header('Content-Type: text/plain; charset=utf-8');
    try {
        getDatabase();
        echo 'ok';
    } catch (PDOException $e) {
        echo 'Erreur : ' . $e->getMessage();
    }
}
