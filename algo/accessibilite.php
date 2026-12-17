<?php
require_once __DIR__ . "/../api/config.php";


function accessibilite_sql($pdo, $uid, $qid) { 
    // Recuperation des dates d'ouverture, de fermeture et le nombre maximal de tentatives autorisees.
    $req = $pdo->prepare('SELECT date_ouverture,
        date_fermeture, tentatives_max
        FROM quiz WHERE id_quiz=?');
    $req->execute([$qid]); // Valeur ajoutee : on se protege face aux injections sql.
    $quiz = $req->fetch();

    // On recupere le nombre de tentatives deja faites par l'utilisateur.
    $req = $pdo->prepare('SELECT COUNT(*) AS n
        FROM participations
        WHERE id_quiz=? AND id_utilisateur=?');
    $req->execute([$qid, $uid]);
    $n = $req->fetch();

    // On transmet ensuite les infos a la fonction acces_quiz().
    return acces_quiz(
        $quiz['date_ouverture'],
        $quiz['date_fermeture'],
        $quiz['tentatives_max'],
        (int)$n['n'],
        gmdate('Y-m-d H:i:s')
    );
}
    // On actualise les status des quiz/qcm dans la base de donnees en fonction des dates.
function sync_statuts_quiz($pdo) {
    // Date de fin atteinte : le quiz est termine.
    $pdo->prepare("UPDATE quiz SET statut = 'termine'
        WHERE statut <> 'termine'
          AND date_fermeture IS NOT NULL   
          AND date_fermeture <= UTC_TIMESTAMP()") 
        ->execute();

    // Date de debut atteinte : le brouillon est publie.
    $pdo->prepare("UPDATE quiz SET statut = 'lance', actif = 1
        WHERE statut = 'brouillon'
          AND date_ouverture IS NOT NULL
          AND date_ouverture <= UTC_TIMESTAMP()
          AND (date_fermeture IS NULL OR date_fermeture > UTC_TIMESTAMP())")
        ->execute();
        // Le dernier AND verifie si il y a une date de fermeture et si il y en a une, on verifie si elle n'est pas encore passee. 
}

    // Verifie les conditions et decide si l'utilisateur peut participer au quiz/qcm.

function acces_quiz($date_ouverture, $date_limite,
    $tentatives_max, $nb_tentatives, $maintenant) {
        // Les differents parametres fournis par le bloc 3. 

    // Verification de la date d'ouverture
    if ($date_ouverture !== null &&
        $maintenant < $date_ouverture) {
        return 'Quiz pas encore ouvert';
    }

    // Verification de la date de fermeture
    if ($date_limite !== null &&
        $maintenant >= $date_limite) {
        return 'Quiz fermé';
    }

    // Verification du nombre de tentatives
    if ($tentatives_max !== null &&
        $nb_tentatives >= $tentatives_max) {
        return 'Limite de tentatives atteinte';
    }

    // Toutes les conditions sont respectees
    return 'OK';
}