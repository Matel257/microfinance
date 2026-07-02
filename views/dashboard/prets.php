<?php
// =============================================
// GESTION DES PRÊTS
// =============================================

// Activer l'affichage des erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

// Récupérer les prêts
$prets = $pdo->query("
    SELECT p.*, c.nom_complet, c.telephone 
    FROM prets p 
    JOIN clients c ON p.client_id = c.id 
    ORDER BY p.date_demande DESC
")->fetchAll();

// Récupérer les clients pour le formulaire
$clients = $pdo->query("SELECT id, nom_complet, telephone FROM clients WHERE statut = 'actif' ORDER BY nom_complet")->fetchAll();

// Fonction de scoring
function calculerScore($client_id, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$client_id]);
    $client = $stmt->fetch();
    
    if (!$client) return ['score' => 'E', 'probabilite' => 90];
    
    $score = 0;
    $revenu = $client['revenu_mensuel'] ?? 0;
    if ($revenu >= 1000000) $score += 30;
    elseif ($revenu >= 500000) $score += 25;
    elseif ($revenu >= 300000) $score += 20;
    elseif ($revenu >= 100000) $score += 10;
    else $score += 5;
    
    $score += 15;
    
    $profession = strtolower($client['profession'] ?? '');
    $professions_stables = ['commerçant', 'fonctionnaire', 'ingénieur', 'médecin', 'avocat'];
    foreach ($professions_stables as $p) {
        if (strpos($profession, $p) !== false) { $score += 20; break; }
    }
    
    $score += 10;
    
    if ($score >= 80) { $grade = 'A'; $probabilite = 5; }
    elseif ($score >= 65) { $grade = 'B'; $probabilite = 15; }
    elseif ($score >= 50) { $grade = 'C'; $probabilite = 30; }
    elseif ($score >= 35) { $grade = 'D'; $probabilite = 50; }
    else { $grade = 'E'; $probabilite = 75; }
    
    return ['score' => $grade, 'probabilite' => $probabilite];
}

