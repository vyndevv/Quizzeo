<?php

// Code court à 6 chiffres d'un quiz, dérivé de son code_acces.
function quizCodeFromAccess(string $codeAcces): string
{
    // On transforme le code d'accès en empreinte unique, puis on en tire 6 chiffres.
    $hash = hash('sha256', $codeAcces);
    return sprintf('%06d', hexdec(substr($hash, 0, 8)) % 1000000);
}
