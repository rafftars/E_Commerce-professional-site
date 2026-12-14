<?php
/**
 * CLEAN&FAIRCOS - ADMIN FOOTER LAYOUT
 */
if (!defined('NURA')) { http_response_code(403); exit; }
?>
        </div><!-- /admin-content -->
        <footer class="text-center text-muted small py-3 border-top bg-white">
            &copy; <?= date('Y') ?> Clean&FairCos Admin - Built with Core PHP &amp; MySQL
        </footer>
    </div><!-- /admin-main -->
</div><!-- /admin-wrapper -->

<script src="<?= asset('vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/sweetalert.js') ?>"></script>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
