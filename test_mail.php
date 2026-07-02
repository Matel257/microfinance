<?php
// =============================================
// TEST D'ENVOI D'EMAIL
// =============================================

require_once 'config/email_config.php';

echo "===== TEST DE CONFIGURATION EMAIL =====<br><br>";

// Vérifier PHPMailer
$phpmailer_path = __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
if (file_exists($phpmailer_path)) {
    echo "✅ PHPMailer trouvé<br>";
} else {
    echo "❌ PHPMailer NON trouvé à : " . $phpmailer_path . "<br>";
    echo "<a href='install_phpmailer.php'>Installer PHPMailer</a>";
    exit;
}

// Destinataire
$to = 'votre_email@gmail.com';  // ← mateldieynaba4@gmail.com
echo "<br><strong>Envoi d'un email de test :</strong><br>";
echo "Destinataire : " . $to . "<br>";

$subject = '✅ Test - MicroFinance Sénégal';
$body = '<h1>✅ Test</h1><p>L\'envoi d\'email fonctionne !</p>';

$result = sendEmail($to, $subject, $body);

if ($result['success']) {
    echo "✅ <span style='color:green;font-weight:bold;'>EMAIL ENVOYÉ AVEC SUCCÈS !</span><br>";
    echo "Vérifiez votre boîte mail.<br>";
} else {
    echo "❌ <span style='color:red;font-weight:bold;'>ERREUR :</span><br>";
    echo $result['message'] . "<br>";
}
?>