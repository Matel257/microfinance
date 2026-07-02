<?php
// =============================================
// EXPORT PDF - VERSION HTML (SANS TCPDF)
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

// Calculer les totaux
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

// =============================================
// GÉNÉRER LE HTML DU PDF
// =============================================

function generatePDFHTML($pret, $echeances, $total_paye, $total_restant, $total_impaye) {
    ob_start();
    ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Tableau d'amortissement - Prêt #<?= $pret['id'] ?></title>
    <style>
        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #667eea;
            font-size: 24px;
            margin: 0;
        }
        .header h2 {
            color: #555;
            font-size: 18px;
            margin: 5px 0 0 0;
        }
        .info-section {
            margin-bottom: 20px;
        }
        .info-section h3 {
            background: #667eea;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 5px 20px;
            padding: 10px;
        }
        .info-grid .label {
            font-weight: bold;
            color: #555;
        }
        .info-grid .value {
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 11px;
        }
        table thead th {
            background: #667eea;
            color: white;
            padding: 8px 5px;
            text-align: center;
            border: 1px solid #667eea;
        }
        table tbody td {
            padding: 6px 5px;
            border: 1px solid #ddd;
            text-align: center;
        }
        table tbody tr:nth-child(even) {
            background: #f7f9fc;
        }
        table tbody tr.paye {
            background: #d4edda;
        }
        table tbody tr.impaye {
            background: #f8d7da;
        }
        .recap {
            margin-top: 20px;
            padding: 15px;
            background: #f7f9fc;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .recap h3 {
            margin: 0 0 10px 0;
            font-size: 14px;
        }
        .recap-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
        }
        .recap-item {
            padding: 10px;
            border-radius: 5px;
            text-align: center;
        }
        .recap-item.paye {
            background: #d4edda;
        }
        .recap-item.restant {
            background: #fff3cd;
        }
        .recap-item.impaye {
            background: #f8d7da;
        }
        .recap-item .montant {
            font-size: 18px;
            font-weight: bold;
        }
        .recap-item .label {
            font-size: 12px;
            color: #555;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .footer .date {
            color: #667eea;
        }
        @media print {
            .no-print { display: none; }
            body { margin: 10px; }
            .info-section h3 { background: #667eea !important; color: white !important; }
        }
    </style>
</head>
<body>

    <!-- En-tête -->
    <div class="header">
        <h1>🏦 MICROFINANCE SÉNÉGAL</h1>
        <h2>Tableau d'amortissement - Prêt #<?= $pret['id'] ?></h2>
        <p style="margin: 5px 0 0 0; color: #888;">Document généré le <?= date('d/m/Y à H:i') ?></p>
    </div>

    <!-- Informations -->
    <div class="info-section">
        <h3>📋 INFORMATIONS DU PRÊT</h3>
        <div class="info-grid">
            <span class="label">Client</span>
            <span class="value"><?= htmlspecialchars($pret['nom_complet']) ?></span>
            
            <span class="label">Téléphone</span>
            <span class="value"><?= htmlspecialchars($pret['telephone']) ?></span>
            
            <span class="label">Email</span>
            <span class="value"><?= htmlspecialchars($pret['email'] ?? 'Non renseigné') ?></span>
            
            <span class="label">Adresse</span>
            <span class="value"><?= htmlspecialchars($pret['adresse'] ?? 'Non renseignée') ?></span>
            
            <span class="label">Montant</span>
            <span class="value"><?= number_format($pret['montant_accorde'] ?? $pret['montant_demande'], 0, ',', ' ') ?> FCFA</span>
            
            <span class="label">Durée</span>
            <span class="value"><?= $pret['duree_mois'] ?> mois</span>
            
            <span class="label">Taux d'intérêt</span>
            <span class="value"><?= $pret['taux_interet_annuel'] ?> %</span>
            
            <span class="label">Statut</span>
            <span class="value"><?= $pret['statut'] ?></span>
            
            <span class="label">Score de crédit</span>
            <span class="value"><?= $pret['score_credit'] ?? 'Non évalué' ?></span>
        </div>
    </div>

    <!-- Tableau -->
    <div class="info-section">
        <h3>📊 TABLEAU D'AMORTISSEMENT</h3>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date échéance</th>
                    <th>Capital</th>
                    <th>Intérêts</th>
                    <th>Total</th>
                    <th>Capital restant</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($echeances as $e): ?>
                <tr class="<?= $e['statut'] === 'paye' ? 'paye' : ($e['statut'] === 'impaye' ? 'impaye' : '') ?>">
                    <td><?= $e['numero_echeance'] ?></td>
                    <td><?= date('d/m/Y', strtotime($e['date_echeance'])) ?></td>
                    <td><?= number_format($e['montant_capital'], 0, ',', ' ') ?></td>
                    <td><?= number_format($e['montant_interets'], 0, ',', ' ') ?></td>
                    <td><strong><?= number_format($e['montant_total'], 0, ',', ' ') ?></strong></td>
                    <td><?= number_format($e['capital_restant'], 0, ',', ' ') ?></td>
                    <td>
                        <?php if ($e['statut'] === 'paye'): ?>
                            <span style="color: green;">Payé</span>
                        <?php elseif ($e['statut'] === 'impaye'): ?>
                            <span style="color: red;">Impayé</span>
                        <?php elseif ($e['statut'] === 'partiel'): ?>
                            <span style="color: orange;">Partiel</span>
                        <?php else: ?>
                            <span style="color: #888;">À payer</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Récapitulatif -->
    <div class="recap">
        <h3>💰 RÉCAPITULATIF</h3>
        <div class="recap-grid">
            <div class="recap-item paye">
                <div class="montant"><?= number_format($total_paye, 0, ',', ' ') ?> FCFA</div>
                <div class="label">Déjà payé</div>
            </div>
            <div class="recap-item restant">
                <div class="montant"><?= number_format($total_restant, 0, ',', ' ') ?> FCFA</div>
                <div class="label">Reste à payer</div>
            </div>
            <div class="recap-item impaye">
                <div class="montant"><?= number_format($total_impaye, 0, ',', ' ') ?> FCFA</div>
                <div class="label">En impayé</div>
            </div>
        </div>
    </div>

    <!-- Pied de page -->
    <div class="footer">
        Document généré par MicroFinance Sénégal • <span class="date"><?= date('d/m/Y H:i') ?></span>
    </div>

</body>
</html>
    <?php
    return ob_get_clean();
}

