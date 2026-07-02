<?php
// =============================================
// GESTION DES CLIENTS - CRUD COMPLET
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
// TRAITEMENT DES ACTIONS
// =============================================

$message = '';
$message_type = '';

// SUPPRESSION
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $check = $pdo->prepare("SELECT COUNT(*) FROM prets WHERE client_id = ?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            $message = "❌ Ce client a des prêts associés. Vous ne pouvez pas le supprimer.";
            $message_type = 'danger';
        } else {
            $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
            $stmt->execute([$id]);
            $message = "✅ Client supprimé avec succès !";
            $message_type = 'success';
            header('Location: clients.php?success=supprime');
            exit;
        }
    } catch(PDOException $e) {
        $message = "❌ Erreur : " . $e->getMessage();
        $message_type = 'danger';
    }
}

// AJOUT OU MODIFICATION
$edit_id = 0;
$nom = $telephone = $email = $adresse = $profession = $nin = $revenu = '';
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$edit_id]);
    $client = $stmt->fetch();
    if ($client) {
        $nom = $client['nom_complet'];
        $telephone = $client['telephone'];
        $email = $client['email'];
        $adresse = $client['adresse'];
        $profession = $client['profession'];
        $nin = $client['nin'];
        $revenu = $client['revenu_mensuel'];
    }
}

