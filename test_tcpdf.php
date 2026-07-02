<?php
echo "===== DIAGNOSTIC TCPDF =====<br><br>";

// Vérifier si le dossier vendor existe
if (is_dir('vendor')) {
    echo "✅ Dossier 'vendor' existe<br>";
} else {
    echo "❌ Dossier 'vendor' n'existe pas<br>";
}

// Vérifier si le dossier tcpdf existe dans vendor
if (is_dir('vendor/tcpdf')) {
    echo "✅ Dossier 'vendor/tcpdf' existe<br>";
} else {
    echo "❌ Dossier 'vendor/tcpdf' n'existe pas<br>";
}

// Vérifier si le fichier tcpdf.php existe
if (file_exists('vendor/tcpdf/tcpdf.php')) {
    echo "✅ Fichier 'vendor/tcpdf/tcpdf.php' existe<br>";
    
    // Tenter de charger TCPDF
    echo "<br>Tentative de chargement de TCPDF...<br>";
    require_once 'vendor/tcpdf/tcpdf.php';
    
    if (class_exists('TCPDF')) {
        echo "✅ Classe TCPDF chargée avec succès !<br>";
        
        // Créer un PDF simple pour tester
        echo "<br>Génération d'un PDF de test...<br>";
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->AddPage();
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, '✅ TCPDF fonctionne correctement !', 0, 1, 'C');
        $pdf->Output('test_tcpdf.pdf', 'I');
    } else {
        echo "❌ La classe TCPDF n'a pas été trouvée après chargement<br>";
    }
} else {
    echo "❌ Fichier 'vendor/tcpdf/tcpdf.php' n'existe pas<br>";
    echo "TCPDF n'est pas installé correctement.<br>";
}
?>