<?php
// =============================================
// GÉNÉRER LES ÉCHÉANCES POUR TOUS LES PRÊTS
// =============================================

// Connexion à la base
try {
    $pdo = new PDO('mysql:host=localhost;dbname=microfinance_db;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Erreur de connexion : " . $e->getMessage());
}

// Fonction de génération des échéances
function genererEcheances($pret_id, $montant, $duree, $taux, $type, $pdo) {
    // Supprimer les anciennes échéances
    $pdo->prepare("DELETE FROM echeances WHERE pret_id = ?")->execute([$pret_id]);
    
    $taux_mensuel = ($taux / 100) / 12;
    $capital_restant = $montant;
    $amortissement_constant = $montant / $duree;
    $date_debut = date('Y-m-d', strtotime('+1 month'));
    
    for ($i = 1; $i <= $duree; $i++) {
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
}

// Récupérer tous les prêts
$prets = $pdo->query("SELECT * FROM prets")->fetchAll();
$total = count($prets);
$generes = 0;

echo "===== GÉNÉRATION DES ÉCHÉANCES =====<br><br>";

foreach ($prets as $pret) {
    // Vérifier si des échéances existent déjà
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM echeances WHERE pret_id = ?");
    $stmt->execute([$pret['id']]);
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        $montant = $pret['montant_accorde'] ?? $pret['montant_demande'];
        genererEcheances(
            $pret['id'],
            $montant,
            $pret['duree_mois'],
            $pret['taux_interet_annuel'],
            $pret['type_amortissement'] ?? 'constant',
            $pdo
        );
        $generes++;
        echo "✅ Échéances générées pour le prêt #{$pret['id']} (Client : {$pret['client_id']})<br>";
    } else {
        echo "⏭️ Prêt #{$pret['id']} déjà traité ($count échéances existantes)<br>";
    }
}

echo "<br><br>📊 Résumé : $generes prêt(s) traités sur $total<br>";
echo "<a href='views/dashboard/prets.php'>Retour à la gestion des prêts</a>";
?>