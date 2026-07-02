<?php
// =============================================
// SUPPRIMER UN PAIEMENT
// =============================================

session_start();

// Vérifier la session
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

$paiement_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$pret_id = isset($_GET['pret_id']) ? intval($_GET['pret_id']) : 0;

if ($paiement_id <= 0 || $pret_id <= 0) {
    header('Location: prets.php');
    exit;
}

// =============================================
// RÉCUPÉRER LES INFORMATIONS DU PAIEMENT
// =============================================
$stmt = $pdo->prepare("
    SELECT p.*, e.numero_echeance, e.montant_total as echeance_total, e.montant_paye as echeance_paye,
           c.nom_complet, c.telephone
    FROM paiements p 
    JOIN echeances e ON p.echeance_id = e.id 
    JOIN clients c ON p.client_id = c.id 
    WHERE p.id = ?
");
$stmt->execute([$paiement_id]);
$paiement = $stmt->fetch();

if (!$paiement) {
    header('Location: pret_detail.php?id=' . $pret_id . '&error=Paiement non trouvé');
    exit;
}

// Récupérer les infos du prêt
$stmt = $pdo->prepare("SELECT * FROM prets WHERE id = ?");
$stmt->execute([$pret_id]);
$pret = $stmt->fetch();

$message = '';
$message_type = '';

// =============================================
// TRAITEMENT DE LA SUPPRESSION
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmer'])) {
    try {
        // Démarrer une transaction
        $pdo->beginTransaction();
        
        // 1. Récupérer l'échéance associée
        $stmt = $pdo->prepare("SELECT * FROM echeances WHERE id = ?");
        $stmt->execute([$paiement['echeance_id']]);
        $echeance = $stmt->fetch();
        
        // 2. Restaurer l'échéance (retirer le montant payé)
        $nouveau_montant_paye = $echeance['montant_paye'] - $paiement['montant'];
        if ($nouveau_montant_paye < 0) $nouveau_montant_paye = 0;
        
        // Déterminer le nouveau statut de l'échéance
        if ($nouveau_montant_paye <= 0) {
            $nouveau_statut = 'a_payer';
        } elseif ($nouveau_montant_paye >= $echeance['montant_total']) {
            $nouveau_statut = 'paye';
        } else {
            $nouveau_statut = 'partiel';
        }
        
        $update = $pdo->prepare("
            UPDATE echeances 
            SET montant_paye = ?, statut = ? 
            WHERE id = ?
        ");
        $update->execute([$nouveau_montant_paye, $nouveau_statut, $echeance['id']]);
        
        // 3. Supprimer le paiement
        $delete = $pdo->prepare("DELETE FROM paiements WHERE id = ?");
        $delete->execute([$paiement_id]);
        
        // 4. Mettre à jour le statut du prêt
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total, 
                   SUM(CASE WHEN statut = 'impaye' THEN 1 ELSE 0 END) as impayes,
                   SUM(CASE WHEN statut = 'a_payer' AND date_echeance < CURDATE() THEN 1 ELSE 0 END) as retard
            FROM echeances 
            WHERE pret_id = ?
        ");
        $stmt->execute([$pret_id]);
        $stats = $stmt->fetch();
        
        // Déterminer le nouveau statut du prêt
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
        
        // Valider la transaction
        $pdo->commit();
        
        // Rediriger avec message de succès
        header('Location: pret_detail.php?id=' . $pret_id . '&success=Paiement supprimé avec succès');
        exit;
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        $message = "❌ Erreur lors de la suppression : " . $e->getMessage();
        $message_type = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer un paiement - MicroFinance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }
        .card {
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            border: none;
        }
        .card-header {
            background: white;
            border-radius: 20px 20px 0 0 !important;
            border-bottom: none;
            padding: 25px 30px;
        }
        .card-header .icon {
            font-size: 3rem;
            color: #fc8181;
        }
        .card-body {
            padding: 30px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #edf2f7;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-row .label {
            color: #718096;
            font-weight: 500;
        }
        .info-row .value {
            font-weight: 600;
            color: #2d3748;
        }
        .btn-danger {
            background: #fc8181;
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 10px;
        }
        .btn-danger:hover {
            background: #e53e3e;
        }
        .btn-secondary {
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
        }
        .alert {
            border-radius: 10px;
        }
        .warning-box {
            background: #fff5f5;
            border: 1px solid #feb2b2;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .warning-box i {
            color: #fc8181;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header text-center">
            <div class="icon"><i class="fas fa-trash-alt"></i></div>
            <h3 class="mt-2">Supprimer le paiement</h3>
            <p class="text-muted">Prêt #<?= $pret_id ?> - Client : <?= htmlspecialchars($paiement['nom_complet']) ?></p>
        </div>
        <div class="card-body">
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $message_type ?>">
                    <?= $message ?>
                    <a href="pret_detail.php?id=<?= $pret_id ?>" class="btn btn-sm btn-link">Retour</a>
                </div>
            <?php else: ?>
                
                <!-- Avertissement -->
                <div class="warning-box">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Attention !</strong> Cette action est irréversible.
                </div>

                <!-- Informations du paiement -->
                <div class="info-row">
                    <span class="label"><i class="fas fa-calendar me-2"></i>Date</span>
                    <span class="value"><?= date('d/m/Y H:i', strtotime($paiement['date_paiement'])) ?></span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-hashtag me-2"></i>Échéance</span>
                    <span class="value">#<?= $paiement['numero_echeance'] ?></span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-money-bill me-2"></i>Montant</span>
                    <span class="value text-danger"><?= number_format($paiement['montant'], 0, ',', ' ') ?> F</span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-credit-card me-2"></i>Mode</span>
                    <span class="value"><span class="badge bg-info"><?= $paiement['mode_paiement'] ?></span></span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-tag me-2"></i>Référence</span>
                    <span class="value"><?= htmlspecialchars($paiement['reference'] ?? '-') ?></span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-user me-2"></i>Client</span>
                    <span class="value"><?= htmlspecialchars($paiement['nom_complet']) ?></span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-phone me-2"></i>Téléphone</span>
                    <span class="value"><?= htmlspecialchars($paiement['telephone']) ?></span>
                </div>

                <!-- Conséquences -->
                <div class="mt-3 mb-3">
                    <p class="text-muted small">
                        <i class="fas fa-info-circle me-1"></i>
                        La suppression de ce paiement :
                        <ul class="small text-muted">
                            <li>Restaurera le montant sur l'échéance</li>
                            <li>Recalculera automatiquement le statut du prêt</li>
                            <li>Supprimera définitivement ce paiement de l'historique</li>
                        </ul>
                    </p>
                </div>

                <!-- Formulaire de confirmation -->
                <form method="POST" action="">
                    <div class="d-flex gap-2">
                        <a href="pret_detail.php?id=<?= $pret_id ?>" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Annuler
                        </a>
                        <button type="submit" name="confirmer" class="btn btn-danger" 
                                onclick="return confirm('⚠️ Confirmation finale : Êtes-vous ABSOLUMENT sûr de vouloir supprimer ce paiement ? Cette action est irréversible.')">
                            <i class="fas fa-trash me-2"></i>Confirmer la suppression
                        </button>
                    </div>
                </form>

            <?php endif; ?>
            
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>