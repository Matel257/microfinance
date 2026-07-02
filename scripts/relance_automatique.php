<?php
// =============================================
// RELANCE AUTOMATIQUE DES ÉCHÉANCES IMPAYÉES
// À exécuter quotidiennement (cron job)
// =============================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/email_config.php';

echo "===== RELANCE AUTOMATIQUE - " . date('d/m/Y H:i') . " =====\n";

// Récupérer les échéances impayées avec retard > 3 jours
$stmt = $pdo->prepare("
    SELECT 
        e.*,
        p.id as pret_id,
        p.montant_accorde,
        c.nom_complet as client,
        c.email as client_email
    FROM echeances e
    JOIN prets p ON e.pret_id = p.id
    JOIN clients c ON p.client_id = c.id
    WHERE e.statut = 'a_payer' 
    AND e.date_echeance < DATE_SUB(CURDATE(), INTERVAL 3 DAY)
    AND e.date_echeance > DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    AND c.email IS NOT NULL
    AND c.email != ''
");
$stmt->execute();
$echeances = $stmt->fetchAll();

echo count($echeances) . " échéances à relancer.\n";

foreach ($echeances as $e) {
    $jours_retard = (new DateTime())->diff(new DateTime($e['date_echeance']))->days;
    
    $emailData = [
        'client' => $e['client'],
        'pret_id' => $e['pret_id'],
        'echeance' => $e['numero_echeance'],
        'montant' => $e['montant_total'] - $e['montant_paye'],
        'date_echeance' => $e['date_echeance'],
        'retard_jours' => $jours_retard
    ];
    
    $subject = '⚠️ Rappel : Échéance impayée - Prêt #' . $e['pret_id'];
    $body = getEmailTemplate('relance', $emailData);
    
    $result = sendEmail($e['client_email'], $subject, $body);
    
    if ($result['success']) {
        echo "✅ Email envoyé à " . $e['client_email'] . " (Prêt #" . $e['pret_id'] . ")\n";
        
        // Enregistrer la relance
        $insert = $pdo->prepare("
            INSERT INTO relances (pret_id, client_id, type_relance, contenu, statut, prochaine_relance)
            SELECT ?, p.client_id, 'Email', ?, 'envoye', DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            FROM prets p WHERE p.id = ?
        ");
        $insert->execute([$e['pret_id'], $subject, $e['pret_id']]);
        
    } else {
        echo "❌ Erreur : " . $result['message'] . "\n";
    }
}

echo "===== FIN DE LA RELANCE =====\n";
?>