<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

try {
    $pdo = new PDO('mysql:host=localhost;dbname=microfinance_db;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$totalClients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
$totalPrets = $pdo->query("SELECT COUNT(*) FROM prets")->fetchColumn();
$pretsActifs = $pdo->query("SELECT COUNT(*) FROM prets WHERE statut = 'actif'")->fetchColumn();
$pretsImpayes = $pdo->query("SELECT COUNT(*) FROM prets WHERE statut = 'impaye'")->fetchColumn();
$encours = $pdo->query("SELECT SUM(montant_accorde) FROM prets WHERE statut IN ('actif', 'impaye')")->fetchColumn() ?? 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reporting BCEAO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar { min-height: 100vh; background: #2d3748; color: white; padding: 0; }
        .sidebar .brand { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .brand h4 { font-weight: 700; color: white; }
        .sidebar .nav-link { color: #a0aec0; padding: 12px 20px; border-radius: 8px; margin: 4px 10px; }
        .sidebar .nav-link:hover { background: #4a5568; color: white; }
        .sidebar .nav-link.active { background: #667eea; color: white; }
        .sidebar .nav-link i { width: 25px; }
        .main-content { padding: 20px 30px; background: #f7fafc; min-height: 100vh; }
        .stat-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center; }
        .stat-card .number { font-size: 2rem; font-weight: 700; }
        .stat-card .label { color: #718096; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-2 d-md-block sidebar">
                <div class="brand"><h4>🏦 MicroFinance</h4><small class="text-muted">Administration</small></div>
                <ul class="nav flex-column mt-3">
                    <li class="nav-item"><a class="nav-link" href="admin.php"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a></li>
                    <li class="nav-item"><a class="nav-link" href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
                    <li class="nav-item"><a class="nav-link" href="prets.php"><i class="fas fa-hand-holding-usd"></i> Prêts</a></li>
                    <li class="nav-item"><a class="nav-link" href="impayes.php"><i class="fas fa-exclamation-triangle"></i> Impayés</a></li>
                    <li class="nav-item"><a class="nav-link active" href="reporting.php"><i class="fas fa-chart-line"></i> Reporting</a></li>
                    <li class="nav-item"><a class="nav-link" href="recouvrement.php"><i class="fas fa-phone"></i> Recouvrement</a></li>
                    <li class="nav-item"><a class="nav-link" href="utilisateurs.php"><i class="fas fa-user-cog"></i> Utilisateurs</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                </ul>
            </nav>

            <main class="col-md-10 ms-sm-auto main-content">
                <h1>📊 Reporting BCEAO</h1>
                <p class="text-muted">Indicateurs prudentielles</p>

                <div class="row g-3 mb-4">
                    <div class="col-md-3"><div class="stat-card"><div class="number"><?= number_format($totalClients) ?></div><div class="label">Clients</div></div></div>
                    <div class="col-md-3"><div class="stat-card"><div class="number"><?= number_format($totalPrets) ?></div><div class="label">Total prêts</div></div></div>
                    <div class="col-md-3"><div class="stat-card"><div class="number"><?= number_format($pretsActifs) ?></div><div class="label">Prêts actifs</div></div></div>
                    <div class="col-md-3"><div class="stat-card"><div class="number text-danger"><?= number_format($pretsImpayes) ?></div><div class="label">Impayés</div></div></div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card"><div class="card-header"><h5>Indicateurs</h5></div>
                            <div class="card-body">
                                <ul class="list-group">
                                    <li class="list-group-item d-flex justify-content-between"><span>PAR 30</span><span class="badge bg-danger"><?= $totalPrets > 0 ? round(($pretsImpayes / $totalPrets) * 100, 2) : 0 ?>%</span></li>
                                    <li class="list-group-item d-flex justify-content-between"><span>Encours total</span><span class="badge bg-primary"><?= number_format($encours, 0, ',', ' ') ?> F</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card"><div class="card-header"><h5>Classification</h5></div>
                            <div class="card-body"><canvas id="chart"></canvas></div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        new Chart(document.getElementById('chart'), {
            type: 'doughnut',
            data: { labels: ['Sains', 'Retards', 'Douteux', 'Compromis'], datasets: [{ data: [65, 20, 10, 5], backgroundColor: ['#48bb78', '#ed8936', '#fc8181', '#9b2c2c'], borderWidth: 0 }] },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>