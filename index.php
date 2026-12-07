<?php
require_once __DIR__ . '/database_conn.php';

$products = [];
$result = $conn->query('SELECT product, cost_per_piece, quantity, product_image FROM inventory_management WHERE quantity > 0 ORDER BY product');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    $result->free();
}

function previewEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Discover Nasugbu Aquatica and browse products currently in stock.">
    <title>Nasugbu Aquatica | Business Preview</title>
    <link rel="stylesheet" href="assets/css/theme.css">
    <link rel="stylesheet" href="assets/css/public-preview.css">
    <link rel="icon" type="image/jpeg" href="business_adds/blogo.jpg">
</head>
<body>
    <header class="preview-header">
        <a class="preview-brand" href="index.php" aria-label="Nasugbu Aquatica home">
            <img src="business_adds/blogo.jpg" alt="">
            <span>Nasugbu Aquatica</span>
        </a>
        <a class="login-button" href="login_page/html/login.php">Login</a>
    </header>

    <main class="preview-main">
        <section class="intro" aria-labelledby="intro-title">
            <p class="eyebrow">WELCOME</p>
            <h1 id="intro-title">A little about us</h1>
            <p>Nasugbu Aquatica is a local aquatic business offering a selection of products for aquarium owners. Browse what’s currently available below.</p>
        </section>

        <section class="products-section" aria-labelledby="products-title">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">IN STOCK</p>
                    <h2 id="products-title">Available products</h2>
                </div>
                <span class="product-count"><?= count($products) ?> items</span>
            </div>
            <form class="product-search" id="product-search-form" role="search">
                <label class="visually-hidden" for="product-search-input">Search available products</label>
                <input id="product-search-input" type="search" placeholder="Search products..." autocomplete="off">
                <button type="submit">Search</button>
            </form>
            <div class="product-list" id="product-list" role="region" aria-label="Available products" tabindex="0">
                <?php if ($products === []): ?>
                    <p class="empty-state">No products are currently available.</p>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                        $imageInfo = !empty($product['product_image'])
                            ? getimagesizefromstring($product['product_image'])
                            : false;
                        $imageMime = $imageInfo !== false ? ($imageInfo['mime'] ?? '') : '';
                        $allowedImageMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                        ?>
                        <article class="product-card" data-product-name="<?= previewEscape((string) $product['product']) ?>">
                            <div class="product-image">
                                <?php if ($imageInfo !== false && in_array($imageMime, $allowedImageMimes, true)): ?>
                                    <img src="data:<?= previewEscape($imageMime) ?>;base64,<?= base64_encode($product['product_image']) ?>" alt="<?= previewEscape((string) $product['product']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span aria-hidden="true">Aquatica</span>
                                <?php endif; ?>
                            </div>
                            <footer class="product-card-footer">
                                <h3><?= previewEscape((string) $product['product']) ?></h3>
                                <strong class="product-price">&#8369;<?= number_format((float) $product['cost_per_piece'], 2) ?></strong>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <p class="empty-state search-empty" id="search-empty" hidden>No matching products found.</p>
            <p class="table-note">Stock and prices may change.</p>
        </section>
    </main>

    <footer class="preview-footer">Nasugbu Aquatica</footer>
    <script>
        const searchForm = document.getElementById('product-search-form');
        const searchInput = document.getElementById('product-search-input');
        const productCards = [...document.querySelectorAll('.product-card')];
        const noMatches = document.getElementById('search-empty');

        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const query = searchInput.value.trim().toLocaleLowerCase();
            let visibleCount = 0;

            productCards.forEach((card) => {
                const matches = card.dataset.productName.toLocaleLowerCase().includes(query);
                card.hidden = !matches;
                if (matches) visibleCount += 1;
            });

            noMatches.hidden = visibleCount > 0 || productCards.length === 0;
        });

        searchInput.addEventListener('input', () => {
            if (searchInput.value.trim() === '') searchForm.requestSubmit();
        });
    </script>
</body>
</html>
