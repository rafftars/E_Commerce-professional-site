<?php
/**
 * CLEAN&FAIRCOS - 404 PAGE
 * =====================================================
 * Har unknown URL aur missing product/category yahan aata hai.
 * HTTP 404 status caller (index.php ya product/category page) set karta hai.
 */
if (!defined('NURA')) { http_response_code(403); exit; }

$pageTitle = 'Page Not Found - ' . setting('site_name', 'Clean&FairCos');
$metaDesc  = 'The page you are looking for does not exist.';

include ROOT_PATH . '/includes/header.php';
?>

<div class="container">
    <div class="notfound">
        <div class="code">404</div>
        <h2>Oops! Page Not Found</h2>
        <p class="text-muted">Jo page aap dhoond rahe hain wo exist nahi karta, move ho gaya hai,<br>ya URL ghalat type hua hai.</p>
        <form class="row justify-content-center g-2 my-4" style="max-width: 420px; margin: 0 auto;" action="<?= url('shop') ?>" method="get">
            <div class="col-8">
                <input type="text" name="q" class="form-control" placeholder="Search products...">
            </div>
            <div class="col-4">
                <button class="btn btn-main w-100" type="submit">Search</button>
            </div>
        </form>
        <div class="mt-2">
            <a class="btn btn-outline-main me-2" href="<?= url('') ?>"><i class="bi bi-house me-1"></i>Home</a>
            <a class="btn btn-main" href="<?= url('shop') ?>">Shop All</a>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
