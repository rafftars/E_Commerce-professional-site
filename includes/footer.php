<?php
/**
 * CLEAN&FAIRCOS - FOOTER (storefront layout bottom)
 * =====================================================
 * 4 columns: About / Contact / Shop links / Helpful links
 * + social icons + payment methods + floating buttons.
 */
if (!defined('NURA')) { http_response_code(403); exit; }
$cats = all_categories();
?>
</main>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <h6><?= e(setting('site_name', 'Clean&FairCos')) ?></h6>
                <p class="small">
                    <?= e(setting('site_tagline', 'Pure Beauty, Naturally')) ?> - Korean-inspired skincare
                    and beauty essentials, delivered all over Pakistan with cash on delivery.
                </p>
                <div class="social mt-3">
                    <a href="<?= e(setting('facebook', '#')) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="<?= e(setting('instagram', '#')) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="https://wa.me/<?= e(setting('whatsapp', '')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <h6>Contact</h6>
                <div class="contact-item"><i class="bi bi-geo-alt-fill"></i><span><?= e(setting('address', '')) ?></span></div>
                <div class="contact-item"><i class="bi bi-telephone-fill"></i><span><?= e(setting('phone', '')) ?></span></div>
                <div class="contact-item"><i class="bi bi-envelope-fill"></i><span><?= e(setting('email', '')) ?></span></div>
            </div>
            <div class="col-lg-2 col-md-6">
                <h6>Shop</h6>
                <a href="<?= url('shop') ?>">Shop All</a><br>
                <?php foreach (array_slice($cats, 0, 5) as $c): ?>
                    <a href="<?= url('category/' . $c['slug']) ?>"><?= e($c['name']) ?></a><br>
                <?php endforeach; ?>
            </div>
            <div class="col-lg-2 col-md-6">
                <h6>Helpful Links</h6>
                <a href="<?= url('track-order') ?>">Track Order</a><br>
                <a href="<?= url('my-account') ?>">My Account</a><br>
                <a href="<?= url('about') ?>">About Us</a><br>
                <a href="<?= url('contact') ?>">Contact Us</a><br>
                <a href="<?= url('sitemap.xml') ?>">Sitemap</a>
            </div>
            <div class="col-lg-2 col-md-6">
                <h6>We Accept</h6>
                <span class="payment-chip d-inline-block mb-2">Cash on Delivery</span><br>
                <span class="payment-chip d-inline-block mb-2">Bank Transfer</span><br>
                <span class="payment-chip d-inline-block">Easypaisa / JazzCash</span>
            </div>
        </div>
        <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> <?= e(setting('site_name', 'Clean&FairCos')) ?> - All Rights Reserved</span>
            <span>spider software solutions</span>
        </div>
    </div>
</footer>

<!-- Floating buttons -->
<?php if (setting('whatsapp')): ?>
<a class="whatsapp-float" href="https://wa.me/<?= e(setting('whatsapp', '')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp chat">
    <i class="bi bi-whatsapp"></i>
</a>
<?php endif; ?>
<button class="back-top" type="button" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>

<!-- Scripts (local vendor files) -->
<script src="<?= asset('vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/sweetalert.js') ?>"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
