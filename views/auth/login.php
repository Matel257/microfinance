<?php
// views/auth/login.php
session_start();

// Connexion à la base
try {
    $pdo = new PDO('mysql:host=localhost;dbname=microfinance_db;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Erreur de connexion : " . $e->getMessage());
}

// Si déjà connecté, rediriger vers l'accueil
if (isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - MicroFinance</title>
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
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 420px;
            padding: 40px 35px;
        }
        .login-card .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-card .logo h2 {
            color: #2d3748;
            font-weight: 700;
        }
        .login-card .logo p {
            color: #a0aec0;
        }
        .login-card .logo .icon {
            font-size: 3rem;
            color: #667eea;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            width: 100%;
            padding: 14px;
            font-weight: 600;
            border-radius: 10px;
            color: white;
            font-size: 1rem;
            transition: transform 0.2s;
        }
        .btn-login:hover {
            transform: scale(1.02);
            color: white;
        }
        .demo-box {
            background: #f7fafc;
            border-radius: 10px;
            padding: 15px;
            margin-top: 25px;
            border: 1px solid #edf2f7;
        }
        .demo-box .title {
            font-weight: 600;
            color: #2d3748;
            font-size: 0.85rem;
            margin-bottom: 8px;
        }
        .demo-box code {
            background: #edf2f7;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
        }
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #718096;
        }
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .form-label {
            font-weight: 600;
            color: #2d3748;
            font-size: 0.9rem;
        }
        @media (max-width: 480px) {
            .login-card { padding: 25px 20px; }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="logo">
            <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
            <h2>MicroFinance</h2>
            <p>Plateforme de microfinance au Sénégal</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form action="login_process.php" method="POST">
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" 
                       placeholder="exemple@email.com" required autofocus>
            </div>
            <div class="mb-3">
                <label for="mot_de_passe" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" 
                       placeholder="Votre mot de passe" required>
            </div>
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt me-2"></i>Se connecter
            </button>
        </form>

        <div class="register-link">
            Pas encore de compte ? <a href="register.php">S'inscrire</a>
        </div>

        <div class="demo-box">
            <div class="title">🧪 Comptes de démonstration</div>
            <div class="row">
                <div class="col-6">
                    <span class="badge bg-primary">Admin</span><br>
                    <code>admin@microfinance.com</code><br>
                    <code>admin123</code>
                </div>
                <div class="col-6">
                    <span class="badge bg-success">Agent</span><br>
                    <code>aissatou@microfinance.com</code><br>
                    <code>admin123</code>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>