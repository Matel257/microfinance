<?php
session_start();
echo "TEST PAGE - Le fichier test.php fonctionne !";
echo "<br>Session user_id : " . ($_SESSION['user_id'] ?? 'non défini');
?>