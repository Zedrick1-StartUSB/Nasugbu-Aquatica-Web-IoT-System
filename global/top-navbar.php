<?php
$navbarRole = strtolower((string) ($role ?? ($_SESSION['role'] ?? '')));
$navbarUser = (string) ($_SESSION['username'] ?? 'User');
$navbarCurrent = (string) ($currentPage ?? '');

$navbarLinks = $navbarRole === 'admin'
    ? [
        ['Dashboard', 'homepage.php', 'page'],
        ['Inventory', 'inventory.php', 'page'],
        ['Device Monitoring', 'device.php', 'page'],
        ['Manage accounts', '#accountsModal', 'modal'],
        ['Create account', '../../login_page/html/signup.php', 'page'],
    ]
    : [
        ['Dashboard', 'staff.php', 'page'],
        ['Live monitoring', 'staff.php#live-monitoring', 'page'],
        ['Fish Catalog', 'fish-catalog.php', 'page'],
        ['Inventory', 'inventory-management.php', 'page'],
        ['Billing', 'transaction.php', 'page'],
    ];

$navbarPrefix = $navbarRole === 'admin' ? '../../Admin/html/' : '../../Staff/html/';
?>
<nav class="navbar navbar-expand-lg aquatica-navbar" aria-label="Primary navigation">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= htmlspecialchars($navbarPrefix . ($navbarRole === 'admin' ? 'homepage.php' : 'staff.php'), ENT_QUOTES, 'UTF-8') ?>">
            <img class="aquatica-brand-logo" src="../../business_adds/blogo.jpg" alt="Nasugbu Aquatica logo"
                 onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
            <span class="navbar-brand-copy">
                <span class="navbar-brand-name">Nasugbu Aquatica</span>
                <span class="aquatica-user">
                    <strong><?= htmlspecialchars($navbarUser, ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars(ucfirst($navbarRole), ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#aquaticaMainNav"
                aria-controls="aquaticaMainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="aquaticaMainNav">
            <ul class="navbar-nav">
                <?php foreach ($navbarLinks as $navbarLink): ?>
                    <?php $isCurrent = $navbarLink[0] === $navbarCurrent; ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $isCurrent ? ' active' : '' ?>"
                           href="<?= htmlspecialchars($navbarLink[2] === 'modal' ? $navbarLink[1] : $navbarPrefix . $navbarLink[1], ENT_QUOTES, 'UTF-8') ?>"
                           <?= $navbarLink[2] === 'modal' ? 'data-bs-toggle="modal" data-bs-target="#accountsModal"' : '' ?>
                           <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                            <?= htmlspecialchars($navbarLink[0], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="aquatica-nav-footer">
                <a class="nav-link aquatica-logout" href="../../login_page/logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>
<script>
    document.querySelectorAll('#aquaticaMainNav .nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.bootstrap && window.innerWidth < 992) {
                const menu = bootstrap.Collapse.getOrCreateInstance(
                    document.getElementById('aquaticaMainNav'),
                    { toggle: false }
                );
                menu.hide();
            }
        });
    });
</script>
