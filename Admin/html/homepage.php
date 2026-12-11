<?php
require_once '../../global/auth.php';
if (empty($_SESSION['username']) || strtolower((string) ($_SESSION['role'] ?? '')) !== 'admin') {
    http_response_code(empty($_SESSION['username']) ? 401 : 403);
    header('Location: ../../login_page/html/login.php');
    exit('You do not have permission to access this page.');
}
require_once '../../api/config.php';
$dbConnection = $database->getConnection();
$salesTotalsResult = $dbConnection->query(
    'SELECT '
    . 'COALESCE(SUM(CASE WHEN created_at >= DATE_FORMAT(CURDATE(), \'%Y-%m-01\') '
    . 'AND created_at < DATE_ADD(DATE_FORMAT(CURDATE(), \'%Y-%m-01\'), INTERVAL 1 MONTH) '
    . 'THEN total_paid ELSE 0 END), 0) AS monthly_total, '
    . 'COALESCE(SUM(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) '
    . 'AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY) '
    . 'THEN total_paid ELSE 0 END), 0) AS weekly_total, '
    . 'COALESCE(SUM(CASE WHEN created_at >= CURDATE() AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY) '
    . 'THEN total_paid ELSE 0 END), 0) AS today_total '
    . 'FROM `transaction` WHERE created_at IS NOT NULL'
);
$salesTotals = $salesTotalsResult->fetch();
$transactionLogs = $dbConnection->query(
    'SELECT transaction_id, transaction_number, customer, product_bought, total_quantity, total_paid '
    . 'FROM `transaction` ORDER BY transaction_id DESC LIMIT 20'
)->fetchAll();
$role = 'admin';
$currentPage = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aquatica | Dashboard</title>
    <link rel="stylesheet" href="../../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/theme.css">
    <link rel="stylesheet" href="../css/homepage.css">
    <link rel="stylesheet" href="../../assets/css/top-navbar.css">
    <link rel="icon" type="image/jpeg" href="../../business_adds/blogo.jpg">
    <script src="../../bootstrap_template/js/bootstrap.bundle.min.js" defer></script>
</head>

