<?php
$staffBackendAction = 'dashboard';
require 'staff_backend.php';
$role = 'staff';
$currentPage = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aquatica | Staff Dashboard</title>
    <link rel="stylesheet" href="../../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/theme.css">
    <link rel="stylesheet" href="../../assets/css/top-navbar.css">
    <link rel="stylesheet" href="../../Admin/css/device.css">
    <link rel="stylesheet" href="../css/staff.css">
    <link rel="stylesheet" href="../../assets/css/monitoring.css">
    <link rel="icon" type="image/jpeg" href="../../business_adds/blogo.jpg">
    <script src="../../bootstrap_template/js/bootstrap.bundle.min.js" defer></script>
    <script src="../../assets/js/chart-loader.js" defer></script>
    <script src="../../Admin/js/feeder.js?v=20261201" defer></script>
</head>
<body class="top-nav-page">
    <?php require '../../global/top-navbar.php'; ?>

    <div class="dashboard">
        <main class="main-content staff-content">
            <section id="live-monitoring" aria-label="Live monitoring">
                <?php require '../../global/monitoring-panel.php'; ?>
            </section>

            <section class="row g-3 mt-4" aria-label="Recent transactions">
                <div class="col-12">
                    <div class="staff-panel">
                        <div class="staff-panel-heading">
                            <div>
                                <h2>Recent transactions</h2>
                                <p>Latest activity recorded by the team</p>
                            </div>
                            <a class="staff-link" href="transaction.php">Open transaction processing</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Transaction number</th>
                                        <th scope="col">Customer</th>
                                        <th scope="col">Products bought</th>
                                        <th scope="col">Quantity</th>
                                        <th scope="col">Total paid</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (isset($recentTransactionsResult) && $recentTransactionsResult->num_rows > 0): ?>
                                        <?php while ($recentTransaction = $recentTransactionsResult->fetch_assoc()): ?>
                                            <?php $dashboardProducts = json_decode($recentTransaction['product_bought'], true); ?>
                                            <tr>
                                                <td><?= htmlspecialchars((string) $recentTransaction['transaction_number'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= htmlspecialchars($recentTransaction['customer'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td>
                                                    <?php if (is_array($dashboardProducts)): ?>
                                                        <?php foreach ($dashboardProducts as $dashboardProduct => $dashboardItem): ?>
                                                            <?php if (is_array($dashboardItem) && isset($dashboardItem['product'], $dashboardItem['quantity'])): ?>
                                                                <div><?= htmlspecialchars((string) $dashboardItem['product'], ENT_QUOTES, 'UTF-8') ?> &times; <?= (int) $dashboardItem['quantity'] ?></div>
                                                            <?php else: ?>
                                                                <div><?= htmlspecialchars((string) $dashboardProduct, ENT_QUOTES, 'UTF-8') ?> &times; <?= (int) $dashboardItem ?></div>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <?= htmlspecialchars($recentTransaction['product_bought'], ENT_QUOTES, 'UTF-8') ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= (int) $recentTransaction['total_quantity'] ?></td>
                                                <td>&#8369;<?= number_format((float) $recentTransaction['total_paid'], 2) ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center text-secondary py-4">No transaction activity to show. Completed transactions will appear here.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
