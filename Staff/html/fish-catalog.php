<?php
$staffBackendAction = 'catalog';
require 'staff_backend.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aquatica | Fish Catalog</title>
    <link rel="stylesheet" href="../../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/theme.css">
    <link rel="stylesheet" href="../../assets/css/top-navbar.css">
    <link rel="stylesheet" href="../../assets/css/fish-catalog.css">
    <link rel="icon" type="image/jpeg" href="../../business_adds/blogo.jpg">
    <script src="../../bootstrap_template/js/bootstrap.bundle.min.js" defer></script>
    <script src="../js/staff-panels.js" defer></script>
</head>
<body class="catalog-page">
    <?php
    $role = 'staff';
    $currentPage = 'Fish Catalog';
    require '../../global/top-navbar.php';
    ?>

    <main class="catalog-main">
        <header class="catalog-heading">
            <div>
                <p class="eyebrow">Product reference</p>
                <h1>Fish Catalog</h1>
                <p>Browse products and images saved in inventory.</p>
            </div>
            <a class="btn btn-outline-secondary catalog-inventory-link" href="inventory-management.php">View inventory</a>
        </header>

        <div class="catalog-toolbar">
            <div>
                <strong>Inventory products</strong>
                <br>
                <small><span data-results-count><?= $catalogResult ? $catalogResult->num_rows : 0 ?></span> items available</small>
            </div>
            <div class="input-group catalog-search">
                <span class="input-group-text" aria-hidden="true">&#8982;</span>
                <input class="form-control" type="search" placeholder="Search fish catalog"
                       aria-label="Search fish catalog" data-search-for="catalog-list">
            </div>
        </div>

        <section class="row g-3 catalog-grid" id="catalog-list" aria-label="Fish catalog items">
            <?php if ($catalogResult === null || $catalogResult->num_rows === 0): ?>
                <div class="col-12">
                    <div class="catalog-empty">
                        <strong>No products in inventory</strong>
                        <p>Add products in inventory to show them here.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php while ($fish = $catalogResult->fetch_assoc()): ?>
                    <?php
                    $productName = (string) ($fish['product'] ?? '');
                    $imageInfo = isset($fish['product_image']) && $fish['product_image'] !== ''
                        ? getimagesizefromstring($fish['product_image'])
                        : false;
                    ?>
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3"
                         data-search-card
                         data-search="<?= htmlspecialchars($productName, ENT_QUOTES, 'UTF-8') ?>">
                        <article class="catalog-card h-100">
                            <div class="catalog-card-art">
                                <?php if ($imageInfo !== false): ?>
                                    <img src="data:<?= htmlspecialchars($imageInfo['mime'], ENT_QUOTES, 'UTF-8') ?>;base64,<?= base64_encode($fish['product_image']) ?>"
                                         alt="<?= htmlspecialchars($productName, ENT_QUOTES, 'UTF-8') ?>">
                                <?php else: ?>
                                    <div class="catalog-image-placeholder"
                                         role="img"
                                         aria-label="No image available for <?= htmlspecialchars($productName, ENT_QUOTES, 'UTF-8') ?>"></div>
                                <?php endif; ?>
                            </div>
                            <div class="catalog-card-body">
                                <div class="catalog-card-title-row">
                                    <h2><?= htmlspecialchars($productName, ENT_QUOTES, 'UTF-8') ?></h2>
                                    <button class="btn btn-outline-secondary btn-sm catalog-view-button"
                                            type="button"
                                            data-view-fish>View</button>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endwhile; ?>
                <div class="col-12" data-search-empty hidden>
                    <div class="catalog-empty">
                        <strong>No matching products found</strong>
                        <p>Try another product name.</p>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <div class="modal fade" id="fish-image-modal" tabindex="-1"
             aria-labelledby="fish-image-modal-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl">
                <div class="modal-content catalog-image-modal">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="fish-image-modal-title">Product image</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <img id="fish-image-modal-image" src="" alt="" hidden>
                        <p id="fish-image-modal-empty" class="text-secondary text-center mb-0">No image available for this product.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.querySelectorAll('[data-view-fish]').forEach(function (button) {
            button.addEventListener('click', function () {
                const card = button.closest('.catalog-card');
                const productName = card.querySelector('h2').textContent;
                const cardImage = card.querySelector('.catalog-card-art img');
                const modalImage = document.getElementById('fish-image-modal-image');
                const emptyMessage = document.getElementById('fish-image-modal-empty');
                const modalElement = document.getElementById('fish-image-modal');

                document.getElementById('fish-image-modal-title').textContent = productName;
                if (cardImage) {
                    modalImage.src = cardImage.src;
                    modalImage.alt = productName;
                    modalImage.hidden = false;
                    emptyMessage.hidden = true;
                } else {
                    modalImage.removeAttribute('src');
                    modalImage.alt = '';
                    modalImage.hidden = true;
                    emptyMessage.hidden = false;
                }

                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            });
        });
    </script>
</body>
</html>
