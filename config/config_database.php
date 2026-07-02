<?php
// =============================================
// FICHIER DE CONFIGURATION DE LA BASE DE DONNÉES
// Emplacement : config/database.php
// =============================================

// Paramètres de connexion à la base
define('DB_HOST', 'localhost');
define('DB_NAME', 'microfinance_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Activer l'affichage des erreurs en développement
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Connexion à la base avec PDO
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    die("❌ Erreur de connexion à la base de données : " . $e->getMessage());
}

// =============================================
// FONCTIONS UTILITAIRES
// =============================================

// Échapper les caractères HTML (protection XSS)
function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Redirection
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Fonction de débogage
function debug($data) {
    echo "<pre style='background:#f4f4f4;padding:15px;border:1px solid #ddd;border-radius:5px;margin:10px;'>";
    print_r($data);
    echo "</pre>";
}

// Vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Vérifier si l'utilisateur est administrateur
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Vérifier un rôle spécifique
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Journaliser une action
function logAction($pdo, $userId, $action, $table = null, $recordId = null, $oldValues = null, $newValues = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO logs_audit 
            (utilisateur_id, action, table_concernee, id_enregistrement, anciennes_valeurs, nouvelles_valeurs, ip_adresse) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        $oldJson = $oldValues ? json_encode($oldValues) : null;
        $newJson = $newValues ? json_encode($newValues) : null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        return $stmt->execute([$userId, $action, $table, $recordId, $oldJson, $newJson, $ip]);
    } catch(Exception $e) {
        // Ne pas bloquer l'application si le log échoue
        return false;
    }
}

// Message de succès (pour vérifier que le fichier est bien chargé)
// echo "✅ Fichier config/database.php chargé avec succès !<br>";
?>