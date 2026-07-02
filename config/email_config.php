<?php
// =============================================
// CONFIGURATION EMAIL (PHPMailer)
// Fichier : config/email_config.php
// =============================================

// =============================================
// 1. CONFIGURATION SMTP GMAIL
// =============================================

// Paramètres SMTP (à modifier avec vos identifiants)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_USERNAME', 'votre_email@gmail.com');    // ← À MODIFIER
define('SMTP_PASSWORD', 'votre_mot_de_passe_app');   // ← À MODIFIER
define('SMTP_FROM_EMAIL', 'votre_email@gmail.com');  // ← À MODIFIER
define('SMTP_FROM_NAME', 'MicroFinance Sénégal');

// =============================================
// 2. CONFIGURATION DE L'APPLICATION
// =============================================

define('APP_NAME', 'MicroFinance Sénégal');
define('APP_URL', 'http://localhost/microfinance/');

// =============================================
// 3. FONCTION D'ENVOI D'EMAIL
// =============================================

/**
 * Envoyer un email avec PHPMailer
 */
function sendEmail($to, $subject, $body, $altBody = '') {
    // Vérifier que les fichiers PHPMailer existent
    $phpmailer_path = __DIR__ . '/../vendor/phpmailer/src/PHPMailer.php';
    $smtp_path = __DIR__ . '/../vendor/phpmailer/src/SMTP.php';
    $exception_path = __DIR__ . '/../vendor/phpmailer/src/Exception.php';
    
    if (!file_exists($phpmailer_path)) {
        return [
            'success' => false,
            'message' => 'PHPMailer non trouvé. Téléchargez-le dans vendor/phpmailer/'
        ];
    }
    
    require_once $phpmailer_path;
    require_once $smtp_path;
    require_once $exception_path;
    
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        
        // Expéditeur et destinataire
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        
        // Contenu
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);
        
        $mail->send();
        return ['success' => true, 'message' => 'Email envoyé avec succès'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => $mail->ErrorInfo];
    }
}

// =============================================
// 4. TEMPLATES D'EMAILS
// =============================================

function getEmailTemplate($type, $data) {
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
            .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { text-align: center; border-bottom: 3px solid #667eea; padding-bottom: 20px; }
            .header h1 { color: #667eea; margin: 0; }
            .content { padding: 20px 0; }
            .footer { text-align: center; color: #999; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px; margin-top: 20px; }
            .highlight { background: #f7fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #667eea; margin: 15px 0; }
            .text-success { color: #48bb78; }
            .text-danger { color: #fc8181; }
            .text-warning { color: #ed8936; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🏦 MicroFinance Sénégal</h1>
                <p>Plateforme de microfinance</p>
            </div>
            <div class="content">';
    
    switch($type) {
        case 'paiement':
            $html .= '
                <h2>✅ Confirmation de paiement</h2>
                <p>Bonjour <strong>' . htmlspecialchars($data['client']) . '</strong>,</p>
                <p>Nous vous confirmons la réception de votre paiement.</p>
                <div class="highlight">
                    <p><strong>Détails du paiement :</strong></p>
                    <ul>
                        <li>Prêt #' . $data['pret_id'] . '</li>
                        <li>Échéance #' . $data['echeance'] . '</li>
                        <li>Montant : <strong>' . number_format($data['montant'], 0, ',', ' ') . ' FCFA</strong></li>
                        <li>Date : ' . date('d/m/Y à H:i') . '</li>
                    </ul>
                </div>
                <p>Merci de votre confiance !</p>';
            break;
            
        case 'relance':
            $html .= '
                <h2>⚠️ Rappel d\'échéance impayée</h2>
                <p>Bonjour <strong>' . htmlspecialchars($data['client']) . '</strong>,</p>
                <p>Nous vous rappelons que votre échéance est impayée.</p>
                <div class="highlight" style="border-left-color: #fc8181;">
                    <p><strong>Détails :</strong></p>
                    <ul>
                        <li>Prêt #' . $data['pret_id'] . '</li>
                        <li>Échéance #' . $data['echeance'] . '</li>
                        <li>Montant dû : <strong>' . number_format($data['montant'], 0, ',', ' ') . ' FCFA</strong></li>
                        <li>Date échéance : ' . date('d/m/Y', strtotime($data['date_echeance'])) . '</li>
                        <li>Retard : ' . $data['retard_jours'] . ' jours</li>
                    </ul>
                </div>
                <p style="color: #fc8181;">Nous vous prions de régulariser votre situation.</p>';
            break;
            
        case 'pret_octroi':
            $html .= '
                <h2>🎉 Votre prêt a été approuvé !</h2>
                <p>Bonjour <strong>' . htmlspecialchars($data['client']) . '</strong>,</p>
                <p>Votre demande de prêt a été approuvée.</p>
                <div class="highlight" style="border-left-color: #48bb78;">
                    <p><strong>Détails du prêt :</strong></p>
                    <ul>
                        <li>Prêt #' . $data['pret_id'] . '</li>
                        <li>Montant : <strong>' . number_format($data['montant'], 0, ',', ' ') . ' FCFA</strong></li>
                        <li>Durée : ' . $data['duree'] . ' mois</li>
                        <li>Première échéance : ' . date('d/m/Y', strtotime($data['premiere_echeance'])) . '</li>
                    </ul>
                </div>';
            break;
    }
    
    $html .= '
            </div>
            <div class="footer">
                <p>MicroFinance Sénégal - Dakar, Sénégal</p>
                <p>Cet email est généré automatiquement, merci de ne pas y répondre.</p>
            </div>
        </div>
    </body>
    </html>';
    
    return $html;
}
?>