// TRAITEMENT DU FORMULAIRE
$message = '';
$message_type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $client_id = intval($_POST['client_id'] ?? 0);
    $montant_demande = floatval($_POST['montant_demande'] ?? 0);
    $duree_mois = intval($_POST['duree_mois'] ?? 0);
    $taux_interet = floatval($_POST['taux_interet'] ?? 18);
    $finalite = trim($_POST['finalite'] ?? '');
    $type_amortissement = $_POST['type_amortissement'] ?? 'constant';
    
    if ($client_id <= 0 || $montant_demande <= 0 || $duree_mois <= 0) {
        $message = "❌ Veuillez remplir tous les champs obligatoires.";
        $message_type = 'danger';
    } else {
        $score_result = calculerScore($client_id, $pdo);
        $score = $score_result['score'];
        $probabilite = $score_result['probabilite'];
        
        $statut = ($score === 'A' || $score === 'B') ? 'approuve' : 'en_attente';
        $montant_accorde = ($score === 'A' || $score === 'B') ? $montant_demande : $montant_demande * 0.7;
        
        try {
            $stmt = $pdo->prepare("INSERT INTO prets 
                (client_id, agent_id, montant_demande, montant_accorde, duree_mois, 
                 taux_interet_annuel, finalite, type_amortissement, statut, 
                 score_credit, probabilite_defaut, date_octroi) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            
            $stmt->execute([
                $client_id,
                $_SESSION['user_id'],
                $montant_demande,
                $montant_accorde,
                $duree_mois,
                $taux_interet,
                $finalite,
                $type_amortissement,
                $statut,
                $score,
                $probabilite
            ]);
            
            $pret_id = $pdo->lastInsertId();
            
            // Générer les échéances
            $taux_mensuel = ($taux_interet / 100) / 12;
            $capital_restant = $montant_accorde;
            $amortissement_constant = $montant_accorde / $duree_mois;
            
            for ($i = 1; $i <= $duree_mois; $i++) {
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
            
            header('Location: prets.php?success=ajoute');
            exit;
            
        } catch(PDOException $e) {
            $message = "❌ Erreur : " . $e->getMessage();
            $message_type = 'danger';
        }
    }
}

// SUPPRESSION
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM prets WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: prets.php?success=supprime');
        exit;
    } catch(PDOException $e) {
        $message = "❌ Erreur : " . $e->getMessage();
        $message_type = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des prêts - MicroFinance</title>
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
        .btn-add { background: #667eea; color: white; border: none; padding: 10px 25px; border-radius: 8px; font-weight: 600; }
        .btn-add:hover { background: #5a67d8; color: white; }
        .btn-excel { background: #28a745; color: white; border: none; padding: 10px 25px; border-radius: 8px; font-weight: 600; }
        .btn-excel:hover { background: #218838; color: white; }
        .table-custom { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .table-custom thead { background: #f7fafc; }
        .badge-statut { padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; }
        .badge-actif { background: #48bb78; color: white; }
        .badge-termine { background: #a0aec0; color: white; }
        .badge-impaye { background: #fc8181; color: white; }
        .badge-attente { background: #ed8936; color: white; }
        .badge-approuve { background: #4299e1; color: white; }
        .badge-score-A { background: #48bb78; color: white; }
        .badge-score-B { background: #68d391; color: white; }
        .badge-score-C { background: #ed8936; color: white; }
        .badge-score-D { background: #fc8181; color: white; }
        .badge-score-E { background: #9b2c2c; color: white; }
        .modal-content { border-radius: 15px; }
        @media (max-width: 768px) { .sidebar { min-height: auto; } .main-content { padding: 15px; } }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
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

            <!-- Contenu principal -->
            <main class="col-md-10 ms-sm-auto main-content">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3">💰 Gestion des prêts</h1>
                        <p class="text-muted"><?= count($prets) ?> prêt(s) au total</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="export_excel_prets.php" class="btn btn-excel">
                            <i class="fas fa-file-excel me-2"></i>Exporter Excel
                        </a>
                        <button type="button" class="btn-add" data-bs-toggle="modal" data-bs-target="#pretModal">
                            <i class="fas fa-plus me-2"></i>Nouveau prêt
                        </button>
                    </div>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i>Opération réussie !
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
                        <?= $message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="table-custom">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Client</th>
                                    <th>Montant</th>
                                    <th>Durée</th>
                                    <th>Taux</th>
                                    <th>Score</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($prets)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        <i class="fas fa-hand-holding-usd fa-2x d-block mb-2"></i>
                                        Aucun prêt pour le moment
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach($prets as $pret): ?>
                                    <tr>
                                        <td>#<?= $pret['id'] ?></td>
                                        <td><strong><?= htmlspecialchars($pret['nom_complet']) ?></strong></td>
                                        <td><?= number_format($pret['montant_accorde'] ?? $pret['montant_demande'], 0, ',', ' ') ?> F</td>
                                        <td><?= $pret['duree_mois'] ?> mois</td>
                                        <td><?= $pret['taux_interet_annuel'] ?>%</td>
                                        <td>
                                            <?php if ($pret['score_credit']): ?>
                                                <span class="badge badge-score-<?= $pret['score_credit'] ?>">
                                                    <?= $pret['score_credit'] ?> (<?= $pret['probabilite_defaut'] ?>%)
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge-statut <?= $pret['statut'] === 'actif' ? 'badge-actif' : ($pret['statut'] === 'termine' ? 'badge-termine' : ($pret['statut'] === 'impaye' ? 'badge-impaye' : ($pret['statut'] === 'approuve' ? 'badge-approuve' : 'badge-attente'))) ?>">
                                                <?= $pret['statut'] ?>
                                            </span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($pret['date_demande'])) ?></td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="pret_detail.php?id=<?= $pret['id'] ?>" class="btn btn-outline-primary" title="Voir détails">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="prets.php?delete=<?= $pret['id'] ?>" class="btn btn-outline-danger" title="Supprimer" 
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce prêt ?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal Ajout Prêt -->
    <div class="modal fade" id="pretModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">➕ Nouveau prêt</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Client *</label>
                            <select class="form-select" name="client_id" required>
                                <option value="">Sélectionnez un client</option>
                                <?php foreach($clients as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom_complet']) ?> (<?= $c['telephone'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Montant demandé (FCFA) *</label>
                            <input type="number" class="form-control" name="montant_demande" required min="10000" step="1000">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Durée (mois) *</label>
                            <input type="number" class="form-control" name="duree_mois" required min="1" max="60">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Taux d'intérêt annuel (%)</label>
                            <input type="number" class="form-control" name="taux_interet" value="18" step="0.5">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Finalité</label>
                            <input type="text" class="form-control" name="finalite" placeholder="Ex: Achat de marchandises">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Type d'amortissement</label>
                            <select class="form-select" name="type_amortissement">
                                <option value="constant">Constant</option>
                                <option value="degressif">Dégressif</option>
                            </select>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Le score de crédit sera calculé automatiquement.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Créer le prêt</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>