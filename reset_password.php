<?php
// =============================================
// RÉINITIALISATION DU MOT DE PASSE ADMIN
// Fichier : reset_password.php
// =============================================

// Connexion à la base
try {
    $pdo = new PDO('mysql:host=localhost;dbname=microfinance_db;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Erreur de connexion : " . $e->getMessage());
}

// Vérifier si l'admin existe
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = 'admin@microfinance.com'");
$stmt->execute();
$admin = $stmt->fetch();

if ($admin) {
    echo "✅ Admin trouvé dans la base !<br>";
    echo "Email : " . $admin['email'] . "<br>";
    echo "Nom : " . $admin['nom'] . " " . $admin['prenom'] . "<br>";
    echo "Mot de passe actuel (hashé) : " . $admin['mot_de_passe'] . "<br><br>";
    
    // Réinitialiser le mot de passe
    $nouveau_mot_de_passe = 'admin123';
    $hash = password_hash($nouveau_mot_de_passe, PASSWORD_DEFAULT);
    
    $update = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?");
    $update->execute([$hash, $admin['id']]);
    
    echo "✅ Mot de passe réinitialisé avec succès !<br>";
    echo "Nouveau mot de passe : <strong>admin123</strong><br>";
    echo "Nouveau hash : " . $hash . "<br>";
    
} else {
    echo "❌ Admin non trouvé dans la base.<br>";
    echo "Création de l'admin...<br><br>";
    
    // Créer l'admin
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    
    $insert = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone, role, statut) 
                             VALUES ('Admin', 'Système', 'admin@microfinance.com', ?, '771234567', 'admin', 'actif')");
    $insert->execute([$hash]);
    
    echo "✅ Admin créé avec succès !<br>";
    echo "Email : <strong>admin@microfinance.com</strong><br>";
    echo "Mot de passe : <strong>admin123</strong><br>";
    echo "Hash : " . $hash;
}

echo "<br><br><a href='views/auth/login.php'>Aller à la page de connexion</a>";
?>