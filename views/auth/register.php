<?php
// views/auth/register.php
session_start();

// Si déjà connecté, rediriger
if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard/admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - MicroFinance</title>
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
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 500px;
            padding: 40px 35px;
        }
        .register-card .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .register-card .logo h2 {
            color: #2d3748;
            font-weight: 700;
        }
        .register-card .logo p {
            color: #a0aec0;
        }
        .register-card .logo .icon {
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
        .btn-register {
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
        .btn-register:hover {
            transform: scale(1.02);
            color: white;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #718096;
        }
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        @media (max-width: 480px) {
            .register-card { padding: 25px 20px; }
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="logo">
            <div class="icon"><i class="fas fa-user-plus"></i></div>
            <h2>Inscription</h2>
            <p>Créez votre compte MicroFinance</p>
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

        <form action="register_process.php" method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nom" class="form-label fw-semibold">Nom</label>
                    <input type="text" class="form-control" id="nom" name="nom" placeholder="Votre nom" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="prenom" class="form-label fw-semibold">Prénom</label>
                    <input type="text" class="form-control" id="prenom" name="prenom" placeholder="Votre prénom" required>
                </div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">Email</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="exemple@email.com" required>
            </div>
            <div class="mb-3">
                <label for="telephone" class="form-label fw-semibold">Téléphone</label>
                <input type="text" class="form-control" id="telephone" name="telephone" placeholder="77 123 45 67">
            </div>
            <div class="mb-3">
                <label for="mot_de_passe" class="form-label fw-semibold">Mot de passe</label>
                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" placeholder="Votre mot de passe" required>
            </div>
            <div class="mb-3">
                <label for="confirmation" class="form-label fw-semibold">Confirmer le mot de passe</label>
                <input type="password" class="form-control" id="confirmation" name="confirmation" placeholder="Confirmez votre mot de passe" required>
            </div>
            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus me-2"></i>S'inscrire
            </button>
        </form>

        <div class="login-link">
            Déjà un compte ? <a href="login.php">Se connecter</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>