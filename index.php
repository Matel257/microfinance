<?php
// =============================================
// PAGE D'ACCUEIL - MICROFINANCE SÉNÉGAL
// =============================================

// Démarrer la session
session_start();

// =============================================
// CONNEXION À LA BASE DE DONNÉES
// =============================================
$host = 'localhost';
$dbname = 'microfinance_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    // Afficher un message d'erreur clair
    die("❌ Erreur de connexion à la base de données : " . $e->getMessage());
}

// =============================================
// VÉRIFICATION DE LA SESSION
// =============================================
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? 'client';
    switch($role) {
        case 'admin':
            header('Location: views/dashboard/admin.php');
            exit;
        case 'agent_credit':
            header('Location: views/dashboard/agent.php');
            exit;
        case 'agent_recouvrement':
            header('Location: views/dashboard/recouvrement.php');
            exit;
        default:
            header('Location: views/dashboard/client.php');
            exit;
    }
}

// =============================================
// STATISTIQUES
// =============================================
try {
    $totalClients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
    $totalPrets = $pdo->query("SELECT COUNT(*) FROM prets")->fetchColumn();
    $encoursTotal = $pdo->query("SELECT SUM(montant_accorde) FROM prets WHERE statut IN ('actif', 'impaye')")->fetchColumn();
    if ($encoursTotal === false) $encoursTotal = 0;
    $totalAgents = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role IN ('agent_credit', 'agent_recouvrement')")->fetchColumn();
} catch(PDOException $e) {
    $totalClients = 0;
    $totalPrets = 0;
    $encoursTotal = 0;
    $totalAgents = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MicroFinance Sénégal - Accueil</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            color: white;
            padding: 80px 0;
        }
        .hero h1 { font-size: 3.5rem; font-weight: 700; line-height: 1.2; }
        .hero .subtitle { font-size: 1.2rem; opacity: 0.9; line-height: 1.6; }
        .hero .highlight { color: #ffd700; }
        
        /* Statistiques */
        .stat-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px 20px;
            text-align: center;
            transition: transform 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .stat-card:hover { transform: translateY(-8px); }
        .stat-card .number { font-size: 2.8rem; font-weight: 700; }
        .stat-card .label { opacity: 0.8; font-size: 0.95rem; margin-top: 5px; }
        
        /* Boutons */
        .btn-custom {
            background: white;
            color: #667eea;
            padding: 14px 45px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: transform 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-custom:hover { transform: scale(1.05); color: #5a67d8; background: #f8f9fa; }
        
        .btn-outline-custom {
            border: 2px solid white;
            color: white;
            padding: 14px 45px;
            border-radius: 50px;
            font-weight: 600;
            background: transparent;
            transition: transform 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-outline-custom:hover { background: white; color: #667eea; transform: scale(1.05); }
        
        /* Navbar */
        .navbar-dark .navbar-nav .nav-link { color: rgba(255,255,255,0.8); font-weight: 500; }
        .navbar-dark .navbar-nav .nav-link:hover { color: white; }
        
        /* Features */
        .feature-section { padding: 100px 0; background: #f8f9fa; }
        .feature-section .section-title { color: #2d3748; font-weight: 700; font-size: 2.5rem; }
        .feature-card {
            background: white;
            border-radius: 15px;
            padding: 35px 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.06);
            transition: transform 0.3s;
            height: 100%;
            text-align: center;
            border: 1px solid #edf2f7;
        }
        .feature-card:hover { transform: translateY(-10px); border-color: #667eea; }
        .feature-card .icon-wrapper {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, rgba(102,126,234,0.1), rgba(118,75,162,0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px auto;
        }
        .feature-card .icon-wrapper i { font-size: 2.5rem; color: #667eea; }
        .feature-card h5 { font-weight: 600; color: #2d3748; }
        .feature-card p { color: #718096; font-size: 0.95rem; }
        
        /* About */
        .about-section { padding: 100px 0; background: white; }
        .about-section h2 { color: #2d3748; font-weight: 700; font-size: 2.5rem; }
        .about-section .check-item { padding: 10px 0; border-bottom: 1px solid #f0f0f0; }
        .about-section .check-item:last-child { border-bottom: none; }
        .about-section .check-item i { color: #48bb78; margin-right: 12px; }
        
        /* CTA */
        .cta-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .cta-section h2 { font-weight: 700; font-size: 2.5rem; }
        .cta-section .btn-white {
            background: white;
            color: #667eea;
            padding: 15px 50px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: transform 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .cta-section .btn-white:hover { transform: scale(1.05); }
        
        /* Footer */
        footer {
            background: #2d3748;
            color: rgba(255,255,255,0.6);
            padding: 50px 0 30px 0;
        }
        footer h5 { color: white; font-weight: 600; margin-bottom: 20px; }
        footer a { color: rgba(255,255,255,0.6); text-decoration: none; }
        footer a:hover { color: white; }
        footer .social-links a {
            display: inline-block;
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            text-align: center;
            line-height: 40px;
            transition: background 0.2s;
        }
        footer .social-links a:hover { background: rgba(255,255,255,0.2); }
        footer .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 20px;
            margin-top: 30px;
            text-align: center;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in { animation: fadeInUp 0.8s ease forwards; }
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        
        /* Responsive */
        @media (max-width: 992px) {
            .hero h1 { font-size: 2.8rem; }
            .hero { text-align: center; padding: 120px 0 60px 0; }
        }
        @media (max-width: 768px) {
            .hero h1 { font-size: 2.2rem; }
            .stat-card .number { font-size: 1.8rem; }
            .btn-custom, .btn-outline-custom {
                padding: 12px 30px;
                display: block;
                width: 100%;
                margin-bottom: 10px;
            }
            .btn-custom { margin-right: 0 !important; }
            .feature-section { padding: 60px 0; }
            .about-section { padding: 60px 0; }
        }
        @media (max-width: 480px) {
            .hero h1 { font-size: 1.8rem; }
            .stat-card .number { font-size: 1.5rem; }
        }
    </style>
</head>
<body>
    
    <!-- ========================================= -->
    <!-- NAVIGATION                               -->
    <!-- ========================================= -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent position-absolute w-100" style="z-index:10; padding:15px 0;">
        <div class="container">
            <a class="navbar-brand fw-bold fs-3" href="index.php">
                <i class="fas fa-hand-holding-usd me-2"></i>MicroFinance
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Accueil</a></li>
                    <li class="nav-item"><a class="nav-link" href="#features">Fonctionnalités</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">À propos</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                </ul>
                <div class="ms-3 d-flex flex-wrap">
                    <a href="views/auth/login.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-sign-in-alt me-1"></i>Connexion
                    </a>
                    <a href="views/auth/register.php" class="btn btn-light">
                        <i class="fas fa-user-plus me-1"></i>Inscription
                    </a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- ========================================= -->
    <!-- HERO                                     -->
    <!-- ========================================= -->
    <section class="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="animate-fade-in">
                        <h1 class="mb-3">Le crédit qui fait <br><span class="highlight">grandir</span> votre projet</h1>
                        <p class="subtitle mb-4">
                            Plateforme de microfinance au Sénégal. Accédez au financement, 
                            gérez vos prêts et suivez vos remboursements en toute simplicité.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="views/auth/login.php" class="btn btn-custom">
                                <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                            </a>
                            <a href="views/auth/register.php" class="btn btn-outline-custom">
                                <i class="fas fa-user-plus me-2"></i>S'inscrire
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mt-5 mt-lg-0">
                    <div class="row g-3">
                        <div class="col-6 animate-fade-in delay-1">
                            <div class="stat-card">
                                <div class="number"><?= number_format($totalClients) ?></div>
                                <div class="label">Clients</div>
                            </div>
                        </div>
                        <div class="col-6 animate-fade-in delay-2">
                            <div class="stat-card">
                                <div class="number"><?= number_format($totalPrets) ?></div>
                                <div class="label">Prêts octroyés</div>
                            </div>
                        </div>
                        <div class="col-6 animate-fade-in delay-3">
                            <div class="stat-card">
                                <div class="number"><?= number_format($encoursTotal, 0, ',', ' ') ?> F</div>
                                <div class="label">Encours total</div>
                            </div>
                        </div>
                        <div class="col-6 animate-fade-in delay-3">
                            <div class="stat-card">
                                <div class="number"><?= number_format($totalAgents) ?></div>
                                <div class="label">Agents</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- ========================================= -->
    <!-- FONCTIONNALITÉS                          -->
    <!-- ========================================= -->
    <section id="features" class="feature-section">
        <div class="container">
            <div class="text-center">
                <h2 class="section-title">Pourquoi choisir MicroFinance ?</h2>
                <p style="color:#718096; font-size:1.1rem; max-width:600px; margin:0 auto 50px auto;">
                    Une plateforme complète pour gérer vos prêts en toute transparence
                </p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon-wrapper"><i class="fas fa-bolt"></i></div>
                        <h5>Décision rapide</h5>
                        <p>Système de scoring automatique pour une réponse sous 48h.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon-wrapper"><i class="fas fa-mobile-alt"></i></div>
                        <h5>100% Mobile</h5>
                        <p>Gérez vos prêts depuis votre téléphone, partout au Sénégal.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon-wrapper"><i class="fas fa-shield-alt"></i></div>
                        <h5>Conforme BCEAO</h5>
                        <p>Respect des normes de classification et de provisionnement.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- ========================================= -->
    <!-- À PROPOS                                 -->
    <!-- ========================================= -->
    <section id="about" class="about-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="mb-4">Gérez vos prêts en toute transparence</h2>
                    <p class="text-muted" style="font-size:1.1rem; line-height:1.8;">
                        MicroFinance est une plateforme développée pour les institutions de microfinance 
                        sénégalaises. Elle permet de gérer l'intégralité du cycle de vie d'un prêt : 
                        de la demande au remboursement, en passant par le scoring et la classification réglementaire.
                    </p>
                    <div class="mt-4">
                        <div class="check-item"><i class="fas fa-check-circle"></i> <strong>Suivi en temps réel</strong> des échéances</div>
                        <div class="check-item"><i class="fas fa-check-circle"></i> <strong>Classification automatique</strong> des créances BCEAO</div>
                        <div class="check-item"><i class="fas fa-check-circle"></i> <strong>Module de recouvrement</strong> intégré</div>
                        <div class="check-item"><i class="fas fa-check-circle"></i> <strong>Tableaux de bord</strong> personnalisés</div>
                        <div class="check-item"><i class="fas fa-check-circle"></i> <strong>Exports PDF et Excel</strong> pour les rapports</div>
                    </div>
                </div>
                <div class="col-lg-6 mt-5 mt-lg-0">
                    <img src="https://via.placeholder.com/600x400/667eea/ffffff?text=MicroFinance+Sénégal" 
                         alt="MicroFinance" class="img-fluid rounded shadow-lg">
                </div>
            </div>
        </div>
    </section>
    
    <!-- ========================================= -->
    <!-- CTA                                      -->
    <!-- ========================================= -->
    <section id="contact" class="cta-section">
        <div class="container text-center">
            <h2 class="mb-3">Prêt à démarrer votre projet ?</h2>
            <p class="mb-4 opacity-75" style="font-size:1.2rem;">
                Rejoignez des milliers d'entrepreneurs qui font confiance à MicroFinance.
            </p>
            <div>
                <a href="views/auth/register.php" class="btn btn-white me-3">
                    <i class="fas fa-user-plus me-2"></i>Créer un compte
                </a>
                <a href="views/auth/login.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                </a>
            </div>
        </div>
    </section>
    
    <!-- ========================================= -->
    <!-- FOOTER                                   -->
    <!-- ========================================= -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h5>🏦 MicroFinance</h5>
                    <p style="font-size:0.95rem;">Plateforme de microfinance au Sénégal.</p>
                    <div class="social-links">
                        <a href="#" class="me-2"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="me-2"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-2"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4 mb-md-0">
                    <h5>Liens utiles</h5>
                    <ul class="list-unstyled">
                        <li><a href="#">Conditions générales</a></li>
                        <li><a href="#">Politique de confidentialité</a></li>
                        <li><a href="#">FAQ</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-4 mb-4 mb-md-0">
                    <h5>Services</h5>
                    <ul class="list-unstyled">
                        <li><a href="#">Prêts personnels</a></li>
                        <li><a href="#">Prêts professionnels</a></li>
                        <li><a href="#">Micro-crédit</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-4">
                    <h5>Contact</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-phone me-2"></i> +221 77 123 45 67</li>
                        <li><i class="fas fa-envelope me-2"></i> contact@microfinance.sn</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i> Dakar, Sénégal</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="mb-0">
                    &copy; 2025 MicroFinance Sénégal - Tous droits réservés - 
                    <span style="color:#667eea;">Projet DESCAF 1</span>
                </p>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>