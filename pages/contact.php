<?php
/**
 * CLEAN&FAIRCOS - CONTACT PAGE  (/contact)
 * POST -> contact_messages table me save (admin inbox me dikhta hai)
 * Newsletter form (home page) bhi yahan POST karta hai (subject hidden).
 */
if (!defined('NURA')) { http_response_code(403); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim((string)($_POST['name'] ?? ''));
    $email   = trim((string)($_POST['email'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? 'General Inquiry'));
    $message = trim((string)($_POST['message'] ?? ''));
    $isNewsletter = isset($_POST['newsletter']);

    if ($isNewsletter) {
        /* Newsletter: sirf email chahiye */
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $st = db()->prepare('INSERT INTO contact_messages (name, email, subject, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, ?)');
            $st->execute(['Newsletter Subscriber', $email, 'Newsletter Subscription', 'Subscribed for 5% discount code.', date('Y-m-d H:i:s')]);
            flash('success', 'Shukriya! Aap subscribe ho gaye - 5% discount code aapke email par jayega.');
        } else {
            flash('error', 'Please enter a valid email address.');
        }
        redirect('');
    }

    $errors = [];
    if (mb_strlen($name) < 2)                        $errors[] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))  $errors[] = 'Please enter a valid email.';
    if (mb_strlen($message) < 10)                    $errors[] = 'Please write your message (min 10 characters).';
    if (mb_strlen($message) > 3000)                  $errors[] = 'Message is too long.';

    if ($errors) {
        flash('error', implode(' ', $errors));
        redirect('contact');
    }

    $st = db()->prepare('INSERT INTO contact_messages (name, email, subject, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, ?)');
    $st->execute([$name, $email, mb_substr($subject, 0, 150), $message, date('Y-m-d H:i:s')]);
    flash('success', 'Your message has been received! Hamari team 24 hours me reply karegi.');
    redirect('contact');
}

$pageTitle = 'Contact Us - ' . setting('site_name', 'Clean&FairCos');
$metaDesc  = 'Contact Clean&FairCos - phone, email, WhatsApp or visit us in Lahore. We reply within 24 hours.';

include ROOT_PATH . '/includes/header.php';
?>

<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('') ?>">Home</a></li>
                <li class="breadcrumb-item active">Contact</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container section-pad pt-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="text-center mb-5">
                <div class="section-eyebrow">We Love To Hear</div>
                <h1 class="section-title">Contact Us</h1>
                <p class="section-sub">Koi sawal ho - product, order ya wholesale - hum 24 hours me reply karte hain.</p>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="tile py-4"><i class="bi bi-telephone-fill"></i>
                        <div><strong>Phone</strong><div class="small text-muted mt-1"><?= e(setting('phone', '')) ?></div></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="tile py-4"><i class="bi bi-envelope-fill"></i>
                        <div><strong>Email</strong><div class="small text-muted mt-1"><?= e(setting('email', '')) ?></div></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="tile py-4"><i class="bi bi-geo-alt-fill"></i>
                        <div><strong>Visit</strong><div class="small text-muted mt-1"><?= e(setting('address', '')) ?></div></div>
                    </div>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card-panel">
                        <h5 class="mb-3">Send us a Message</h5>
                        <form action="<?= url('contact') ?>" method="post">
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Your Name *</label>
                                    <input class="form-control" type="text" name="name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email *</label>
                                    <input class="form-control" type="email" name="email" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Subject</label>
                                    <input class="form-control" type="text" name="subject" placeholder="Order question, wholesale, feedback...">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Message *</label>
                                    <textarea class="form-control" name="message" rows="5" required></textarea>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-main px-4" type="submit"><i class="bi bi-send me-1"></i> Send Message</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
