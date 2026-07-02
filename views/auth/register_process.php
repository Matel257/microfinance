<?php
// views/auth/register_process.php
session_start();

// Connexion à la base
$host = 'localhost';
$dbname = 'microfinance_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ATTR_ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Erreur de connexion : " . $e->getMessage());
}

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

// Récupérer les données
$nom = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$email = trim($_POST['email'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');
$mot_de_passe = $_POST['mot_de_passe'] ?? '';
$confirmation = $_POST['confirmation'] ?? '';

// Vérifier que les champs obligatoires sont remplis
if (empty($nom) || empty($prenom) || empty($email) || empty($mot_de_passe)) {
    header('Location: register.php?error=Veuillez remplir tous les champs obligatoires');
    exit;
}

// Vérifier que l'email est valide
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: register.php?error=Email invalide');
    exit;
}

// Vérifier que les mots de passe correspondent
if ($mot_de_passe !== $confirmation) {
    header('Location: register.php?error=Les mots de passe ne correspondent pas');
    exit;
}

// Vérifier que le mot de passe est assez long
if (strlen($mot_de_passe) < 6) {
    header('Location: register.php?error=Le mot de passe doit contenir au moins 6 caractères');
    exit;
}

// Vérifier si l'email existe déjà
$stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetchColumn() > 0) {
    header('Location: register.php?error=Cet email est déjà utilisé');
    exit;
}

// =========================================
// HASHER LE MOT DE PASSE AVEC PASSWORD_HASH
// =========================================
$mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);

// Insérer l'utilisateur
try {
    $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role, statut) 
                           VALUES (?, ?, ?, ?, ?, 'client', 'actif')");
    $stmt->execute([$nom, $prenom, $email, $telephone, $mot_de_passe_hash]);
    
    header('Location: login.php?success=Inscription réussie ! Vous pouvez maintenant vous connecter.');
    exit;
} catch(PDOException $e) {
    header('Location: register.php?error=Erreur : ' . $e->getMessage());
    exit;
}
?>