// Générer le HTML
$html = generatePDFHTML($pret, $echeances, $total_paye, $total_restant, $total_impaye);

// =============================================
// AFFICHER LE HTML POUR IMPRESSION
// =============================================
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Export PDF - Prêt #<?= $pret_id ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1100px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .actions { margin-bottom: 20px; text-align: center; }
        .btn-print { background: #667eea; color: white; border: none; padding: 12px 30px; border-radius: 5px; font-size: 16px; cursor: pointer; }
        .btn-print:hover { background: #5a67d8; }
        .btn-print i { margin-right: 8px; }
        .btn-back { background: #6c757d; color: white; border: none; padding: 12px 30px; border-radius: 5px; font-size: 16px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-back:hover { background: #5a6268; color: white; }
        .info-print { text-align: center; color: #888; font-size: 14px; margin: 10px 0; }
        <?= $html ? '<style>' . $html . '</style>' : '' ?>
    </style>
</head>
<body>
    <div class="container">
        <div class="actions">
            <button class="btn-print" onclick="window.print()">
                <i class="fas fa-print"></i> Imprimer / Enregistrer en PDF
            </button>
            <a href="pret_detail.php?id=<?= $pret_id ?>" class="btn-back">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
        <div class="info-print">
            💡 Utilisez "Imprimer" puis choisissez "Enregistrer en PDF" comme destination
        </div>
        <hr>
        
        <!-- Contenu du PDF -->
        <?= $html ?>
    </div>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .actions { display: none !important; }
            .info-print { display: none !important; }
            hr { display: none !important; }
            .container { padding: 0 !important; box-shadow: none !important; background: white !important; }
            body { background: white !important; padding: 0 !important; }
        }
    </style>
</body>
</html>
<?php
exit;
?>