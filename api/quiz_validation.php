<?php

// Validation commune du contenu d'un quiz (création et modification).
// Retourne les données normalisées ou lève InvalidArgumentException avec un message lisible.

function validerQuiz(array $data, bool $estEcole): array
{
    // Lecture des informations générales du quiz.
    $titre = trim((string) ($data['titre'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    $tentativesMultiples = !empty($data['tentatives_multiples']);
    $limiteTentatives = (int) ($data['limite_tentatives'] ?? 1);
    $sansCode = !empty($data['sans_code']);
    $questions = $data['questions'] ?? null;

    // Le titre est obligatoire et limité à 255 caractères.
    if ($titre === '') {
        throw new InvalidArgumentException('Le titre du quiz est obligatoire.');
    }

    if (mb_strlen($titre) > 255) {
        throw new InvalidArgumentException('Le titre du quiz est trop long.');
    }

    // Il faut au moins une question.
    if (!is_array($questions) || count($questions) === 0) {
        throw new InvalidArgumentException('Ajoutez au moins une question.');
    }

    // tentatives_max : 1 par défaut, nombre choisi si tentatives multiples, sinon 1.
    $tentativesMax = $tentativesMultiples ? $limiteTentatives : 1;
    if ($tentativesMax < 1 || $tentativesMax > 20) {
        throw new InvalidArgumentException('Le nombre de tentatives est invalide.');
    }

    // Dates d'ouverture et de fermeture en UTC (Y-m-d H:i:s ; vides = non limitées).
    $dateDebut = trim((string) ($data['date_debut'] ?? ''));
    $dateFin = trim((string) ($data['date_fin'] ?? ''));
    $dateOuverture = null;
    $dateFermeture = null;

    $formatsDate = ['!Y-m-d H:i:s', '!Y-m-d\TH:i', '!Y-m-d'];

    if ($dateDebut !== '') {
        $verif = null;
        foreach ($formatsDate as $format) {
            $essai = DateTime::createFromFormat($format, $dateDebut);
            if ($essai && $essai->format(substr($format, 1)) === $dateDebut) {
                $verif = $essai;
                break;
            }
        }
        if (!$verif) {
            throw new InvalidArgumentException('La date de début est invalide.');
        }
        $dateOuverture = $verif->format('Y-m-d H:i:s');
    }

    if ($dateFin !== '') {
        $verif = null;
        foreach ($formatsDate as $format) {
            $essai = DateTime::createFromFormat($format, $dateFin);
            if ($essai && $essai->format(substr($format, 1)) === $dateFin) {
                $verif = $essai;
                break;
            }
        }
        if (!$verif) {
            throw new InvalidArgumentException('La date de fin est invalide.');
        }
        $dateFermeture = $verif->format('Y-m-d H:i:s');
    }

    // La fermeture doit être après l'ouverture.
    if ($dateOuverture !== null && $dateFermeture !== null && $dateFermeture <= $dateOuverture) {
        throw new InvalidArgumentException('La date de fin doit être après la date de début.');
    }

    // Paramètres de correction (quiz noté uniquement).
    $modeCorrection = 'strict';
    $pointsNegatifs = 0;
    if ($estEcole) {
        $modeCorrection = (string) ($data['mode_correction'] ?? 'strict');
        if (!in_array($modeCorrection, ['strict', 'partiel'], true)) {
            throw new InvalidArgumentException('Le mode de correction est invalide.');
        }
        $pointsNegatifs = !empty($data['points_negatifs']) ? 1 : 0;
    }

    // Validation de chaque question et de ses réponses.
    $questionsValidees = [];
    foreach ($questions as $question) {
        $enonce = trim((string) ($question['intitule'] ?? ''));
        $propositions = $question['propositions'] ?? null;
        $typeQuestion = 'choix_unique';
        $points = 0.0;
        $penalite = 0.0;
        $choixValides = [];

        // L'intitulé de chaque question est obligatoire.
        if ($enonce === '') {
            throw new InvalidArgumentException('Chaque question doit avoir un intitulé.');
        }

        if ($estEcole) {
            // École : QCM noté (choix unique ou multiple) avec barème et pénalité.
            $pointsBruts = $question['points'] ?? null;
            if (!is_numeric($pointsBruts) || (float) $pointsBruts < 0.5 || (float) $pointsBruts > 100) {
                throw new InvalidArgumentException('Chaque question doit avoir un nombre de points entre 0,5 et 100.');
            }
            $points = round((float) $pointsBruts, 2);

            $penaliteBrute = $question['penalite'] ?? 0;
            if (!is_numeric($penaliteBrute) || (float) $penaliteBrute < 0 || (float) $penaliteBrute > 100) {
                throw new InvalidArgumentException('Chaque question doit avoir une pénalité entre 0 et 100.');
            }
            $penalite = round((float) $penaliteBrute, 2);

            $typeQuestion = (string) ($question['type'] ?? 'choix_unique');
            if (!in_array($typeQuestion, ['choix_unique', 'choix_multiple'], true)) {
                throw new InvalidArgumentException('Type de question invalide.');
            }

            if (!is_array($propositions) || count($propositions) < 2 || count($propositions) > 6) {
                throw new InvalidArgumentException('Chaque question doit avoir entre 2 et 6 réponses.');
            }

            $bonnesReponses = 0;
            foreach ($propositions as $proposition) {
                $texte = trim((string) ($proposition['texte'] ?? ''));
                $correcte = !empty($proposition['correcte']);

                if ($texte === '') {
                    throw new InvalidArgumentException('Toutes les réponses doivent être remplies.');
                }

                if ($correcte) {
                    $bonnesReponses++;
                }

                $choixValides[] = ['texte' => $texte, 'correcte' => $correcte];
            }

            if ($typeQuestion === 'choix_unique' && $bonnesReponses !== 1) {
                throw new InvalidArgumentException('Chaque question à choix unique doit avoir une seule bonne réponse.');
            }

            if ($typeQuestion === 'choix_multiple' && $bonnesReponses < 1) {
                throw new InvalidArgumentException('Chaque question à choix multiple doit avoir au moins une bonne réponse.');
            }
        } else {
            // Entreprise : QCM de satisfaction (sans bonne réponse) ou réponse libre.
            $typeQuestion = (string) ($question['type'] ?? 'choix_unique');
            if (!in_array($typeQuestion, ['choix_unique', 'libre'], true)) {
                throw new InvalidArgumentException('Type de question invalide.');
            }

            if ($typeQuestion === 'choix_unique') {
                if (!is_array($propositions) || count($propositions) < 2 || count($propositions) > 6) {
                    throw new InvalidArgumentException('Chaque question QCM doit avoir entre 2 et 6 réponses.');
                }

                foreach ($propositions as $proposition) {
                    $texte = trim((string) ($proposition['texte'] ?? ''));
                    if ($texte === '') {
                        throw new InvalidArgumentException('Toutes les réponses doivent être remplies.');
                    }
                    $choixValides[] = ['texte' => $texte, 'correcte' => false];
                }
            }
        }

        $questionsValidees[] = [
            'enonce' => $enonce,
            'type' => $typeQuestion,
            'points' => $points,
            'penalite' => $penalite,
            'choix' => $choixValides,
        ];
    }

    // On renvoie les données normalisées, prêtes à être enregistrées.
    return [
        'titre' => $titre,
        'description' => $description !== '' ? $description : null,
        'tentatives_max' => $tentativesMax,
        'date_ouverture' => $dateOuverture,
        'date_fermeture' => $dateFermeture,
        'sans_code' => $sansCode ? 1 : 0,
        'mode_correction' => $modeCorrection,
        'points_negatifs' => $pointsNegatifs,
        'questions' => $questionsValidees,
    ];
}
