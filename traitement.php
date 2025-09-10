<?php
// Configuration pour la production
error_reporting(E_ALL);
ini_set('display_errors', 0); // Masquer les erreurs en production
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

// Fonction de log personnalisée
function logError($message) {
    $log_message = date('Y-m-d H:i:s') . " - ERREUR: " . $message . "\n";
    file_put_contents('error.log', $log_message, FILE_APPEND | LOCK_EX);
}

// Fonction de log général
function logMessage($message) {
    $log_message = date('Y-m-d H:i:s') . " - " . $message . "\n";
    file_put_contents('log.txt', $log_message, FILE_APPEND | LOCK_EX);
}

// Vérifier si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    logError("Tentative d'accès direct au script de traitement");
    header('Location: index.html');
    exit;
}

// Vérifier que les champs requis sont présents
if (!isset($_POST['nom']) || !isset($_POST['email']) || !isset($_POST['message'])) {
    logError("Champs manquants dans le formulaire");
    echo "Erreur : Tous les champs sont requis.";
    exit;
}

// Validation des données
$nom = trim($_POST['nom']);
$email = trim($_POST['email']);
$message = trim($_POST['message']);

// Récupérer la valeur de l'opt-in (case à cocher)
$optin = isset($_POST['optin']) && $_POST['optin'] === 'yes' ? 'Yes' : 'No';
logMessage("Données reçues - Nom: $nom, Email: $email, Opt-in: $optin");

if (empty($nom) || empty($email) || empty($message)) {
    logError("Champs vides dans le formulaire");
    echo "Erreur : Tous les champs sont requis.";
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    logError("Email invalide: " . $email);
    echo "Erreur : Adresse email invalide.";
    exit;
}

// Sécurisation des données
$nom = htmlspecialchars($nom, ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

// Configuration de la base de données MySQL pour OVH
$host = 'massinfmassi.mysql.db';
$dbname = 'massinfmassi';
$username = 'massinfmassi';
$password = 'Houstonrockets2611';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    logMessage("Connexion à la base de données réussie");
} catch(PDOException $e) {
    logError("Erreur de connexion à la base de données: " . $e->getMessage());
    echo "Erreur technique. Veuillez réessayer plus tard.";
    exit;
}

try {
    // Créer la table si elle n'existe pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS reponses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        message TEXT,
        optin ENUM('Yes', 'No') DEFAULT 'No',
        date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Vérifier si la colonne optin existe, sinon l'ajouter
    $checkColumn = $pdo->query("SHOW COLUMNS FROM reponses LIKE 'optin'");
    if ($checkColumn->rowCount() == 0) {
        $pdo->exec("ALTER TABLE reponses ADD COLUMN optin ENUM('Yes', 'No') DEFAULT 'No'");
        logMessage("Colonne optin ajoutée à la table reponses");
    }
    
    $stmt = $pdo->prepare("INSERT INTO reponses (nom, email, message, optin) VALUES (?, ?, ?, ?)");
    $result = $stmt->execute([$nom, $email, $message, $optin]);
    
    if ($result) {
        logMessage("Nouveau message enregistré de $nom ($email) - Opt-in: $optin");
        // Afficher la page de confirmation stylisée
        ?>
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Message envoyé - Merci !</title>
            <link href="https://fonts.googleapis.com/css2?family=SF+Pro+Display:wght@300;400;500;600;700&display=swap" rel="stylesheet">
            <link rel="stylesheet" href="style.css">
        </head>
        <body>
            <div class="container">
                <div class="success-container">
                    <div class="success-icon"></div>
                    <h1 class="success-title">Message envoyé !</h1>
                    <p class="success-message">
                        Merci pour votre message, <?php echo htmlspecialchars($nom); ?> !<br>
                        Nous vous répondrons dans les plus brefs délais.
                    </p>
                    
                    <div class="success-details">
                        <h3>Récapitulatif</h3>
                        <p><strong>Nom :</strong> <?php echo htmlspecialchars($nom); ?></p>
                        <p><strong>Email :</strong> <?php echo htmlspecialchars($email); ?></p>
                        <p><strong>Date :</strong> <?php echo date('d/m/Y à H:i'); ?></p>
                    </div>
                    
                    <a href="index.html" class="back-btn">
                        Retour au formulaire
                    </a>
                </div>
            </div>
        </body>
        </html>
        <?php
    } else {
        logError("Échec de l'insertion en base de données");
        // Afficher quand même la page de confirmation en cas d'erreur
        ?>
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Message envoyé - Merci !</title>
            <link href="https://fonts.googleapis.com/css2?family=SF+Pro+Display:wght@300;400;500;600;700&display=swap" rel="stylesheet">
            <link rel="stylesheet" href="style.css">
        </head>
        <body>
            <div class="container">
                <div class="success-container">
                    <div class="success-icon"></div>
                    <h1 class="success-title">Message envoyé !</h1>
                    <p class="success-message">
                        Merci pour votre message, <?php echo htmlspecialchars($nom); ?> !<br>
                        Nous vous répondrons dans les plus brefs délais.
                    </p>
                    
                    <div class="success-details">
                        <h3>Récapitulatif</h3>
                        <p><strong>Nom :</strong> <?php echo htmlspecialchars($nom); ?></p>
                        <p><strong>Email :</strong> <?php echo htmlspecialchars($email); ?></p>
                        <p><strong>Date :</strong> <?php echo date('d/m/Y à H:i'); ?></p>
                    </div>
                    
                    <a href="index.html" class="back-btn">
                        Retour au formulaire
                    </a>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
    
} catch(PDOException $e) {
    logError("Erreur lors de l'insertion en base: " . $e->getMessage());
    echo "Erreur technique. Veuillez réessayer plus tard.";
}
?>