<body class="top-nav-page">
    <?php require '../../global/top-navbar.php'; ?>
    <div class="dashboard">
        <main class="main-content">
            <header class="topbar">
                <div>
                    <p class="welcome-label">Nasugbu Aquatica Dashboard</p>
                    <h1>Admin / Owner Panel</h1>
                </div>
            </header>

            <section class="summary-section">
                <div class="row g-3">
                    <!-- Tank Condition -->
                    <div class="col-12 col-md-6 col-xl-3">
                        <article class="summary-card">
                            <div class="stat-icon mint" aria-hidden="true">&#128167;</div>
                            <p>Tank Condition</p>
                            <div class="stat-bottom"><strong>Live monitoring</strong></div>
                            <small>View current sensor health and history</small>
                            <a class="btn btn-sm btn-outline-success mt-2" href="device.php">Open monitoring</a>
                        </article>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <article class="summary-card">
                            <div class="stat-icon yellow" aria-hidden="true">&#128197;</div>
                            <p>Total Monthly Sales</p>
                            <div class="stat-bottom"><strong>&#8369;<?= number_format((float) $salesTotals['monthly_total'], 2) ?></strong></div>
                            <small>Sales recorded this month</small>
                        </article>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <article class="summary-card">
                            <div class="stat-icon blue" aria-hidden="true">&#128200;</div>
                            <p>Weekly Sales</p>
                            <div class="stat-bottom"><strong>&#8369;<?= number_format((float) $salesTotals['weekly_total'], 2) ?></strong></div>
                            <small>Sales over the past 7 days</small>
                        </article>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <article class="summary-card">
                            <div class="stat-icon mint" aria-hidden="true">&#8364;</div>
                            <p>Today Sales</p>
                            <div class="stat-bottom"><strong>&#8369;<?= number_format((float) $salesTotals['today_total'], 2) ?></strong></div>
                            <small>Sales recorded today</small>
                        </article>
                    </div>
                </div>
            </section>

            <div class="row g-3 lower-section">
                <div class="col-lg-7">
                    <section class="content-card sales-card">
                        <div class="card-heading">
                            <div>
                                <h2>Weekly Sales</h2>
                                <p>Your sales over the past 7 days</p>
                            </div>
                        </div>
                        <div class="chart">
                            <div class="chart-line"><span>&#8369;800</span></div>
                            <div class="chart-line"><span>&#8369;600</span></div>
                            <div class="chart-line"><span>&#8369;400</span></div>
                            <div class="chart-line"><span>&#8369;200</span></div>
                            <div class="chart-bars">
                                <div class="bar-item">
                                    <div class="bar" style="height: 45%"></div><span>Mon</span>
                                </div>
                                <div class="bar-item">
                                    <div class="bar" style="height: 70%"></div><span>Tue</span>
                                </div>
                                <div class="bar-item">
                                    <div class="bar" style="height: 55%"></div><span>Wed</span>
                                </div>
                                <div class="bar-item">
                                    <div class="bar" style="height: 85%"></div><span>Thu</span>
                                </div>
                                <div class="bar-item">
                                    <div class="bar" style="height: 65%"></div><span>Fri</span>
                                </div>
                                <div class="bar-item">
                                    <div class="bar" style="height: 95%"></div><span>Sat</span>
                                </div>
                                <div class="bar-item">
                                    <div class="bar" style="height: 75%"></div><span>Sun</span>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="col-lg-5">
                    <section class="content-card activity-card">
                        <div class="card-heading">
                            <div>
                                <h2>Monthly Sales</h2>
                                <p>Your sales breakdown this month</p>
                            </div>
                        </div>
                        <div class="chart">
                            <div class="chart-line"><span>&#8369;800</span></div>
                            <div class="chart-line"><span>&#8369;600</span></div>
                            <div class="chart-line"><span>&#8369;400</span></div>
                            <div class="chart-line"><span>&#8369;200</span></div>
                            <div class="chart-bars">
                                <div class="bar-item">
                                    <div class="bar" style="height: 60%"></div><span>Wk 1</span>
                                </div>
                                <div class="bar-item">
                                    <div class="bar" style="height: 80%"></div><span>Wk 2</span>
                                </div>
                                <div class="bar-item">
                                    <div class="bar" style="height: 50%"></div><span>Wk 3</span>
                                </div>
                                <div class="bar-item">
                                    <div class="bar" style="height: 90%"></div><span>Wk 4</span>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <section class="content-card mt-4" aria-labelledby="recent-transactions-title">
                <div class="card-heading" style="flex-wrap: wrap; align-items: flex-start;">
                    <div>
                        <h2 id="recent-transactions-title">Transaction logs</h2>
                        <p>Recent completed transactions</p>
                    </div>
                    <div style="width: min(100%, 320px); flex: 1 1 260px; max-width: 320px;">
                        <label class="visually-hidden" for="transaction-search">Search by customer name</label>
                        <input class="form-control" type="search" id="transaction-search" placeholder="Search by customer name..." autocomplete="off">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table system-data-table align-middle mb-0" style="font-size: 15px;">
                        <thead><tr><th scope="col">Transaction ID</th><th scope="col">Customer</th><th scope="col">Products and quantities</th><th scope="col">Total quantity</th><th scope="col">Total paid</th><th scope="col">Receipt</th></tr></thead>
                        <tbody>
                            <?php if ($transactionLogs !== []): ?>
                                <?php foreach ($transactionLogs as $transactionLog): ?>
                                    <?php $boughtProducts = json_decode($transactionLog['product_bought'], true); ?>
                                    <tr class="admin-transaction-row">
                                        <td><?= htmlspecialchars((string) $transactionLog['transaction_id'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) $transactionLog['customer'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?php if (is_array($boughtProducts)): ?>
                                                <?php foreach ($boughtProducts as $productName => $boughtProduct): ?>
                                                    <?php if (is_array($boughtProduct) && isset($boughtProduct['product'], $boughtProduct['quantity'])): ?>
                                                        <div><?= htmlspecialchars((string) $boughtProduct['product'], ENT_QUOTES, 'UTF-8') ?> &times; <?= (int) $boughtProduct['quantity'] ?></div>
                                                    <?php else: ?>
                                                        <div><?= htmlspecialchars((string) $productName, ENT_QUOTES, 'UTF-8') ?> &times; <?= (int) $boughtProduct ?></div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <?= htmlspecialchars((string) $transactionLog['product_bought'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= (int) $transactionLog['total_quantity'] ?></td>
                                        <td>&#8369;<?= number_format((float) $transactionLog['total_paid'], 2) ?></td>
                                        <td><button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#admin-receipt-<?= (int) $transactionLog['transaction_id'] ?>">View</button></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="transaction-search-empty" hidden><td colspan="6" class="text-center text-muted py-4">No matching transactions.</td></tr>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No transaction logs available.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <?php foreach ($transactionLogs as $transactionLog): ?>
                <?php $receiptProducts = json_decode($transactionLog['product_bought'], true); ?>
                <div class="modal fade admin-receipt-modal" id="admin-receipt-<?= (int) $transactionLog['transaction_id'] ?>" tabindex="-1" aria-labelledby="admin-receipt-title-<?= (int) $transactionLog['transaction_id'] ?>" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <div><p class="welcome-label mb-1">TRANSACTION RECEIPT</p><h2 class="modal-title fs-5" id="admin-receipt-title-<?= (int) $transactionLog['transaction_id'] ?>">Transaction #<?= (int) $transactionLog['transaction_id'] ?></h2></div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4" style="font-size: 15px;">
                                <dl class="row mb-4">
                                    <dt class="col-sm-5">Transaction number</dt><dd class="col-sm-7"><?= htmlspecialchars((string) (($transactionLog['transaction_number'] ?? '') ?: $transactionLog['transaction_id']), ENT_QUOTES, 'UTF-8') ?></dd>
                                    <dt class="col-sm-5">Customer</dt><dd class="col-sm-7"><?= htmlspecialchars((string) $transactionLog['customer'], ENT_QUOTES, 'UTF-8') ?></dd>
                                    <dt class="col-sm-5">Mode of payment</dt><dd class="col-sm-7">&#8212;</dd>
                                </dl>
                                <div class="table-responsive">
                                    <table class="table system-data-table align-middle mb-0">
                                        <thead><tr><th scope="col">Product</th><th scope="col">Qty</th><th scope="col">Amount</th></tr></thead>
                                        <tbody>
                                            <?php if (is_array($receiptProducts) && $receiptProducts !== []): ?>
                                                <?php foreach ($receiptProducts as $productName => $receiptProduct): ?>
                                                    <?php
                                                    $receiptProductName = is_array($receiptProduct) ? ($receiptProduct['product'] ?? $productName) : $productName;
                                                    $receiptQuantity = is_array($receiptProduct) ? ($receiptProduct['quantity'] ?? 0) : $receiptProduct;
                                                    ?>
                                                    <tr><td><?= htmlspecialchars((string) $receiptProductName, ENT_QUOTES, 'UTF-8') ?></td><td><?= (int) $receiptQuantity ?></td><td>&#8212;</td></tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr><td colspan="3" class="text-center text-muted py-3">No items recorded.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-between border-top mt-3 pt-3"><strong>Total</strong><strong>&#8369;<?= number_format((float) $transactionLog['total_paid'], 2) ?></strong></div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

        </main>
    </div>
<?php require 'manage-accounts.php'; ?>
<script>
const transactionSearch = document.getElementById('transaction-search');
if (transactionSearch) {
    transactionSearch.addEventListener('input', function () {
        const query = transactionSearch.value.trim().toLocaleLowerCase();
        const rows = Array.from(document.querySelectorAll('.admin-transaction-row'));
        let visibleRows = 0;
        rows.forEach(function (row) {
            const searchableText = row.cells[1].textContent.toLocaleLowerCase();
            const matches = searchableText.includes(query);
            row.hidden = !matches;
            if (matches) visibleRows += 1;
        });
        const emptyRow = document.getElementById('transaction-search-empty');
        if (emptyRow) emptyRow.hidden = visibleRows > 0;
    });
}
</script>
</body>

</html>
