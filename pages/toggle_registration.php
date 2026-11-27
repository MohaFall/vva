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

try {
    if ($action === 'register') {
        // Inscription
        $sql = "INSERT INTO INSCRIPTION (USER, CODEANIM, DATEACT, DATEINSCRIP) 
                VALUES (:user, :codeanim, :dateact, :dateinscrip)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user' => $_SESSION['user_id'],
            'codeanim' => $codeAnim,
            'dateact' => $dateAct,
            'dateinscrip' => date('Y-m-d'),
        ]);

        //Mis à jour du nombre d'inscription à cette activité
        $sqlUpdate = "UPDATE activite SET nbInscription = nbInscription + 1 WHERE CODEANIM = :codeanim AND DATEACT = :dateact";
        $stmt = $pdo->prepare($sqlUpdate);
        $stmt->execute([
            'codeanim' => $codeAnim,
            'dateact' => $dateAct,
        ]);

        // Mise à jour des places disponibles
        $sqlUpdate = "UPDATE ANIMATION SET NBREPLACEANIM = NBREPLACEANIM - 1 WHERE CODEANIM = :codeanim";
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute(['codeanim' => $codeAnim]);

        echo "Inscription réussie !";
    } elseif ($action === 'unregister') {
        // Désinscription
        $sql = "DELETE FROM INSCRIPTION WHERE USER = :user AND CODEANIM = :codeanim AND DATEACT = :dateact";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'user' => $_SESSION['user_id'],
            'codeanim' => $codeAnim,
            'dateact' => $dateAct,
        ]);

        //Mis à jour du nombre d'inscription à cette activité
        $sqlUpdate = "UPDATE activite SET nbInscription = nbInscription - 1 WHERE CODEANIM = :codeanim AND DATEACT = :dateact";
        $stmt = $pdo->prepare($sqlUpdate);
        $stmt->execute([
            'codeanim' => $codeAnim,
            'dateact' => $dateAct,
        ]);

        // Mise à jour des places disponibles
        $sqlUpdate = "UPDATE ANIMATION SET NBREPLACEANIM = NBREPLACEANIM + 1 WHERE CODEANIM = :codeanim";
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute(['codeanim' => $codeAnim]);

        echo "Désinscription réussie !";
    } else {
        die("Erreur : action non reconnue.");
    }
} catch (PDOException $e) {
    die("Erreur lors du traitement : " . $e->getMessage());
}

// Redirection vers la page appropriée
header("Location: $redirect");
exit;
