<?php
// =============================================
// DÉTAIL D'UN PRÊT AVEC ÉCHÉANCES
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

$pret_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($pret_id <= 0) {
    header('Location: prets.php');
    exit;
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
    header('Location: prets.php');
    exit;
}

// Récupérer les échéances
$echeances = $pdo->prepare("SELECT * FROM echeances WHERE pret_id = ? ORDER BY numero_echeance");
$echeances->execute([$pret_id]);
$echeances = $echeances->fetchAll();

// Si aucune échéance n'existe, les générer automatiquement
if (empty($echeances)) {
    $montant = $pret['montant_accorde'] ?? $pret['montant_demande'];
    $duree = $pret['duree_mois'];
    $taux = $pret['taux_interet_annuel'];
    $type = $pret['type_amortissement'] ?? 'constant';
    
    function genererEcheances($pret_id, $montant, $duree, $taux, $type, $pdo) {
        $taux_mensuel = ($taux / 100) / 12;
        $capital_restant = $montant;
        $amortissement_constant = $montant / $duree;
        
        for ($i = 1; $i <= $duree; $i++) {
            $interets = $capital_restant * $taux_mensuel;
            $capital = $amortissement_constant;
            $total = $capital + $interets;
            
            $date_echeance = date('Y-m-d', strtotime("+$i months"));
            $capital_restant -= $capital;
            if ($capital_restant < 0) $capital_restant = 0;
            
            $stmt = $pdo->prepare("INSERT INTO echeances 
                (pret_id, numero_echeance, date_echeance, montant_capital, montant_interets, 
                 montant_total, capital_restant, statut) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'a_payer')");
            
            $stmt->execute([
                $pret_id,
                $i,
                $date_echeance,
                round($capital, 2),
                round($interets, 2),
                round($total, 2),
                round($capital_restant, 2)
            ]);
        }
    }
    
    genererEcheances($pret_id, $montant, $duree, $taux, $type, $pdo);
    
    $echeances = $pdo->prepare("SELECT * FROM echeances WHERE pret_id = ? ORDER BY numero_echeance");
    $echeances->execute([$pret_id]);
    $echeances = $echeances->fetchAll();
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

// Récupérer l'historique des paiements
$paiements = $pdo->prepare("
    SELECT p.*, e.numero_echeance 
    FROM paiements p 
    JOIN echeances e ON p.echeance_id = e.id 
    WHERE p.client_id = ? 
    ORDER BY p.date_paiement DESC 
    LIMIT 50
");
$paiements->execute([$pret['client_id']]);
$paiements = $paiements->fetchAll();

foreach ($paiements as &$p) {
    if ($p['agent_id']) {
        $stmt = $pdo->prepare("SELECT nom, prenom FROM utilisateurs WHERE id = ?");
        $stmt->execute([$p['agent_id']]);
        $agent = $stmt->fetch();
        $p['agent_nom'] = $agent ? $agent['nom'] . ' ' . $agent['prenom'] : 'N/A';
    } else {
        $p['agent_nom'] = 'N/A';
    }
}

$success_message = isset($_GET['success']) ? $_GET['success'] : '';
$error_message = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail du prêt #<?= $pret_id ?> - MicroFinance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar { min-height: 100vh; background: #2d3748; color: white; padding: 0; }
        .sidebar .brand { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .brand h4 { font-weight: 700; color: white; }
        .sidebar .nav-link { color: #a0aec0; padding: 12px 20px; border-radius: 8px; margin: 4px 10px; transition: all 0.2s; text-decoration: none; display: block; }
        .sidebar .nav-link:hover { background: #4a5568; color: white; }
        .sidebar .nav-link.active { background: #667eea; color: white; }
        .sidebar .nav-link i { width: 25px; text-align: center; }
        .main-content { padding: 20px 30px; background: #f7fafc; min-height: 100vh; }
        .info-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); height: 100%; }
        .info-card .icon { font-size: 2rem; color: #667eea; }
        .info-card .number { font-size: 1.5rem; font-weight: 700; }
        .info-card .label { color: #718096; font-size: 0.85rem; }
        .table-custom { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .table-custom thead { background: #f7fafc; }
        .badge-statut { padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; }
        .badge-actif { background: #48bb78; color: white; }
        .badge-termine { background: #a0aec0; color: white; }
        .badge-impaye { background: #fc8181; color: white; }
        .badge-attente { background: #ed8936; color: white; }
        .badge-approuve { background: #4299e1; color: white; }
        .badge-rejete { background: #fc8181; color: white; }
        .badge-paye { background: #48bb78; color: white; }
        .badge-a_payer { background: #ed8936; color: white; }
        .badge-partiel { background: #4299e1; color: white; }
        .badge-score-A { background: #48bb78; color: white; }
        .badge-score-B { background: #68d391; color: white; }
        .badge-score-C { background: #ed8936; color: white; }
        .badge-score-D { background: #fc8181; color: white; }
        .badge-score-E { background: #9b2c2c; color: white; }
        .btn-paiement { background: #48bb78; color: white; border: none; padding: 8px 20px; border-radius: 8px; font-weight: 600; }
        .btn-paiement:hover { background: #38a169; color: white; }
        .btn-supprimer { background: #dc3545; color: white; border: none; padding: 2px 10px; border-radius: 5px; font-size: 0.75rem; }
        .btn-supprimer:hover { background: #c82333; color: white; }
        .btn-exporter { background: #dc3545; color: white; border: none; padding: 8px 20px; border-radius: 8px; font-weight: 600; }
        .btn-exporter:hover { background: #c82333; color: white; }
        .btn-excel { background: #28a745; color: white; border: none; padding: 8px 20px; border-radius: 8px; font-weight: 600; }
        .btn-excel:hover { background: #218838; color: white; }
        @media (max-width: 768px) { .sidebar { min-height: auto; } .main-content { padding: 15px; } }
        @media print {
            .sidebar, .btn, .btn-paiement, .btn-supprimer, .btn-exporter, .btn-excel, .no-print { display: none !important; }
            .main-content { padding: 0 !important; }
            .card { box-shadow: none !important; border: 1px solid #ddd; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-2 d-md-block sidebar">
                <div class="brand">
                    <h4>🏦 MicroFinance</h4>
                    <small class="text-muted">Administration</small>
                </div>
                <ul class="nav flex-column mt-3">
                    <li class="nav-item"><a class="nav-link" href="admin.php"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a></li>
                    <li class="nav-item"><a class="nav-link" href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
                    <li class="nav-item"><a class="nav-link active" href="prets.php"><i class="fas fa-hand-holding-usd"></i> Prêts</a></li>
                    <li class="nav-item"><a class="nav-link" href="impayes.php"><i class="fas fa-exclamation-triangle"></i> Impayés</a></li>
                    <li class="nav-item"><a class="nav-link" href="classification_bceao.php"><i class="fas fa-chart-line"></i> Classification BCEAO</a></li>
                    <li class="nav-item"><a class="nav-link" href="recouvrement.php"><i class="fas fa-phone"></i> Recouvrement</a></li>
                    <li class="nav-item"><a class="nav-link" href="utilisateurs.php"><i class="fas fa-user-cog"></i> Utilisateurs</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                </ul>
            </nav>

            <main class="col-md-10 ms-sm-auto main-content">
                
                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                    <div>
                        <h1 class="h3">📋 Détail du prêt #<?= $pret_id ?></h1>
                        <p class="text-muted">Client : <strong><?= htmlspecialchars($pret['nom_complet']) ?></strong> (<?= htmlspecialchars($pret['telephone']) ?>)</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 no-print">
                        <a href="paiement.php?pret_id=<?= $pret_id ?>" class="btn btn-paiement">
                            <i class="fas fa-money-bill me-2"></i>Paiement
                        </a>
                        <a href="export_excel_echeances.php?id=<?= $pret_id ?>" class="btn btn-excel">
                            <i class="fas fa-file-excel me-2"></i>Excel
                        </a>
                        <a href="export_pdf_pret_html.php?id=<?= $pret_id ?>" class="btn btn-exporter" target="_blank">
                            <i class="fas fa-file-pdf me-2"></i>PDF
                        </a>
                        <a href="prets.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Retour
                        </a>
                        <button class="btn btn-primary" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Imprimer
                        </button>
                    </div>
                </div>

                <!-- Cartes d'informations -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-6">
                        <div class="info-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Montant</div>
                                    <div class="number"><?= number_format($pret['montant_accorde'] ?? $pret['montant_demande'], 0, ',', ' ') ?> F</div>
                                </div>
                                <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="info-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Durée</div>
                                    <div class="number"><?= $pret['duree_mois'] ?> mois</div>
                                </div>
                                <div class="icon"><i class="fas fa-calendar-alt"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="info-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Taux d'intérêt</div>
                                    <div class="number"><?= $pret['taux_interet_annuel'] ?>%</div>
                                </div>
                                <div class="icon"><i class="fas fa-percent"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="info-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Statut</div>
                                    <div>
                                        <span class="badge-statut <?= $pret['statut'] === 'actif' ? 'badge-actif' : ($pret['statut'] === 'termine' ? 'badge-termine' : ($pret['statut'] === 'impaye' ? 'badge-impaye' : ($pret['statut'] === 'approuve' ? 'badge-approuve' : 'badge-attente'))) ?>">
                                            <?= $pret['statut'] ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="icon"><i class="fas fa-info-circle"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2ème ligne -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-6">
                        <div class="info-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Score de crédit</div>
                                    <div>
                                        <?php if ($pret['score_credit']): ?>
                                            <span class="badge badge-score-<?= $pret['score_credit'] ?>" style="font-size:1.1rem; padding:5px 15px;">
                                                <?= $pret['score_credit'] ?> (<?= $pret['probabilite_defaut'] ?>% défaut)
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">Non évalué</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="icon"><i class="fas fa-star"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="info-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Finalité</div>
                                    <div class="number" style="font-size:1rem;"><?= $pret['finalite'] ?? 'Non spécifiée' ?></div>
                                </div>
                                <div class="icon"><i class="fas fa-bullseye"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="info-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Date d'octroi</div>
                                    <div class="number" style="font-size:1rem;"><?= $pret['date_octroi'] ? date('d/m/Y', strtotime($pret['date_octroi'])) : 'Non octroyé' ?></div>
                                </div>
                                <div class="icon"><i class="fas fa-calendar-check"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="info-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Total à rembourser</div>
                                    <div class="number" style="font-size:1.2rem;">
                                        <?php 
                                        $total_a_rembourser = 0;
                                        foreach ($echeances as $e) {
                                            $total_a_rembourser += $e['montant_total'];
                                        }
                                        echo number_format($total_a_rembourser, 0, ',', ' ') . ' F';
                                        ?>
                                    </div>
                                </div>
                                <div class="icon"><i class="fas fa-coins"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Récapitulatif -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="info-card" style="border-left: 4px solid #48bb78;">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Déjà payé</div>
                                    <div class="number text-success"><?= number_format($total_paye, 0, ',', ' ') ?> F</div>
                                </div>
                                <div class="icon"><i class="fas fa-check-circle text-success"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-card" style="border-left: 4px solid #ed8936;">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Reste à payer</div>
                                    <div class="number text-warning"><?= number_format($total_restant, 0, ',', ' ') ?> F</div>
                                </div>
                                <div class="icon"><i class="fas fa-clock text-warning"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-card" style="border-left: 4px solid #fc8181;">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">En impayé</div>
                                    <div class="number text-danger"><?= number_format($total_impaye, 0, ',', ' ') ?> F</div>
                                </div>
                                <div class="icon"><i class="fas fa-exclamation-triangle text-danger"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tableau d'amortissement -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-table me-2"></i>Tableau d'amortissement</h5>
                        <span class="badge bg-secondary"><?= count($echeances) ?> échéances</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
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
                                    <?php foreach($echeances as $e): ?>
                                    <tr>
                                        <td><strong><?= $e['numero_echeance'] ?></strong></td>
                                        <td><?= date('d/m/Y', strtotime($e['date_echeance'])) ?></td>
                                        <td><?= number_format($e['montant_capital'], 0, ',', ' ') ?> F</td>
                                        <td><?= number_format($e['montant_interets'], 0, ',', ' ') ?> F</td>
                                        <td><strong><?= number_format($e['montant_total'], 0, ',', ' ') ?> F</strong></td>
                                        <td><?= number_format($e['capital_restant'], 0, ',', ' ') ?> F</td>
                                        <td>
                                            <span class="badge <?= $e['statut'] === 'paye' ? 'badge-paye' : ($e['statut'] === 'impaye' ? 'badge-impaye' : ($e['statut'] === 'partiel' ? 'badge-partiel' : 'badge-a_payer')) ?>">
                                                <?= $e['statut'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Historique des paiements -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Historique des paiements</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Échéance</th>
                                        <th>Montant</th>
                                        <th>Mode</th>
                                        <th>Référence</th>
                                        <th>Agent</th>
                                        <th class="no-print">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($paiements)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">
                                            <i class="fas fa-info-circle me-2"></i>Aucun paiement enregistré
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach($paiements as $p): ?>
                                        <tr>
                                            <td><?= date('d/m/Y H:i', strtotime($p['date_paiement'])) ?></td>
                                            <td>#<?= $p['numero_echeance'] ?></td>
                                            <td><strong><?= number_format($p['montant'], 0, ',', ' ') ?> F</strong></td>
                                            <td><span class="badge bg-info"><?= $p['mode_paiement'] ?></span></td>
                                            <td><?= htmlspecialchars($p['reference'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($p['agent_nom'] ?? 'N/A') ?></td>
                                            <td class="no-print">
                                                <a href="supprimer_paiement.php?id=<?= $p['id'] ?>&pret_id=<?= $pret_id ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   title="Supprimer ce paiement"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce paiement ?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>