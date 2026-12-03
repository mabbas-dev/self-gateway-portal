<?php
declare(strict_types=1);

/** @var string|null $shopUrl */
if (empty($shopUrl)) {
    return;
}
?>
<div class="shop-back">
    <a class="back-shop" href="<?= e($shopUrl) ?>">← Back to Shop</a>
</div>