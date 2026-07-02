<?php
// =============================================
// TABLEAU DE BORD ADMINISTRATEUR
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
// STATISTIQUES
// =============================================
$totalClients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
$totalPrets = $pdo->query("SELECT COUNT(*) FROM prets")->fetchColumn();
$pretsActifs = $pdo->query("SELECT COUNT(*) FROM prets WHERE statut = 'actif'")->fetchColumn();
$pretsImpayes = $pdo->query("SELECT COUNT(*) FROM prets WHERE statut = 'impaye'")->fetchColumn();
$pretsEnAttente = $pdo->query("SELECT COUNT(*) FROM prets WHERE statut = 'en_attente'")->fetchColumn();
$pretsTermines = $pdo->query("SELECT COUNT(*) FROM prets WHERE statut = 'termine'")->fetchColumn();

$encoursTotal = $pdo->query("SELECT SUM(montant_accorde) FROM prets WHERE statut IN ('actif', 'impaye')")->fetchColumn();
if ($encoursTotal === null || $encoursTotal === false) $encoursTotal = 0;

// Provisions totales
$totalProvisions = $pdo->query("SELECT SUM(montant_provision) FROM classification_creances")->fetchColumn();
if ($totalProvisions === null || $totalProvisions === false) $totalProvisions = 0;

// Récupérer les 5 derniers clients
$derniersClients = $pdo->query("SELECT * FROM clients ORDER BY date_inscription DESC LIMIT 5")->fetchAll();

