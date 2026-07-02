<?php
// =============================================
// TRAITEMENT DE LA CONNEXION
// Fichier : views/auth/login_process.php
// =============================================

// Démarrer la session
session_start();

// =============================================
// CONNEXION À LA BASE DE DONNÉES
// =============================================
try {
    $pdo = new PDO('mysql:host=localhost;dbname=microfinance_db;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Erreur de connexion à la base de données : " . $e->getMessage());
}

// =============================================
// VÉRIFICATION DE LA REQUÊTE (POST)
// =============================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// =============================================
// RÉCUPÉRATION ET NETTOYAGE DES DONNÉES
// =============================================
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$mot_de_passe = isset($_POST['mot_de_passe']) ? $_POST['mot_de_passe'] : '';

// Vérifier que les champs ne sont pas vides
if (empty($email) || empty($mot_de_passe)) {
    header('Location: login.php?error=Veuillez remplir tous les champs');
    exit;
}

// =============================================
// RECHERCHE DE L'UTILISATEUR DANS LA BASE
// =============================================
try {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    header('Location: login.php?error=Erreur technique lors de la recherche');
    exit;
}

// =============================================
// VÉRIFICATION : UTILISATEUR EXISTE ?
// =============================================
if (!$user) {
    header('Location: login.php?error=Email ou mot de passe incorrect');
    exit;
}

// =============================================
// VÉRIFICATION : MOT DE PASSE CORRECT ?
// =============================================
if (!password_verify($mot_de_passe, $user['mot_de_passe'])) {
    header('Location: login.php?error=Email ou mot de passe incorrect');
    exit;
}

// =============================================
// VÉRIFICATION : COMPTE ACTIF ?
// =============================================
if ($user['statut'] !== 'actif') {
    header('Location: login.php?error=Votre compte est désactivé. Contactez l\'administrateur.');
    exit;
}

// =============================================
// CONNEXION RÉUSSIE - CRÉATION DE LA SESSION
// =============================================

// Stocker les informations de l'utilisateur dans la session
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_nom'] = $user['nom'] . ' ' . $user['prenom'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_telephone'] = $user['telephone'];

// Mettre à jour la date de dernière connexion
try {
    $update = $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = :id");
    $update->execute(['id' => $user['id']]);
} catch(PDOException $e) {
    // Ne pas bloquer la connexion si la mise à jour échoue
}

// =============================================
// REDIRECTION SELON LE RÔLE
// =============================================
switch($user['role']) {
    case 'admin':
        header('Location: ../dashboard/admin.php');
        break;
    case 'agent_credit':
        header('Location: ../dashboard/agent.php');
        break;
    case 'agent_recouvrement':
        header('Location: ../dashboard/recouvrement.php');
        break;
    default:
        header('Location: ../dashboard/client.php');
}
exit;
?>