<?php
// Démarrage de la session
require __DIR__ . '/../security.php';

// Vérification si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php'); // Redirection vers la page de connexion
    exit;
}

require_post();

// Inclusion du fichier de configuration
include('../config.php');

// Vérification des paramètres du formulaire
if (empty($_POST['action']) || empty($_POST['code']) || empty($_POST['date'])) {
    die("Erreur : paramètres invalides.");
}

$action = $_POST['action'];
$codeAnim = $_POST['code'];
$dateAct = $_POST['date'];

// Only these two pages are accepted: nobody can send the user to another website
$redirect = ($_POST['redirect'] ?? '') === 'my_activities.php' ? 'my_activities.php' : 'activities.php';

if ($action !== 'register' && $action !== 'unregister') {
    die("Erreur : action non reconnue.");
}

$refusal = "";

try {
    // Transaction: all the writes happen together, or none of them.
    $pdo->beginTransaction();

    // FOR UPDATE locks the animation row: a second request for the same animation waits here,
    // so it checks the places and the registrations only after the first one is finished.
    $stmt = $pdo->prepare("SELECT NBREPLACEANIM FROM ANIMATION WHERE CODEANIM = :codeanim FOR UPDATE");
    $stmt->execute(['codeanim' => $codeAnim]);
    $places = (int) $stmt->fetchColumn();

    $key = ['user' => $_SESSION['user_id'], 'codeanim' => $codeAnim, 'dateact' => $dateAct];
    $change = 0; // places to add to the animation

    if ($action === 'register') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM INSCRIPTION
                               WHERE USER = :user AND CODEANIM = :codeanim AND DATEACT = :dateact");
        $stmt->execute($key);

        // Already registered: nothing to write, the list shows the right state.
        if ($stmt->fetchColumn() == 0) {
            // Same rule as the activity list: cancelled (AN) and full (CO) activities are closed
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM ACTIVITE
                                   WHERE CODEANIM = :codeanim AND DATEACT = :dateact
                                   AND CODEETATACT NOT IN ('AN', 'CO')");
            $stmt->execute(['codeanim' => $codeAnim, 'dateact' => $dateAct]);

            if ($stmt->fetchColumn() == 0) {
                $refusal = "Cette activité n'est pas ouverte aux inscriptions.";
            } elseif ($places <= 0) {
                $refusal = "Désolé, il n'y a plus de places disponibles pour cette activité.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO INSCRIPTION (USER, CODEANIM, DATEACT, DATEINSCRIP)
                                       VALUES (:user, :codeanim, :dateact, :dateinscrip)");
                $stmt->execute($key + ['dateinscrip' => date('Y-m-d')]);
                $change = -1;
            }
        }
    } else {
        $stmt = $pdo->prepare("DELETE FROM INSCRIPTION
                               WHERE USER = :user AND CODEANIM = :codeanim AND DATEACT = :dateact");
        $stmt->execute($key);
        // A place is given back only for a registration that was really removed (0 if not registered)
        $change = $stmt->rowCount();
    }

    if ($change !== 0) {
        $stmt = $pdo->prepare("UPDATE ANIMATION SET NBREPLACEANIM = NBREPLACEANIM + :nb WHERE CODEANIM = :codeanim");
        $stmt->execute(['nb' => $change, 'codeanim' => $codeAnim]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage()); // details go to the server log, not to the visitor
    die("Erreur lors du traitement. Réessayez plus tard.");
}

if ($refusal !== "") {
    die(htmlspecialchars($refusal) . ' <a href="' . $redirect . '">Retour</a>');
}

// Redirection vers la page appropriée
header("Location: $redirect");
exit;
