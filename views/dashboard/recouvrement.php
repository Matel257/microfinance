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

$relances = $pdo->query("SELECT r.*, c.nom_complet FROM relances r JOIN clients c ON r.client_id = c.id ORDER BY r.date_relance DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Recouvrement</title>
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
        .table-custom { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .table-custom thead { background: #f7fafc; }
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
                    <li class="nav-item"><a class="nav-link" href="reporting.php"><i class="fas fa-chart-line"></i> Reporting</a></li>
                    <li class="nav-item"><a class="nav-link active" href="recouvrement.php"><i class="fas fa-phone"></i> Recouvrement</a></li>
                    <li class="nav-item"><a class="nav-link" href="utilisateurs.php"><i class="fas fa-user-cog"></i> Utilisateurs</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                </ul>
            </nav>

            <main class="col-md-10 ms-sm-auto main-content">
                <h1>📞 Recouvrement</h1>
                <p class="text-muted">Historique des relances</p>

                <div class="table-custom">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Client</th><th>Type</th><th>Statut</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php if (empty($relances)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Aucune relance</td></tr>
                            <?php else: ?>
                                <?php foreach($relances as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['nom_complet']) ?></td>
                                    <td><span class="badge bg-info"><?= $r['type_relance'] ?></span></td>
                                    <td><span class="badge <?= $r['statut'] === 'envoye' ? 'bg-success' : 'bg-warning' ?>"><?= $r['statut'] ?></span></td>
                                    <td><?= date('d/m/Y H:i', strtotime($r['date_relance'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>