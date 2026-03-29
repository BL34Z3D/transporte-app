<?php
session_start();

// Si ya está logueado, redirigir al dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: views/dashboard.php');
    exit;
}

// Redirigir al login
header('Location: views/login.php');
exit;
