<?php
// =============================================
// EXPORT EXCEL - LISTE DES CLIENTS
// =============================================

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

try {
    $pdo = new PDO('mysql:host=localhost;dbname=microfinance_db;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Erreur de connexion : " . $e->getMessage());
}

// Récupérer tous les clients
$clients = $pdo->query("
    SELECT id, nom_complet, telephone, email, adresse, profession, nin, revenu_mensuel, statut, date_inscription 
    FROM clients 
    ORDER BY id
")->fetchAll();

// =============================================
// GÉNÉRER LE FICHIER CSV
// =============================================

// Nom du fichier
$filename = 'clients_' . date('Y-m-d') . '.csv';

// En-têtes HTTP pour le téléchargement
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Créer le fichier CSV
$output = fopen('php://output', 'w');

// Ajouter BOM pour UTF-8 (pour Excel)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// En-têtes des colonnes
fputcsv($output, [
    'ID',
    'Nom complet',
    'Téléphone',
    'Email',
    'Adresse',
    'Profession',
    'NINEA',
    'Revenu mensuel (FCFA)',
    'Statut',
    'Date d\'inscription'
]);

// Données
foreach ($clients as $c) {
    fputcsv($output, [
        $c['id'],
        $c['nom_complet'],
        $c['telephone'],
        $c['email'] ?? '',
        $c['adresse'] ?? '',
        $c['profession'] ?? '',
        $c['nin'] ?? '',
        $c['revenu_mensuel'] ?? 0,
        $c['statut'],
        date('d/m/Y', strtotime($c['date_inscription']))
    ]);
}

fclose($output);
exit;
?>