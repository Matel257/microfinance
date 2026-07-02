<?php
// =============================================
// ENREGISTRER UN PAIEMENT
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

$pret_id = isset($_GET['pret_id']) ? intval($_GET['pret_id']) : 0;
$message = '';
$message_type = '';

if ($pret_id <= 0) {
    header('Location: prets.php');
    exit;
}

// Récupérer les infos du prêt
$stmt = $pdo->prepare("
    SELECT p.*, c.nom_complet, c.telephone, c.email 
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

// Récupérer les échéances impayées
$echeances = $pdo->prepare("
    SELECT * FROM echeances 
    WHERE pret_id = ? AND statut IN ('a_payer', 'impaye', 'partiel') 
    ORDER BY numero_echeance
");
$echeances->execute([$pret_id]);
$echeances = $echeances->fetchAll();

// TRAITEMENT DU PAIEMENT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['echeance_id']) && isset($_POST['montant'])) {
    $echeance_id = intval($_POST['echeance_id']);
    $montant = floatval($_POST['montant']);
    $mode_paiement = $_POST['mode_paiement'] ?? 'Especes';
    $reference = trim($_POST['reference'] ?? '');
    $observations = trim($_POST['observations'] ?? '');
    
    if ($montant <= 0) {
        $message = "❌ Le montant doit être supérieur à 0.";
        $message_type = 'danger';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM echeances WHERE id = ? AND pret_id = ?");
        $stmt->execute([$echeance_id, $pret_id]);
        $echeance = $stmt->fetch();
        
        if (!$echeance) {
            $message = "❌ Échéance non trouvée.";
            $message_type = 'danger';
        } else {
            $reste_a_payer = $echeance['montant_total'] - $echeance['montant_paye'];
            if ($montant > $reste_a_payer) {
                $message = "❌ Le montant saisi dépasse le reste à payer (" . number_format($reste_a_payer, 0, ',', ' ') . " F).";
                $message_type = 'danger';
            } else {
                try {
                    $pdo->beginTransaction();
                    
                    // Mettre à jour l'échéance
                    $nouveau_montant_paye = $echeance['montant_paye'] + $montant;
                    $nouveau_statut = ($nouveau_montant_paye >= $echeance['montant_total']) ? 'paye' : 'partiel';
                    
                    $update = $pdo->prepare("
                        UPDATE echeances 
                        SET montant_paye = ?, statut = ?, date_paiement = NOW() 
                        WHERE id = ?
                    ");
                    $update->execute([$nouveau_montant_paye, $nouveau_statut, $echeance_id]);
                    
                    // Enregistrer le paiement
                    $insert = $pdo->prepare("
                        INSERT INTO paiements (echeance_id, client_id, montant, date_paiement, mode_paiement, reference, observations, agent_id) 
                        VALUES (?, ?, ?, NOW(), ?, ?, ?, ?)
                    ");
                    $insert->execute([
                        $echeance_id,
                        $pret['client_id'],
                        $montant,
                        $mode_paiement,
                        $reference,
                        $observations,
                        $_SESSION['user_id']
                    ]);
                    
                    // =============================================
                    // ENVOI D'EMAIL DE CONFIRMATION (OPTIONNEL)
                    // =============================================
                    if (!empty($pret['email']) && filter_var($pret['email'], FILTER_VALIDATE_EMAIL)) {
                        try {
                            // Vérifier si le fichier email_config existe
                            if (file_exists(__DIR__ . '/../../config/email_config.php')) {
                                require_once __DIR__ . '/../../config/email_config.php';
                                
                                $emailData = [
                                    'client' => $pret['nom_complet'],
                                    'pret_id' => $pret_id,
                                    'echeance' => $echeance['numero_echeance'],
                                    'montant' => $montant
                                ];
                                
                                $subject = '✅ Confirmation de paiement - Prêt #' . $pret_id;
                                $body = getEmailTemplate('paiement', $emailData);
                                
                                sendEmail($pret['email'], $subject, $body);
                            }
                        } catch (Exception $e) {
                            // L'email n'est pas envoyé, mais le paiement est enregistré
                            // On ne bloque pas le paiement
                        }
                    }
                    
                    // Mettre à jour le statut du prêt
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) as total, 
                               SUM(CASE WHEN statut = 'impaye' THEN 1 ELSE 0 END) as impayes,
                               SUM(CASE WHEN statut = 'a_payer' AND date_echeance < CURDATE() THEN 1 ELSE 0 END) as retard
                        FROM echeances 
                        WHERE pret_id = ?
                    ");
                    $stmt->execute([$pret_id]);
                    $stats = $stmt->fetch();
                    
                    if ($stats['impayes'] > 0) {
                        $nouveau_statut_pret = 'impaye';
                    } elseif ($stats['retard'] > 0) {
                        $nouveau_statut_pret = 'impaye';
                    } else {
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM echeances WHERE pret_id = ? AND statut != 'paye'");
                        $stmt->execute([$pret_id]);
                        if ($stmt->fetchColumn() == 0) {
                            $nouveau_statut_pret = 'termine';
                        } else {
                            $nouveau_statut_pret = 'actif';
                        }
                    }
                    
                    $update = $pdo->prepare("UPDATE prets SET statut = ? WHERE id = ?");
                    $update->execute([$nouveau_statut_pret, $pret_id]);
                    
                    $pdo->commit();
                    
                    $message = "✅ Paiement enregistré avec succès !";
                    $message_type = 'success';
                    
                    // Recharger les échéances
                    $echeances = $pdo->prepare("
                        SELECT * FROM echeances 
                        WHERE pret_id = ? AND statut IN ('a_payer', 'impaye', 'partiel') 
                        ORDER BY numero_echeance
                    ");
                    $echeances->execute([$pret_id]);
                    $echeances = $echeances->fetchAll();
                    
                } catch(PDOException $e) {
                    $pdo->rollBack();
                    $message = "❌ Erreur : " . $e->getMessage();
                    $message_type = 'danger';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enregistrer un paiement</title>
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
        .info-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .info-client { border-left: 4px solid #667eea; }
        .info-pret { border-left: 4px solid #48bb78; }
        .badge-statut { padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; }
        .badge-actif { background: #48bb78; color: white; }
        .badge-termine { background: #a0aec0; color: white; }
        .badge-impaye { background: #fc8181; color: white; }
        .badge-attente { background: #ed8936; color: white; }
        .table-custom { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .table-custom thead { background: #f7fafc; }
        .btn-payer { background: #48bb78; color: white; border: none; padding: 5px 15px; border-radius: 5px; }
        .btn-payer:hover { background: #38a169; color: white; }
        @media (max-width: 768px) { .sidebar { min-height: auto; } .main-content { padding: 15px; } }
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
                    <li class="nav-item"><a class="nav-link active" href="impayes.php"><i class="fas fa-exclamation-triangle"></i> Impayés</a></li>
                    <li class="nav-item"><a class="nav-link" href="classification_bceao.php"><i class="fas fa-chart-line"></i> Classification BCEAO</a></li>
                    <li class="nav-item"><a class="nav-link" href="recouvrement.php"><i class="fas fa-phone"></i> Recouvrement</a></li>
                    <li class="nav-item"><a class="nav-link" href="utilisateurs.php"><i class="fas fa-user-cog"></i> Utilisateurs</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                </ul>
            </nav>

            <main class="col-md-10 ms-sm-auto main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3">💰 Enregistrer un paiement</h1>
                        <p class="text-muted">Prêt #<?= $pret_id ?> - Client : <?= htmlspecialchars($pret['nom_complet']) ?></p>
                    </div>
                    <div>
                        <a href="pret_detail.php?id=<?= $pret_id ?>" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Retour
                        </a>
                    </div>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show">
                        <?= $message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Infos du prêt -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="info-card info-client">
                            <small class="text-muted">Client</small>
                            <h5><?= htmlspecialchars($pret['nom_complet']) ?></h5>
                            <small><?= htmlspecialchars($pret['telephone']) ?></small>
                            <?php if (!empty($pret['email'])): ?>
                                <br><small><i class="fas fa-envelope"></i> <?= htmlspecialchars($pret['email']) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-card info-pret">
                            <small class="text-muted">Montant</small>
                            <h5><?= number_format($pret['montant_accorde'] ?? $pret['montant_demande'], 0, ',', ' ') ?> F</h5>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-card">
                            <small class="text-muted">Statut</small>
                            <h5><span class="badge-statut <?= $pret['statut'] === 'actif' ? 'badge-actif' : ($pret['statut'] === 'termine' ? 'badge-termine' : ($pret['statut'] === 'impaye' ? 'badge-impaye' : 'badge-attente')) ?>"><?= $pret['statut'] ?></span></h5>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-card">
                            <small class="text-muted">Échéances restantes</small>
                            <h5><?= count($echeances) ?></h5>
                        </div>
                    </div>
                </div>

                <!-- Liste des échéances à payer -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Échéances à payer</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Date échéance</th>
                                        <th>Montant total</th>
                                        <th>Déjà payé</th>
                                        <th>Reste à payer</th>
                                        <th>Statut</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($echeances)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-success py-4">
                                            <i class="fas fa-check-circle fa-2x d-block mb-2"></i>
                                            ✅ Toutes les échéances sont payées !
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach($echeances as $e): ?>
                                        <?php $reste = $e['montant_total'] - $e['montant_paye']; ?>
                                        <tr class="<?= $e['statut'] === 'impaye' ? 'table-danger' : '' ?>">
                                            <td><strong>#<?= $e['numero_echeance'] ?></strong></td>
                                            <td><?= date('d/m/Y', strtotime($e['date_echeance'])) ?></td>
                                            <td><?= number_format($e['montant_total'], 0, ',', ' ') ?> F</td>
                                            <td><?= number_format($e['montant_paye'], 0, ',', ' ') ?> F</td>
                                            <td><strong><?= number_format($reste, 0, ',', ' ') ?> F</strong></td>
                                            <td>
                                                <span class="badge <?= $e['statut'] === 'paye' ? 'bg-success' : ($e['statut'] === 'impaye' ? 'bg-danger' : 'bg-secondary') ?>">
                                                    <?= $e['statut'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($e['statut'] !== 'paye'): ?>
                                                <button type="button" class="btn btn-payer btn-sm" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#paiementModal"
                                                        data-echeance-id="<?= $e['id'] ?>"
                                                        data-numero="<?= $e['numero_echeance'] ?>"
                                                        data-reste="<?= $reste ?>">
                                                    <i class="fas fa-money-bill me-1"></i>Payer
                                                </button>
                                                <?php else: ?>
                                                <span class="text-muted">✓ Payé</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Historique des paiements -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Historique des paiements</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php
                        $paiements = $pdo->prepare("
                            SELECT p.*, e.numero_echeance 
                            FROM paiements p 
                            JOIN echeances e ON p.echeance_id = e.id 
                            WHERE p.client_id = ? 
                            ORDER BY p.date_paiement DESC 
                            LIMIT 20
                        ");
                        $paiements->execute([$pret['client_id']]);
                        $paiements = $paiements->fetchAll();
                        ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Échéance</th>
                                        <th>Montant</th>
                                        <th>Mode</th>
                                        <th>Référence</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($paiements)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-3">Aucun paiement enregistré</td></tr>
                                    <?php else: ?>
                                        <?php foreach($paiements as $p): ?>
                                        <tr>
                                            <td><?= date('d/m/Y H:i', strtotime($p['date_paiement'])) ?></td>
                                            <td>#<?= $p['numero_echeance'] ?></td>
                                            <td><strong><?= number_format($p['montant'], 0, ',', ' ') ?> F</strong></td>
                                            <td><span class="badge bg-info"><?= $p['mode_paiement'] ?></span></td>
                                            <td><?= htmlspecialchars($p['reference'] ?? '-') ?></td>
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

    <!-- ========================================= -->
    <!-- MODAL DE PAIEMENT                         -->
    <!-- ========================================= -->
    <div class="modal fade" id="paiementModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">💳 Enregistrer un paiement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="echeance_id" id="modalEcheanceId">
                        <input type="hidden" name="pret_id" value="<?= $pret_id ?>">
                        
                        <div class="alert alert-info">
                            <strong>Échéance #<span id="modalNumero"></span></strong><br>
                            Montant restant à payer : <strong id="modalReste"></strong>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Montant à payer (FCFA) *</label>
                            <input type="number" class="form-control" name="montant" id="modalMontant" 
                                   required step="100" min="100" 
                                   placeholder="Entrez le montant">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mode de paiement</label>
                            <select class="form-select" name="mode_paiement">
                                <option value="Especes">Espèces</option>
                                <option value="Virement">Virement bancaire</option>
                                <option value="MobileMoney">Mobile Money (Wave/Orange)</option>
                                <option value="Cheque">Chèque</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Référence (optionnelle)</label>
                            <input type="text" class="form-control" name="reference" placeholder="Numéro de transaction, chèque, etc.">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Observations</label>
                            <textarea class="form-control" name="observations" rows="2" placeholder="Informations complémentaires"></textarea>
                        </div>
                        <?php if (!empty($pret['email']) && filter_var($pret['email'], FILTER_VALIDATE_EMAIL)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-envelope me-2"></i>
                            Un email de confirmation sera envoyé à <strong><?= htmlspecialchars($pret['email']) ?></strong>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-2"></i>Valider le paiement
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var paiementModal = document.getElementById('paiementModal');
            paiementModal.addEventListener('show.bs.modal', function(event) {
                var button = event.relatedTarget;
                var echeanceId = button.getAttribute('data-echeance-id');
                var numero = button.getAttribute('data-numero');
                var reste = button.getAttribute('data-reste');
                
                document.getElementById('modalEcheanceId').value = echeanceId;
                document.getElementById('modalNumero').textContent = numero;
                document.getElementById('modalReste').textContent = new Intl.NumberFormat('fr-FR').format(reste) + ' F';
                document.getElementById('modalMontant').value = reste;
                document.getElementById('modalMontant').max = reste;
            });
        });
    </script>
</body>
</html>