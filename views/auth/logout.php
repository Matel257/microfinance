<?php
// views/auth/logout.php
session_start();

// Détruire la session
$_SESSION = array();
session_destroy();

// Rediriger vers la page d'accueil
header('Location: ../../index.php');
exit;
?>