<?php
// =============================================
// CLASSIFICATION BCEAO ET PROVISIONS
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

// =============================================
// FONCTIONS DE CLASSIFICATION BCEAO
// =============================================

function calculerJoursRetard($date_echeance) {
    $date_actuelle = new DateTime();
    $date_echeance = new DateTime($date_echeance);
    $diff = $date_actuelle->diff($date_echeance);
    return $diff->days;
}

function getCategorieBCEAO($jours_retard) {
    if ($jours_retard <= 0) return ['categorie' => 'Sain', 'taux_provision' => 0];
    elseif ($jours_retard <= 30) return ['categorie' => 'Retard_1_30', 'taux_provision' => 1];
    elseif ($jours_retard <= 90) return ['categorie' => 'Retard_31_90', 'taux_provision' => 20];
    elseif ($jours_retard <= 180) return ['categorie' => 'Retard_91_180', 'taux_provision' => 50];
    elseif ($jours_retard <= 365) return ['categorie' => 'Douteux', 'taux_provision' => 75];
    else return ['categorie' => 'Compromis', 'taux_provision' => 100];
}

// =============================================
// TRAITEMENT : CLASSER TOUS LES PRÊTS
// =============================================
$message = '';
$message_type = '';

if (isset($_GET['action']) && $_GET['action'] === 'classer') {
    try {
        // Récupérer tous les prêts actifs
        $prets = $pdo->query("SELECT * FROM prets WHERE statut IN ('actif', 'impaye')")->fetchAll();
        $compteur = 0;
        
        foreach ($prets as $pret) {
            // Récupérer la dernière échéance impayée
            $stmt = $pdo->prepare("
                SELECT * FROM echeances 
                WHERE pret_id = ? AND statut != 'paye' 
                ORDER BY date_echeance ASC 
                LIMIT 1
            ");
            $stmt->execute([$pret['id']]);
            $echeance = $stmt->fetch();
            
            if ($echeance) {
                $jours_retard = calculerJoursRetard($echeance['date_echeance']);
                $classification = getCategorieBCEAO($jours_retard);
                
                // Calculer la provision
                $montant_restant = $echeance['montant_total'] - $echeance['montant_paye'];
                $montant_provision = ($montant_restant * $classification['taux_provision']) / 100;
                
                // Insérer ou mettre à jour la classification
                $stmt = $pdo->prepare("
                    INSERT INTO classification_creances 
                    (pret_id, date_classification, jours_retard, categorie, taux_provision, montant_provision) 
                    VALUES (?, CURDATE(), ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $pret['id'],
                    $jours_retard,
                    $classification['categorie'],
                    $classification['taux_provision'],
                    $montant_provision
                ]);
                
                // Mettre à jour le statut du prêt si nécessaire
                if ($jours_retard > 0 && $pret['statut'] !== 'impaye') {
                    $update = $pdo->prepare("UPDATE prets SET statut = 'impaye' WHERE id = ?");
                    $update->execute([$pret['id']]);
                }
                
                $compteur++;
            }
        }
        
        $message = "✅ $compteur prêt(s) classés avec succès !";
        $message_type = 'success';
        
    } catch(PDOException $e) {
        $message = "❌ Erreur : " . $e->getMessage();
        $message_type = 'danger';
    }
}

// =============================================
// RÉCUPÉRER LES STATISTIQUES DE CLASSIFICATION
// =============================================

// Total des prêts
$totalPrets = $pdo->query("SELECT COUNT(*) FROM prets")->fetchColumn();

// Répartition par catégorie
$categories = $pdo->query("
    SELECT categorie, COUNT(*) as total, SUM(montant_provision) as provisions 
    FROM classification_creances 
    GROUP BY categorie
")->fetchAll();

// Dernières classifications
$dernieresClassifications = $pdo->query("
    SELECT c.*, p.montant_accorde, cl.nom_complet 
    FROM classification_creances c 
    JOIN prets p ON c.pret_id = p.id 
    JOIN clients cl ON p.client_id = cl.id 
    ORDER BY c.date_classification DESC 
    LIMIT 20
")->fetchAll();

// Total des provisions
$totalProvisions = $pdo->query("SELECT SUM(montant_provision) FROM classification_creances")->fetchColumn();
if ($totalProvisions === null) $totalProvisions = 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classification BCEAO - MicroFinance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar { min-height: 100vh; background: #2d3748; color: white; padding: 0; }
        .sidebar .brand { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .brand h4 { font-weight: 700; color: white; }
        .sidebar .nav-link { color: #a0aec0; padding: 12px 20px; border-radius: 8px; margin: 4px 10px; transition: all 0.2s; text-decoration: none; display: block; }
        .sidebar .nav-link:hover { background: #4a5568; color: white; }
        .sidebar .nav-link.active { background: #667eea; color: white; }
        .sidebar .nav-link i { width: 25px; text-align: center; }
        .main-content { padding: 20px 30px; background: #f7fafc; min-height: 100vh; }
        .btn-classer { background: #667eea; color: white; border: none; padding: 10px 25px; border-radius: 8px; font-weight: 600; }
        .btn-classer:hover { background: #5a67d8; color: white; }
        .stat-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center; }
        .stat-card .number { font-size: 2rem; font-weight: 700; }
        .stat-card .label { color: #718096; font-size: 0.9rem; }
        .table-custom { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .table-custom thead { background: #f7fafc; }
        .badge-categorie { padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; }
        .badge-sain { background: #48bb78; color: white; }
        .badge-retard { background: #ed8936; color: white; }
        .badge-douteux { background: #fc8181; color: white; }
        .badge-compromis { background: #9b2c2c; color: white; }
        @media (max-width: 768px) { .sidebar { min-height: auto; } .main-content { padding: 15px; } }
        @media print {
            .sidebar, .no-print { display: none !important; }
            .main-content { padding: 0 !important; }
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
                    <li class="nav-item"><a class="nav-link" href="prets.php"><i class="fas fa-hand-holding-usd"></i> Prêts</a></li>
                    <li class="nav-item"><a class="nav-link" href="impayes.php"><i class="fas fa-exclamation-triangle"></i> Impayés</a></li>
                    <li class="nav-item"><a class="nav-link active" href="classification_bceao.php"><i class="fas fa-chart-line"></i> Classification BCEAO</a></li>
                    <li class="nav-item"><a class="nav-link" href="recouvrement.php"><i class="fas fa-phone"></i> Recouvrement</a></li>
                    <li class="nav-item"><a class="nav-link" href="utilisateurs.php"><i class="fas fa-user-cog"></i> Utilisateurs</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                </ul>
            </nav>

            <main class="col-md-10 ms-sm-auto main-content">
                
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                    <div>
                        <h1 class="h3">📊 Classification BCEAO</h1>
                        <p class="text-muted">Classification des créances et calcul des provisions</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 no-print">
                        <a href="classification_bceao.php?action=classer" class="btn btn-classer" onclick="return confirm('Lancer la classification de tous les prêts ?')">
                            <i class="fas fa-sync me-2"></i>Classer les prêts
                        </a>
                        <button class="btn btn-success" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Imprimer
                        </button>
                    </div>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
                        <?= $message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistiques -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-6">
                        <div class="stat-card">
                            <div class="number"><?= number_format($totalPrets) ?></div>
                            <div class="label">Total des prêts</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card">
                            <div class="number text-success"><?= number_format($totalProvisions, 0, ',', ' ') ?> F</div>
                            <div class="label">Total des provisions</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card">
                            <div class="number text-warning">
                                <?php 
                                $sains = 0;
                                foreach ($categories as $c) {
                                    if ($c['categorie'] === 'Sain') $sains = $c['total'];
                                }
                                echo $sains;
                                ?>
                            </div>
                            <div class="label">Prêts sains</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card">
                            <div class="number text-danger">
                                <?php 
                                $risques = 0;
                                foreach ($categories as $c) {
                                    if ($c['categorie'] !== 'Sain') $risques += $c['total'];
                                }
                                echo $risques;
                                ?>
                            </div>
                            <div class="label">Prêts à risque</div>
                        </div>
                    </div>
                </div>

                <!-- Graphique -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-pie-chart me-2"></i>Répartition par catégorie</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="chartClassification"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-coins me-2"></i>Provisions par catégorie</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="chartProvisions"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Détail des classifications -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Dernières classifications</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Prêt</th>
                                        <th>Jours retard</th>
                                        <th>Catégorie</th>
                                        <th>Taux provision</th>
                                        <th>Provision</th>
                                        <th>Date classification</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($dernieresClassifications)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Aucune classification effectuée. Cliquez sur "Classer les prêts".
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach($dernieresClassifications as $c): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($c['nom_complet']) ?></td>
                                            <td><?= number_format($c['montant_accorde'] ?? 0, 0, ',', ' ') ?> F</td>
                                            <td><?= $c['jours_retard'] ?> jours</td>
                                            <td>
                                                <span class="badge-categorie <?= $c['categorie'] === 'Sain' ? 'badge-sain' : ($c['categorie'] === 'Douteux' ? 'badge-douteux' : ($c['categorie'] === 'Compromis' ? 'badge-compromis' : 'badge-retard')) ?>">
                                                    <?= $c['categorie'] ?>
                                                </span>
                                            </td>
                                            <td><?= $c['taux_provision'] ?>%</td>
                                            <td><strong><?= number_format($c['montant_provision'], 0, ',', ' ') ?> F</strong></td>
                                            <td><?= date('d/m/Y', strtotime($c['date_classification'])) ?></td>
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
    <script>
        // Données pour les graphiques
        <?php
        $labels = [];
        $values = [];
        $provisions = [];
        foreach ($categories as $c) {
            $labels[] = $c['categorie'];
            $values[] = $c['total'];
            $provisions[] = $c['provisions'];
        }
        ?>
        const labels = <?= json_encode($labels) ?>;
        const values = <?= json_encode($values) ?>;
        const provisions = <?= json_encode($provisions) ?>;

        // Couleurs
        const colors = {
            'Sain': '#48bb78',
            'Retard_1_30': '#ed8936',
            'Retard_31_90': '#fc8181',
            'Retard_91_180': '#fc8181',
            'Douteux': '#9b2c2c',
            'Compromis': '#742a2a'
        };

        const bgColors = labels.map(l => colors[l] || '#667eea');

        // Graphique 1 : Répartition
        const ctx1 = document.getElementById('chartClassification').getContext('2d');
        new Chart(ctx1, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: bgColors,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom' }
                },
                cutout: '60%'
            }
        });

        // Graphique 2 : Provisions
        const ctx2 = document.getElementById('chartProvisions').getContext('2d');
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Provisions (FCFA)',
                    data: provisions,
                    backgroundColor: bgColors,
                    borderColor: '#2d3748',
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' F';
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>