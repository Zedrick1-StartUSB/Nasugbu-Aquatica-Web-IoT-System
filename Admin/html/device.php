<?php
require_once '../../global/auth.php';
if (empty($_SESSION['username']) || strtolower((string) ($_SESSION['role'] ?? '')) !== 'admin') {
    http_response_code(empty($_SESSION['username']) ? 401 : 403);
    header('Location: ../../login_page/html/login.php');
    exit('You do not have permission to access this page.');
}
$role = 'admin';
$currentPage = 'Device Monitoring';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aquatica | Device Monitoring</title>
    <link rel="stylesheet" href="../../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/theme.css">
    <link rel="stylesheet" href="../../assets/css/top-navbar.css">
    <link rel="stylesheet" href="../css/device.css">
    <link rel="stylesheet" href="../../assets/css/monitoring.css">
    <link rel="icon" type="image/jpeg" href="../../business_adds/blogo.jpg">
    <script src="../../bootstrap_template/js/bootstrap.bundle.min.js" defer></script>
    <script src="../../assets/js/chart-loader.js" defer></script>
    <script src="../js/feeder.js?v=20261201" defer></script>
</head>
<body class="top-nav-page">
    <?php require '../../global/top-navbar.php'; ?>
    <div class="dashboard">
        <main class="main-content device-content">
            <?php require '../../global/monitoring-panel.php'; ?>
        </main>
    </div>
    <?php require 'manage-accounts.php'; ?>
</body>
</html>