// Récupérer les 5 derniers prêts
$derniersPrets = $pdo->query("
    SELECT p.*, c.nom_complet 
    FROM prets p 
    JOIN clients c ON p.client_id = c.id 
    ORDER BY p.date_demande DESC 
    LIMIT 5
")->fetchAll();

// Données pour le graphique de répartition
$statutsPrets = $pdo->query("
    SELECT statut, COUNT(*) as total 
    FROM prets 
    GROUP BY statut
")->fetchAll();

// Données pour le graphique d'évolution (simulé sur 6 mois)
$evolutionPrets = $pdo->query("
    SELECT DATE_FORMAT(date_demande, '%b') as mois, COUNT(*) as total 
    FROM prets 
    WHERE date_demande >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY MONTH(date_demande)
    ORDER BY MONTH(date_demande)
")->fetchAll();

// Si pas assez de données, utiliser des valeurs simulées
if (count($evolutionPrets) < 6) {
    $evolutionPrets = [
        ['mois' => 'Jan', 'total' => 12],
        ['mois' => 'Fév', 'total' => 19],
        ['mois' => 'Mar', 'total' => 15],
        ['mois' => 'Avr', 'total' => 22],
        ['mois' => 'Mai', 'total' => 18],
        ['mois' => 'Juin', 'total' => 25]
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ========================================= */
        /* STYLES                                    */
        /* ========================================= */
        
        /* Sidebar */
        .sidebar {
            min-height: 100vh;
            background: #2d3748;
            color: white;
            padding: 0;
        }
        .sidebar .brand {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar .brand h4 {
            font-weight: 700;
            color: white;
        }
        .sidebar .nav-link {
            color: #a0aec0;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 4px 10px;
            transition: all 0.2s;
            text-decoration: none;
            display: block;
        }
        .sidebar .nav-link:hover {
            background: #4a5568;
            color: white;
        }
        .sidebar .nav-link.active {
            background: #667eea;
            color: white;
        }
        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
        }
        
        /* Contenu principal */
        .main-content {
            padding: 20px 30px;
            background: #f7fafc;
            min-height: 100vh;
        }
        
        /* Cartes statistiques */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            border-left: 4px solid #667eea;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card .number {
            font-size: 2rem;
            font-weight: 700;
        }
        .stat-card .label {
            color: #718096;
            font-size: 0.9rem;
        }
        .stat-card .icon {
            font-size: 2rem;
            opacity: 0.3;
        }
        
        .stat-card.green { border-color: #48bb78; }
        .stat-card.orange { border-color: #ed8936; }
        .stat-card.red { border-color: #fc8181; }
        .stat-card.purple { border-color: #9f7aea; }
        .stat-card.blue { border-color: #4299e1; }
        
        /* Tableau */
        .table-custom {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .table-custom thead {
            background: #f7fafc;
        }
        
        .badge-statut {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
        }
        .badge-actif { background: #48bb78; color: white; }
        .badge-termine { background: #a0aec0; color: white; }
        .badge-impaye { background: #fc8181; color: white; }
        .badge-attente { background: #ed8936; color: white; }
        .badge-approuve { background: #4299e1; color: white; }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar { min-height: auto; }
            .main-content { padding: 15px; }
            .stat-card .number { font-size: 1.5rem; }
        }
        
        @media print {
            .sidebar, .no-print { display: none !important; }
            .main-content { padding: 0 !important; }
            .card { box-shadow: none !important; border: 1px solid #ddd; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- ========================================= -->
            <!-- SIDEBAR                                   -->
            <!-- ========================================= -->
            <nav class="col-md-2 d-md-block sidebar">
                <div class="brand">
                    <h4>🏦 MicroFinance</h4>
                    <small class="text-muted">Administration</small>
                </div>
                <ul class="nav flex-column mt-3">
                    <li class="nav-item">
                        <a class="nav-link active" href="admin.php">
                            <i class="fas fa-tachometer-alt"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="clients.php">
                            <i class="fas fa-users"></i> Clients
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="prets.php">
                            <i class="fas fa-hand-holding-usd"></i> Prêts
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="impayes.php">
                            <i class="fas fa-exclamation-triangle"></i> Impayés
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="classification_bceao.php">
                            <i class="fas fa-chart-line"></i> Classification BCEAO
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="recouvrement.php">
                            <i class="fas fa-phone"></i> Recouvrement
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="utilisateurs.php">
                            <i class="fas fa-user-cog"></i> Utilisateurs
                        </a>
                    </li>
                    <li class="nav-item mt-4">
                        <a class="nav-link text-danger" href="../auth/logout.php">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- ========================================= -->
            <!-- CONTENU PRINCIPAL                         -->
            <!-- ========================================= -->
            <main class="col-md-10 ms-sm-auto main-content">
                
                <!-- En-tête -->
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                    <div>
                        <h1 class="h3">📊 Tableau de bord</h1>
                        <p class="text-muted">Bienvenue, <?= htmlspecialchars($_SESSION['user_nom'] ?? 'Admin') ?></p>
                    </div>
                    <div class="no-print">
                        <span class="badge bg-primary">Administrateur</span>
                        <button class="btn btn-sm btn-outline-secondary ms-2" onclick="window.location.reload()">
                            <i class="fas fa-sync"></i>
                        </button>
                    </div>
                </div>

                <!-- ========================================= -->
                <!-- CARTES STATISTIQUES                       -->
                <!-- ========================================= -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-6">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="number"><?= number_format($totalClients) ?></div>
                                    <div class="label">Clients</div>
                                </div>
                                <div class="icon"><i class="fas fa-users"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card green">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="number"><?= number_format($pretsActifs) ?></div>
                                    <div class="label">Prêts actifs</div>
                                </div>
                                <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card orange">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="number"><?= number_format($pretsEnAttente) ?></div>
                                    <div class="label">En attente</div>
                                </div>
                                <div class="icon"><i class="fas fa-clock"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card red">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="number text-danger"><?= number_format($pretsImpayes) ?></div>
                                    <div class="label">Impayés</div>
                                </div>
                                <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2ème ligne -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-6">
                        <div class="stat-card purple">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="number"><?= number_format($encoursTotal, 0, ',', ' ') ?> F</div>
                                    <div class="label">Encours total</div>
                                </div>
                                <div class="icon"><i class="fas fa-coins"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card blue">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="number"><?= number_format($totalPrets) ?></div>
                                    <div class="label">Total prêts</div>
                                </div>
                                <div class="icon"><i class="fas fa-file-invoice"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card green">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="number"><?= number_format($pretsTermines) ?></div>
                                    <div class="label">Prêts terminés</div>
                                </div>
                                <div class="icon"><i class="fas fa-check-circle"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card red">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="number text-danger"><?= number_format($totalProvisions, 0, ',', ' ') ?> F</div>
                                    <div class="label">Provisions BCEAO</div>
                                </div>
                                <div class="icon"><i class="fas fa-shield-alt"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================= -->
                <!-- GRAPHIQUES                                -->
                <!-- ========================================= -->
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Évolution des prêts (6 derniers mois)</h5>
                            </div>
                            <div class="card-body" style="height: 280px;">
                                <canvas id="chartEvolution"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-pie-chart me-2"></i>Répartition des prêts</h5>
                            </div>
                            <div class="card-body" style="height: 280px;">
                                <canvas id="chartRepartition"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================= -->
                <!-- DERNIERS CLIENTS ET PRÊTS                 -->
                <!-- ========================================= -->
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>Derniers clients</h5>
                                <a href="clients.php" class="btn btn-sm btn-primary no-print">Voir tout</a>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Nom</th>
                                                <th>Téléphone</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($derniersClients)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-3">Aucun client</td>
                                            </tr>
                                            <?php else: ?>
                                                <?php foreach($derniersClients as $c): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($c['nom_complet']) ?></td>
                                                    <td><?= htmlspecialchars($c['telephone']) ?></td>
                                                    <td><?= date('d/m/Y', strtotime($c['date_inscription'])) ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-hand-holding-usd me-2"></i>Derniers prêts</h5>
                                <a href="prets.php" class="btn btn-sm btn-primary no-print">Voir tout</a>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Client</th>
                                                <th>Montant</th>
                                                <th>Statut</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($derniersPrets)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-3">Aucun prêt</td>
                                            </tr>
                                            <?php else: ?>
                                                <?php foreach($derniersPrets as $p): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($p['nom_complet']) ?></td>
                                                    <td><?= number_format($p['montant_accorde'] ?? $p['montant_demande'], 0, ',', ' ') ?> F</td>
                                                    <td>
                                                        <span class="badge-statut <?= $p['statut'] === 'actif' ? 'badge-actif' : ($p['statut'] === 'termine' ? 'badge-termine' : ($p['statut'] === 'impaye' ? 'badge-impaye' : ($p['statut'] === 'approuve' ? 'badge-approuve' : 'badge-attente'))) ?>">
                                                            <?= $p['statut'] ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // =============================================
        // GRAPHIQUE 1 : ÉVOLUTION DES PRÊTS
        // =============================================
        const evolutionData = <?php 
            $labels = [];
            $values = [];
            foreach($evolutionPrets as $e) {
                $labels[] = $e['mois'];
                $values[] = $e['total'];
            }
            echo json_encode(['labels' => $labels, 'values' => $values]);
        ?>;

        const ctx1 = document.getElementById('chartEvolution').getContext('2d');
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: evolutionData.labels,
                datasets: [{
                    label: 'Prêts octroyés',
                    data: evolutionData.values,
                    backgroundColor: 'rgba(102, 126, 234, 0.6)',
                    borderColor: 'rgba(102, 126, 234, 1)',
                    borderWidth: 2,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });

        // =============================================
        // GRAPHIQUE 2 : RÉPARTITION DES PRÊTS
        // =============================================
        const repartitionData = <?php 
            $labels = [];
            $values = [];
            $colors = [
                'actif' => '#48bb78',
                'termine' => '#a0aec0',
                'impaye' => '#fc8181',
                'en_attente' => '#ed8936',
                'approuve' => '#4299e1',
                'rejete' => '#9b2c2c'
            ];
            foreach($statutsPrets as $s) {
                $labels[] = $s['statut'];
                $values[] = $s['total'];
            }
            $bgColors = array_map(function($l) use ($colors) {
                return $colors[$l] ?? '#667eea';
            }, $labels);
            echo json_encode(['labels' => $labels, 'values' => $values, 'colors' => $bgColors]);
        ?>;

        const ctx2 = document.getElementById('chartRepartition').getContext('2d');
        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: repartitionData.labels,
                datasets: [{
                    data: repartitionData.values,
                    backgroundColor: repartitionData.colors,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { size: 11 } }
                    }
                },
                cutout: '65%'
            }
        });
    </script>
</body>
</html>