// TRAITEMENT DU FORMULAIRE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom_complet'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $profession = trim($_POST['profession'] ?? '');
    $nin = trim($_POST['nin'] ?? '');
    $revenu = floatval($_POST['revenu_mensuel'] ?? 0);
    $action = $_POST['action'] ?? 'add';
    
    if (empty($nom) || empty($telephone)) {
        $message = "❌ Le nom et le téléphone sont obligatoires.";
        $message_type = 'danger';
    } else {
        try {
            if ($action === 'edit' && !empty($_POST['id'])) {
                $stmt = $pdo->prepare("UPDATE clients SET 
                    nom_complet = ?, telephone = ?, email = ?, adresse = ?, 
                    profession = ?, nin = ?, revenu_mensuel = ? 
                    WHERE id = ?");
                $stmt->execute([$nom, $telephone, $email, $adresse, $profession, $nin, $revenu, $_POST['id']]);
                header('Location: clients.php?success=modifie');
                exit;
            } else {
                $stmt = $pdo->prepare("INSERT INTO clients (nom_complet, telephone, email, adresse, profession, nin, revenu_mensuel) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nom, $telephone, $email, $adresse, $profession, $nin, $revenu]);
                header('Location: clients.php?success=ajoute');
                exit;
            }
        } catch(PDOException $e) {
            $message = "❌ Erreur : " . $e->getMessage();
            $message_type = 'danger';
        }
    }
}

// Récupérer tous les clients
$clients = $pdo->query("SELECT * FROM clients ORDER BY date_inscription DESC")->fetchAll();
$totalClients = count($clients);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des clients - MicroFinance</title>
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
                    <li class="nav-item"><a class="nav-link active" href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
                    <li class="nav-item"><a class="nav-link" href="prets.php"><i class="fas fa-hand-holding-usd"></i> Prêts</a></li>
                    <li class="nav-item"><a class="nav-link" href="impayes.php"><i class="fas fa-exclamation-triangle"></i> Impayés</a></li>
                    <li class="nav-item"><a class="nav-link" href="classification_bceao.php"><i class="fas fa-chart-line"></i> Classification BCEAO</a></li>
                    <li class="nav-item"><a class="nav-link" href="recouvrement.php"><i class="fas fa-phone"></i> Recouvrement</a></li>
                    <li class="nav-item"><a class="nav-link" href="utilisateurs.php"><i class="fas fa-user-cog"></i> Utilisateurs</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                </ul>
            </nav>

            <!-- Contenu principal -->
            <main class="col-md-10 ms-sm-auto main-content">
                
                <!-- En-tête -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3">👥 Gestion des clients</h1>
                        <p class="text-muted"><?= $totalClients ?> client(s) inscrit(s)</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="export_excel_clients.php" class="btn btn-excel">
                            <i class="fas fa-file-excel me-2"></i>Exporter Excel
                        </a>
                        <button type="button" class="btn-add" data-bs-toggle="modal" data-bs-target="#clientModal" onclick="resetForm()">
                            <i class="fas fa-plus me-2"></i>Nouveau client
                        </button>
                    </div>
                </div>

                <!-- Messages -->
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

                <!-- Barre de recherche -->
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" id="searchInput" placeholder="Rechercher un client..." onkeyup="filterTable()">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filterStatus" onchange="filterTable()">
                            <option value="">Tous les statuts</option>
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                            <option value="blacklist">Blacklist</option>
                        </select>
                    </div>
                </div>

                <!-- Tableau des clients -->
                <div class="table-custom">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="clientTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom complet</th>
                                    <th>Téléphone</th>
                                    <th>Email</th>
                                    <th>Profession</th>
                                    <th>Revenu</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($clients)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        <i class="fas fa-users fa-2x d-block mb-2"></i>
                                        Aucun client inscrit pour le moment
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach($clients as $client): ?>
                                    <tr>
                                        <td>#<?= $client['id'] ?></td>
                                        <td><strong><?= htmlspecialchars($client['nom_complet']) ?></strong></td>
                                        <td><?= htmlspecialchars($client['telephone']) ?></td>
                                        <td><?= htmlspecialchars($client['email'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($client['profession'] ?? '-') ?></td>
                                        <td><?= number_format($client['revenu_mensuel'] ?? 0, 0, ',', ' ') ?> F</td>
                                        <td>
                                            <span class="badge <?= $client['statut'] === 'actif' ? 'bg-success' : ($client['statut'] === 'blacklist' ? 'bg-danger' : 'bg-secondary') ?>">
                                                <?= $client['statut'] ?>
                                            </span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($client['date_inscription'])) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" title="Modifier" 
                                                    onclick="editClient(<?= $client['id'] ?>, '<?= addslashes($client['nom_complet']) ?>', '<?= $client['telephone'] ?>', '<?= addslashes($client['email'] ?? '') ?>', '<?= addslashes($client['adresse'] ?? '') ?>', '<?= addslashes($client['profession'] ?? '') ?>', '<?= $client['nin'] ?? '' ?>', '<?= $client['revenu_mensuel'] ?? 0 ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="clients.php?delete=<?= $client['id'] ?>" class="btn btn-sm btn-outline-danger" title="Supprimer" 
                                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce client ?')">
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
            </main>
        </div>
    </div>

    <!-- Modal Ajout / Modification -->
    <div class="modal fade" id="clientModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">➕ Nouveau client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="editId" value="">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nom complet *</label>
                            <input type="text" class="form-control" name="nom_complet" id="nom_complet" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Téléphone *</label>
                            <input type="text" class="form-control" name="telephone" id="telephone" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" class="form-control" name="email" id="email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Adresse</label>
                            <input type="text" class="form-control" name="adresse" id="adresse">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Profession</label>
                            <input type="text" class="form-control" name="profession" id="profession">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">NINEA</label>
                            <input type="text" class="form-control" name="nin" id="nin">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Revenu mensuel (FCFA)</label>
                            <input type="number" class="form-control" name="revenu_mensuel" id="revenu_mensuel">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" id="submitBtn">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetForm() {
            document.getElementById('modalTitle').textContent = '➕ Nouveau client';
            document.getElementById('submitBtn').textContent = 'Ajouter';
            document.getElementById('formAction').value = 'add';
            document.getElementById('editId').value = '';
            document.getElementById('nom_complet').value = '';
            document.getElementById('telephone').value = '';
            document.getElementById('email').value = '';
            document.getElementById('adresse').value = '';
            document.getElementById('profession').value = '';
            document.getElementById('nin').value = '';
            document.getElementById('revenu_mensuel').value = '';
        }

        function editClient(id, nom, telephone, email, adresse, profession, nin, revenu) {
            document.getElementById('modalTitle').textContent = '✏️ Modifier le client';
            document.getElementById('submitBtn').textContent = 'Modifier';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('editId').value = id;
            document.getElementById('nom_complet').value = nom;
            document.getElementById('telephone').value = telephone;
            document.getElementById('email').value = email || '';
            document.getElementById('adresse').value = adresse || '';
            document.getElementById('profession').value = profession || '';
            document.getElementById('nin').value = nin || '';
            document.getElementById('revenu_mensuel').value = revenu || '';
            
            var modal = new bootstrap.Modal(document.getElementById('clientModal'));
            modal.show();
        }

        function filterTable() {
            var search = document.getElementById('searchInput').value.toLowerCase();
            var status = document.getElementById('filterStatus').value;
            var rows = document.querySelectorAll('#clientTable tbody tr');
            
            rows.forEach(function(row) {
                var text = row.textContent.toLowerCase();
                var rowStatus = row.querySelector('td:nth-child(7) .badge');
                var statusText = rowStatus ? rowStatus.textContent.toLowerCase() : '';
                
                var matchesSearch = text.includes(search);
                var matchesStatus = status === '' || statusText === status;
                
                row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
            });
        }
    </script>
</body>
</html>