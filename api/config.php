<?php
// config de la base de données


const DB_HOST = 'mysql-kodo.alwaysdata.net';
const DB_PORT = '3306';
const DB_NAME = 'kodo_quizzeo';
const DB_USER = 'kodo';
const DB_PASS = 'Qw9XIZshDxoHId4'; // Variable d'environnement !


//connexion PDO partagée vers la base de données distante (alwaysdata)

function getDatabase(): PDO
{
    static $pdo = null; // Evite d'etblir inutilement plusieurs connexions a MySQL pendant une meme requete PHP.

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // important pour les try / catch
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,// pour les return sous forme de tableau associatif
            PDO::ATTR_EMULATE_PREPARES => false, // desactive l'emulation des requets PDO pour faire des requetes preparees natives de MySQL
        ]);

        error_log('ok');// si la connexiom est faite avec succes
    }

    return $pdo;
}

// Vérifie la session et que le compte est toujours actif.
// Si le compte est désactivé ou supprimé, la session est détruite et la requête s'arrête.
function requireActiveUser(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['user']['id_utilisateur'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Non connecté.']);
        exit;
    }

    try {
        $pdo = getDatabase();
        $stmt = $pdo->prepare(
            'SELECT id_utilisateur, nom, prenom, email, role, actif FROM utilisateurs WHERE id_utilisateur = ?'
        );
        $stmt->execute([(int) $_SESSION['user']['id_utilisateur']]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('Erreur vérification compte : ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur serveur, veuillez réessayer.']);
        exit;
    }

    if (!$row || (int) $row['actif'] !== 1) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Votre compte a été désactivé.']);
        exit;
    }

    $_SESSION['user'] = [
        'id_utilisateur' => (int) $row['id_utilisateur'],
        'nom' => $row['nom'],
        'prenom' => $row['prenom'],
        'email' => $row['email'],
        'role' => $row['role'],
    ];

    return $_SESSION['user'];
}

// Vérifie la session, le compte actif et le rôle autorisé.
// Si le rôle n'est pas dans la liste, la requête s'arrête avec une erreur 403.
function requireRole(array $rolesAutorises): array
{
    $user = requireActiveUser();

    if (!in_array($user['role'], $rolesAutorises, true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => "Accès réservé à ce rôle."]);
        exit;
    }

    return $user;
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
