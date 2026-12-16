<?php
// Crée le compte administrateur unique (role = 'admin').
// À lancer en ligne de commande uniquement :
//   php scripts/create_admin.php <email> <mot_de_passe> [nom] [prenom]

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script s'utilise uniquement en ligne de commande.\n");
}

require_once __DIR__ . '/../api/config.php';

$email = trim((string) ($argv[1] ?? ''));
$password = (string) ($argv[2] ?? '');
$nom = trim((string) ($argv[3] ?? 'Admin'));
$prenom = trim((string) ($argv[4] ?? 'Quizzeo'));

if ($email === '' || $password === '') {
    fwrite(STDERR, "Usage : php scripts/create_admin.php <email> <mot_de_passe> [nom] [prenom]\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Adresse e-mail invalide.\n");
    exit(1);
}

if (mb_strlen($password) < 8) {
    fwrite(STDERR, "Le mot de passe doit contenir au moins 8 caractères.\n");
    exit(1);
}

try {
    $pdo = getDatabase();

    // Un seul administrateur est autorisé (contrainte admin_unique).
    $stmt = $pdo->prepare("SELECT email FROM utilisateurs WHERE role = 'admin' LIMIT 1");
    $stmt->execute();
    $admin = $stmt->fetch();
    if ($admin) {
        fwrite(STDERR, "Un compte administrateur existe déjà (" . $admin['email'] . ").\n");
        exit(1);
    }

    $check = $pdo->prepare('SELECT id_utilisateur FROM utilisateurs WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetch()) {
        fwrite(STDERR, "Cette adresse e-mail est déjà utilisée.\n");
        exit(1);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role, actif)
         VALUES (?, ?, ?, ?, 'admin', 1)"
    );
    $insert->execute([$nom, $prenom, $email, $hash]);

    echo "Compte administrateur créé : " . $email . " (id " . $pdo->lastInsertId() . ")\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Erreur base de données : " . $e->getMessage() . "\n");
    exit(1);
}
