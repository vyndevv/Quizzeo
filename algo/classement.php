<?php
require_once __DIR__ . "/../config/connexion.php";

// On recupere les notes dans la base de donnes 

function classement_sql($pdo, $uid, $qid) {
    proprietaire($pdo, $uid, $qid);

    $rows = lignes($pdo, 'SELECT id_utilisateur, numero_tentative,
        note_sur_20 AS note FROM v_notes WHERE id_quiz=?
        AND note_sur_20 IS NOT NULL', [$qid]);

    return classement($rows);
}

// On conserve la meilleure tentative de chaque utilisateur.

function classement($participants) {

    // Conservation de la meilleure tentative par utilisateur
    $meilleures = [];
    // On verifie que l'utilisateur n'a soit pas de note soit que la tentative n est moins bonne que la tentative n+1.
    foreach ($participants as $p) {
        $id = $p['id_utilisateur'];

        if (!isset($meilleures[$id]) ||
            $p['note'] > $meilleures[$id]['note'] ||
            ($p['note'] == $meilleures[$id]['note'] &&
             $p['numero_tentative'] < $meilleures[$id]['numero_tentative'])) {

            $meilleures[$id] = $p;
        }
    }

    $participants = array_values($meilleures);

    // Tri par selection : de la meilleure note a la moins bonne
    $n = count($participants);

    for ($i = 0; $i < $n - 1; $i++) {
        $meilleur = $i;

        for ($j = $i + 1; $j < $n; $j++) {
            if ($participants[$j]['note'] >
                $participants[$meilleur]['note']) {

                $meilleur = $j;
            }
        }

        $temp = $participants[$i];
        $participants[$i] = $participants[$meilleur];
        $participants[$meilleur] = $temp;
    }

    // Attribution des rangs tout en sachant que deux personnes ayant le meme score auront la meme place ( C'est la meritocratie ici)
    $rang = 1;

    for ($i = 0; $i < $n; $i++) {

        if ($i > 0 && $participants[$i]['note'] !=
                      $participants[$i - 1]['note']) {

            $rang = $i + 1;
        }

        $participants[$i]['rang'] = $rang;
    }

    return $participants;
}