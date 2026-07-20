<?php
require_once 'includes/db.php';
require_once 'includes/routes.php';
session_destroy();
redirect('login');
?>
