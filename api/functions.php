<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Lit un fichier texte ligne par ligne et découpe chaque ligne avec '|'
function lireLignes($fichier) {
    $chemin = __DIR__ . '/../data/' . $fichier;
    if (!file_exists($chemin)) return [];

    $lignes = file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $resultat = [];
    foreach ($lignes as $ligne) {
        $resultat[] = explode('|', $ligne);
    }
    return $resultat;
}

// Ajoute une nouvelle ligne à la fin du fichier texte
function ajouterLigne($fichier, $donnees) {
    $chemin = __DIR__ . '/../data/' . $fichier;
    $ligne = implode('|', $donnees) . PHP_EOL;
    file_put_contents($chemin, $ligne, FILE_APPEND);
}

// Réécrit tout le fichier (utile pour modifier un statut ou désactiver un compte)
function sauverTout($fichier, $toutesLesLignes) {
    $chemin = __DIR__ . '/../data/' . $fichier;
    $contenu = '';
    foreach ($toutesLesLignes as $ligne) {
        $contenu .= implode('|', $ligne) . PHP_EOL;
    }
    file_put_contents($chemin, $contenu);
}
