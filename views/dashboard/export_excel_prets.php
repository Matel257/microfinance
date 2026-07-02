<?php
// =============================================
// EXPORT EXCEL - LISTE DES PRÊTS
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

// Récupérer tous les prêts
$prets = $pdo->query("
    SELECT 
        p.id,
        c.nom_complet as client,
        p.montant_demande,
        p.montant_accorde,
        p.duree_mois,
        p.taux_interet_annuel,
        p.finalite,
        p.statut,
        p.score_credit,
        p.probabilite_defaut,
        DATE_FORMAT(p.date_demande, '%d/%m/%Y') as date_demande,
        DATE_FORMAT(p.date_octroi, '%d/%m/%Y') as date_octroi
    FROM prets p
    JOIN clients c ON p.client_id = c.id
    ORDER BY p.id DESC
")->fetchAll();

// Nom du fichier
$filename = 'prets_' . date('Y-m-d') . '.csv';

// En-têtes HTTP
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// BOM UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// En-têtes
fputcsv($output, [
    'ID',
    'Client',
    'Montant demandé (FCFA)',
    'Montant accordé (FCFA)',
    'Durée (mois)',
    'Taux (%)',
    'Finalité',
    'Statut',
    'Score',
    'Probabilité défaut (%)',
    'Date demande',
    'Date octroi'
]);

// Données
foreach ($prets as $p) {
    fputcsv($output, [
        $p['id'],
        $p['client'],
        $p['montant_demande'],
        $p['montant_accorde'] ?? $p['montant_demande'],
        $p['duree_mois'],
        $p['taux_interet_annuel'],
        $p['finalite'] ?? '',
        $p['statut'],
        $p['score_credit'] ?? '',
        $p['probabilite_defaut'] ?? '',
        $p['date_demande'],
        $p['date_octroi'] ?? ''
    ]);
}

fclose($output);
exit;
?>