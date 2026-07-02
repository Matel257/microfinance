<?php
// =============================================
// EXPORT PDF - TABLEAU D'AMORTISSEMENT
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
    SELECT p.*, c.nom_complet, c.telephone, c.email, c.adresse 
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
$echeances = $pdo->prepare("SELECT * FROM echeances WHERE pret_id = ? ORDER BY numero_echeance");
$echeances->execute([$pret_id]);
$echeances = $echeances->fetchAll();

if (empty($echeances)) {
    die("Aucune échéance trouvée pour ce prêt.");
}

// =============================================
// CHARGER TCPDF (CHEMIN CORRIGÉ)
// =============================================
require_once '../../vendor/tcpdf/tcpdf.php';

// =============================================
// CRÉER LE PDF
// =============================================

// Créer un nouveau document PDF
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Définir les informations du document
$pdf->SetCreator('MicroFinance Sénégal');
$pdf->SetAuthor('MicroFinance Sénégal');
$pdf->SetTitle('Tableau d\'amortissement - Prêt #' . $pret_id);
$pdf->SetSubject('Tableau d\'amortissement');
$pdf->SetKeywords('MicroFinance, Prêt, Amortissement, BCEAO');

// Supprimer les marges par défaut
$pdf->SetMargins(10, 10, 10);

// Ajouter une page
$pdf->AddPage();

// =============================================
// EN-TÊTE DU PDF
// =============================================

// Logo et titre
$pdf->SetFont('helvetica', 'B', 18);
$pdf->Cell(0, 10, 'MICROFINANCE SENEGAL', 0, 1, 'C');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 5, 'Tableau d\'amortissement', 0, 1, 'C');
$pdf->Ln(5);

// Ligne de séparation
$pdf->Line(10, 35, 200, 35);
$pdf->Ln(5);

// =============================================
// INFORMATIONS DU CLIENT ET DU PRÊT
// =============================================

$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(40, 7, 'INFORMATIONS', 0, 1);

$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(30, 6, 'Client :', 0, 0);
$pdf->Cell(0, 6, htmlspecialchars($pret['nom_complet']), 0, 1);

$pdf->Cell(30, 6, 'Telephone :', 0, 0);
$pdf->Cell(0, 6, htmlspecialchars($pret['telephone']), 0, 1);

$pdf->Cell(30, 6, 'Email :', 0, 0);
$pdf->Cell(0, 6, htmlspecialchars($pret['email'] ?? 'Non renseigné'), 0, 1);

$pdf->Cell(30, 6, 'Adresse :', 0, 0);
$pdf->Cell(0, 6, htmlspecialchars($pret['adresse'] ?? 'Non renseignée'), 0, 1);

$pdf->Ln(3);

$pdf->Cell(30, 6, 'Montant :', 0, 0);
$pdf->Cell(0, 6, number_format($pret['montant_accorde'] ?? $pret['montant_demande'], 0, ',', ' ') . ' FCFA', 0, 1);

$pdf->Cell(30, 6, 'Duree :', 0, 0);
$pdf->Cell(0, 6, $pret['duree_mois'] . ' mois', 0, 1);

$pdf->Cell(30, 6, 'Taux :', 0, 0);
$pdf->Cell(0, 6, $pret['taux_interet_annuel'] . '%', 0, 1);

$pdf->Cell(30, 6, 'Statut :', 0, 0);
$pdf->Cell(0, 6, $pret['statut'], 0, 1);

$pdf->Cell(30, 6, 'Score :', 0, 0);
$pdf->Cell(0, 6, $pret['score_credit'] ?? 'Non évalué', 0, 1);

$pdf->Ln(5);

// Ligne de séparation
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(5);

// =============================================
// TABLEAU DES ÉCHÉANCES
// =============================================

$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 7, 'TABLEAU D\'AMORTISSEMENT', 0, 1);
$pdf->Ln(3);

