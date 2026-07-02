<?php
// =============================================
// EXPORT EXCEL - ÉCHÉANCES D'UN PRÊT
// =============================================

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$pret_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($pret_id <= 0) {
    die("ID de prêt invalide.");
}

try {
    $pdo = new PDO('mysql:host=localhost;dbname=microfinance_db;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Erreur de connexion : " . $e->getMessage());
}

// Récupérer les infos du prêt
$stmt = $pdo->prepare("
    SELECT p.*, c.nom_complet as client 
    FROM prets p 
    JOIN clients c ON p.client_id = c.id 
    WHERE p.id = ?
");
$stmt->execute([$pret_id]);
$pret = $stmt->fetch();

if (!$pret) {
    die("Prêt non trouvé.");
}

// Récupérer les échéances
$echeances = $pdo->prepare("
    SELECT 
        numero_echeance,
        DATE_FORMAT(date_echeance, '%d/%m/%Y') as date_echeance,
        montant_capital,
        montant_interets,
        montant_total,
        capital_restant,
        statut,
        montant_paye
    FROM echeances 
    WHERE pret_id = ? 
    ORDER BY numero_echeance
");
$echeances->execute([$pret_id]);
$echeances = $echeances->fetchAll();

if (empty($echeances)) {
    die("Aucune échéance trouvée pour ce prêt.");
}

// Nom du fichier
$filename = 'echeances_pret_' . $pret_id . '_' . date('Y-m-d') . '.csv';

// En-têtes HTTP
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// BOM UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// En-têtes
fputcsv($output, [
    'Prêt #' . $pret_id . ' - ' . $pret['client'],
    'Tableau d\'amortissement'
]);

// Ligne vide
fputcsv($output, []);

// En-têtes du tableau
fputcsv($output, [
    '#',
    'Date échéance',
    'Capital (FCFA)',
    'Intérêts (FCFA)',
    'Total (FCFA)',
    'Capital restant (FCFA)',
    'Statut',
    'Montant payé (FCFA)'
]);

// Données
foreach ($echeances as $e) {
    fputcsv($output, [
        $e['numero_echeance'],
        $e['date_echeance'],
        number_format($e['montant_capital'], 0, ',', ' '),
        number_format($e['montant_interets'], 0, ',', ' '),
        number_format($e['montant_total'], 0, ',', ' '),
        number_format($e['capital_restant'], 0, ',', ' '),
        $e['statut'],
        number_format($e['montant_paye'] ?? 0, 0, ',', ' ')
    ]);
}

fclose($output);
exit;
?>