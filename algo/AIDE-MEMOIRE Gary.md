# AIDE-MÉMOIRE — Quizzeo

## 1. Variables importantes

$pdo : objet de connexion à la base de données.
$uid : identifiant de l'utilisateur.
$qid : identifiant du questionnaire.
$pid : identifiant de la participation.
$p : informations d'une participation ou d'un participant.
$q : question actuellement parcourue.
$r : réponse ou ligne SQL récupérée.
$req / $stmt : objet représentant une requête SQL.
$rows : tableau des résultats SQL.
$id : identifiant actuellement parcouru.
$n : nombre d'éléments dans un tableau.
$i / $j : indices de parcours d'un tableau.
$temp : variable temporaire permettant un échange de valeurs.
$meilleur : indice du meilleur participant pendant le tri.
$meilleures : tableau des meilleures tentatives.
$participants : tableau des participants.
$rang : position dans le classement.
$questions : tableau des questions.
$options : propositions de réponses.
$selections : réponses sélectionnées par le participant.
$bonnes : identifiants des bonnes réponses.
$valides : identifiants de toutes les propositions disponibles.
$choix : identifiants des réponses sélectionnées.
$b : nombre de bonnes réponses sélectionnées.
$m : nombre de mauvaises réponses sélectionnées.
$points : nombre maximum de points d'une question.
$penalite : nombre de points retirés par erreur en mode partiel.
$negatifs : autorisation des scores négatifs.
$mode : mode de correction strict ou partiel.
$attente : indique si une correction manuelle est en attente.
$score : points obtenus à une question.
$scores : tableau des points obtenus.
$total_points : barème maximum du questionnaire.
$notes : tableau des notes sur 20.
$moyenne : moyenne des notes.
$mediane : valeur centrale des notes triées.
$variance : accumulateur des écarts au carré avant division.
$milieu : indice central du tableau.
$dsn : chaîne contenant les paramètres de connexion à MySQL.
$e : objet représentant une exception.
$user : informations de l'utilisateur connecté.
$rolesAutorises : tableau des rôles autorisés.
$params : paramètres du cookie de session.

Attention : $total représente le barème maximum dans
notation_sql(), mais la somme des points obtenus dans notation().

## 2. PDO et base de données

PDO = PHP Data Objects.

PDO est une interface d'accès aux bases de données.
$pdo est l'objet représentant la connexion à la BDD.

getDatabase() : retourne la connexion PDO.

DSN = Data Source Name.
Contient le type de BDD, l'hôte, le port, le nom
de la base et l'encodage.

prepare() : prépare une requête SQL.
execute() : transmet les paramètres et exécute la requête.
fetch() : récupère une ligne du résultat.
fetchAll() : récupère toutes les lignes.
query() : exécute directement une requête SQL.
exec() : exécute une instruction SQL et retourne
         le nombre de lignes affectées.

Exemple de requête préparée :

$req = $pdo->prepare("SELECT * FROM quiz WHERE id_quiz=?");
$req->execute([$qid]);
$quiz = $req->fetch();

Les requêtes préparées séparent les instructions SQL des
données transmises et protègent contre les injections SQL
lorsqu'elles sont correctement utilisées.

## 3. Configuration PDO

PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
Déclenche une exception en cas d'erreur SQL.

PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
Retourne les résultats sous forme de tableaux associatifs.

PDO::ATTR_EMULATE_PREPARES => false
Privilégie les requêtes préparées natives du serveur MySQL.

new PDO() : crée un objet de connexion à la BDD.

## 4. Transactions SQL

beginTransaction() : démarre une transaction.
commit() : valide les modifications.
rollBack() : annule les modifications non validées.

Une transaction permet de regrouper plusieurs opérations
SQL afin de garantir la cohérence des données.

FOR UPDATE : verrouille les lignes sélectionnées pendant
la transaction afin de gérer les accès concurrents.

## 5. Gestion des exceptions

try : contient le code susceptible de provoquer une exception.
throw : déclenche une exception.
catch : intercepte une exception compatible.

Throwable :
Interface commune aux exceptions et erreurs PHP lançables.

RuntimeException :
Exception liée à un problème pendant l'exécution.

InvalidArgumentException :
Exception liée à un argument invalide.

PDOException :
Exception liée à la base de données.

$e->getMessage() :
Récupère le message détaillé de l'exception.

throw $e :
Relance l'exception vers le code appelant.

Exemple :

try {
    $pdo->beginTransaction();

    // Requêtes SQL

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

## 6. Fonctions propres à Quizzeo

ligne() : récupère une ligne SQL avec une requête préparée.
lignes() : récupère plusieurs lignes SQL.
proprietaire() : vérifie que l'utilisateur possède le quiz.
participation() : récupère et vérifie une participation.
getDatabase() : retourne la connexion PDO.
requireActiveUser() : vérifie la session et l'état du compte.
requireRole() : vérifie les autorisations liées au rôle.
sync_statuts_quiz() : actualise les statuts selon les dates.

## 7. Sessions et cookies

$_SESSION : tableau superglobal contenant les données de session.
$_SERVER : tableau contenant les informations du serveur.

session_start() :
Démarre ou reprend une session.

session_status() :
Vérifie l'état de la session.

PHP_SESSION_ACTIVE :
Constante indiquant qu'une session est active.

$_SESSION = [] :
Vide les informations de session dans le script.

session_destroy() :
Détruit les données de session côté serveur.

session_name() :
Retourne le nom de la session.

session_get_cookie_params() :
Récupère les paramètres du cookie de session.

ini_get('session.use_cookies') :
Vérifie si PHP utilise les cookies de session.

setcookie() :
Crée ou modifie un cookie.

time() - 42000 :
Définit une expiration dans le passé pour supprimer un cookie.

path : chemin sur lequel le cookie est accessible.
domain : domaine auquel appartient le cookie.
secure : limite l'envoi du cookie aux connexions sécurisées.
httponly : empêche JavaScript d'accéder au cookie.

## 8. Communication frontend/backend

JSON = JavaScript Object Notation.

json_encode() : convertit des données PHP en JSON.
echo : envoie une valeur dans la réponse.
header() : définit un en-tête HTTP.

header('Content-Type: application/json; charset=utf-8') :
Indique que la réponse est au format JSON.

header('Content-Type: text/plain; charset=utf-8') :
Indique que la réponse est du texte brut.

http_response_code() : définit le code HTTP de la réponse.

200 : succès.
400 : requête invalide.
401 : utilisateur non authentifié.
403 : accès interdit.
404 : ressource introuvable.
500 : erreur interne du serveur.

## 9. Importation de fichiers PHP

require_once :
Importe un fichier PHP une seule fois.
Arrête le script si l'importation obligatoire échoue.

__DIR__ :
Chemin du dossier contenant le fichier actuel.

__FILE__ :
Chemin complet du fichier actuel.

$_SERVER['SCRIPT_FILENAME'] :
Chemin du script PHP exécuté initialement.

realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__ :
Vérifie si le fichier actuel est exécuté directement.

## 10. Commandes Git

git status
Affiche l'état des fichiers.

git add fichier
Prépare un fichier pour le commit.

git commit -m "Message"
Enregistre les modifications localement.

git pull --rebase origin main
Récupère les modifications distantes avant le push.

git push origin main
Envoie les commits sur GitHub.

git log --oneline
Affiche l'historique simplifié des commits.

git diff
Affiche les modifications non indexées.