// En-têtes du tableau
$pdf->SetFont('helvetica', 'B', 8);
$pdf->SetFillColor(102, 126, 234);
$pdf->SetTextColor(255, 255, 255);

$pdf->Cell(15, 8, '#', 1, 0, 'C', true);
$pdf->Cell(30, 8, 'Date', 1, 0, 'C', true);
$pdf->Cell(35, 8, 'Capital', 1, 0, 'C', true);
$pdf->Cell(35, 8, 'Interets', 1, 0, 'C', true);
$pdf->Cell(35, 8, 'Total', 1, 0, 'C', true);
$pdf->Cell(35, 8, 'Capital Restant', 1, 1, 'C', true);

// Corps du tableau
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(245, 247, 250);
$pdf->SetFont('helvetica', '', 8);

$alternate = false;
foreach ($echeances as $e) {
    $fill = $alternate ? 1 : 0;
    $alternate = !$alternate;
    
    // Couleur de fond selon le statut
    if ($e['statut'] === 'paye') {
        $pdf->SetFillColor(200, 230, 200);
    } elseif ($e['statut'] === 'impaye') {
        $pdf->SetFillColor(255, 200, 200);
    } else {
        $pdf->SetFillColor($fill ? 240 : 255, $fill ? 240 : 255, $fill ? 240 : 255);
    }
    
    $pdf->Cell(15, 7, $e['numero_echeance'], 1, 0, 'C', true);
    $pdf->Cell(30, 7, date('d/m/Y', strtotime($e['date_echeance'])), 1, 0, 'C', true);
    $pdf->Cell(35, 7, number_format($e['montant_capital'], 0, ',', ' '), 1, 0, 'R', true);
    $pdf->Cell(35, 7, number_format($e['montant_interets'], 0, ',', ' '), 1, 0, 'R', true);
    $pdf->Cell(35, 7, number_format($e['montant_total'], 0, ',', ' '), 1, 0, 'R', true);
    $pdf->Cell(35, 7, number_format($e['capital_restant'], 0, ',', ' '), 1, 1, 'R', true);
}

$pdf->Ln(5);

// =============================================
// RÉCAPITULATIF DES PAIEMENTS
// =============================================

$total_paye = 0;
$total_restant = 0;
$total_impaye = 0;
foreach ($echeances as $e) {
    if ($e['statut'] === 'paye') {
        $total_paye += $e['montant_total'];
    } elseif ($e['statut'] === 'impaye') {
        $total_impaye += $e['montant_total'] - $e['montant_paye'];
    } else {
        $total_restant += $e['montant_total'] - $e['montant_paye'];
    }
}

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(80, 7, 'RECAPITULATIF', 0, 1);
$pdf->SetFont('helvetica', '', 9);

$pdf->Cell(50, 6, 'Montant deja paye :', 0, 0);
$pdf->Cell(0, 6, number_format($total_paye, 0, ',', ' ') . ' FCFA', 0, 1);

$pdf->Cell(50, 6, 'Reste a payer :', 0, 0);
$pdf->Cell(0, 6, number_format($total_restant, 0, ',', ' ') . ' FCFA', 0, 1);

$pdf->Cell(50, 6, 'En impaye :', 0, 0);
$pdf->Cell(0, 6, number_format($total_impaye, 0, ',', ' ') . ' FCFA', 0, 1);

// =============================================
// PIED DE PAGE
// =============================================

$pdf->Ln(10);
$pdf->SetFont('helvetica', 'I', 7);
$pdf->SetY(-20);
$pdf->Cell(0, 5, 'Document genere par MicroFinance Sénégal - ' . date('d/m/Y H:i'), 0, 0, 'C');
$pdf->Cell(0, 5, 'Page ' . $pdf->getPageNum() . '/' . $pdf->getAliasNbPages(), 0, 0, 'R');

// =============================================
// SORTIE DU PDF
// =============================================

// Fermer et sortir le PDF
$pdf->Output('Tableau_amortissement_Pret_' . $pret_id . '.pdf', 'D');
exit;
?>