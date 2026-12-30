<?php
$email = (string) setting('store_email', 'support@jsfit.com');
$phone = (string) setting('store_phone', '+92 300 1234567');
$whatsapp = (string) setting('store_whatsapp', $phone);
$address = (string) setting('store_address', 'Gulberg III, Lahore, Pakistan');
$hours = (string) setting('store_hours', 'Mon–Sat · 10:00 AM – 7:00 PM IST');
$waDigits = preg_replace('/\D+/', '', $whatsapp) ?: '';
$ig = (string) setting('instagram_url', '');
$fb = (string) setting('facebook_url', '');
$yt = (string) setting('youtube_url', '');
?>
<section class="contact-hero">
  <div class="contact-hero-bg" aria-hidden="true"></div>
  <div class="container contact-hero-inner">
    <p class="contact-kicker">JASFIT Support</p>
    <h1>
      <span>Let’s Talk</span>
      <strong>Performance</strong>
    </h1>
    <p class="contact-lead">Orders, product guidance, or delivery questions — our team replies fast on email, phone, and WhatsApp.</p>
    <div class="contact-hero-actions">
      <a class="btn btn-primary" href="#contact-form">Send a Message</a>
      <?php if ($waDigits !== ''): ?>
        <a class="btn btn-outline contact-wa" href="https://wa.me/<?= e($waDigits) ?>" target="_blank" rel="noopener">
          <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
          WhatsApp Us
        </a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="contact-section">
  <div class="container contact-layout">
    <aside class="contact-info reveal">
      <div class="contact-info-head">
        <h2>Reach JASFIT</h2>
        <p>Pick the channel that suits you. We keep replies clear and practical.</p>
      </div>

      <div class="contact-tiles">
        <a class="contact-tile" href="mailto:<?= e($email) ?>">
          <span class="contact-tile-icon" aria-hidden="true"><i class="fa-solid fa-envelope"></i></span>
          <span class="contact-tile-body">
            <strong>Email</strong>
            <span><?= e($email) ?></span>
          </span>
        </a>
        <a class="contact-tile" href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>">
          <span class="contact-tile-icon" aria-hidden="true"><i class="fa-solid fa-phone"></i></span>
          <span class="contact-tile-body">
            <strong>Phone</strong>
            <span><?= e($phone) ?></span>
          </span>
        </a>
        <?php if ($waDigits !== ''): ?>
        <a class="contact-tile" href="https://wa.me/<?= e($waDigits) ?>" target="_blank" rel="noopener">
          <span class="contact-tile-icon" aria-hidden="true"><i class="fa-brands fa-whatsapp"></i></span>
          <span class="contact-tile-body">
            <strong>WhatsApp</strong>
            <span><?= e($whatsapp) ?></span>
          </span>
        </a>
        <?php endif; ?>
        <div class="contact-tile is-static">
          <span class="contact-tile-icon" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span>
          <span class="contact-tile-body">
            <strong>Store Address</strong>
            <span><?= e($address) ?></span>
          </span>
        </div>
        <div class="contact-tile is-static">
          <span class="contact-tile-icon" aria-hidden="true"><i class="fa-regular fa-clock"></i></span>
          <span class="contact-tile-body">
            <strong>Support Hours</strong>
            <span><?= e($hours) ?></span>
          </span>
        </div>
      </div>

      <?php if ($ig || $fb || $yt): ?>
      <div class="contact-social">
        <span>Follow the brand</span>
        <div>
          <?php if ($ig): ?><a href="<?= e($ig) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
          <?php if ($fb): ?><a href="<?= e($fb) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><?php endif; ?>
          <?php if ($yt): ?><a href="<?= e($yt) ?>" target="_blank" rel="noopener" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if (!empty($page['content'])): ?>
        <div class="contact-cms rich-text"><?= safe_html($page['content'] ?? '') ?></div>
      <?php endif; ?>
    </aside>

    <div class="contact-form-panel reveal" id="contact-form">
      <div class="contact-form-head">
        <p class="contact-kicker light">Message desk</p>
        <h2>Send us a note</h2>
        <p>Share your order ID if you have one — it helps us reply faster.</p>
      </div>

      <?php if (!empty($sent)): ?>
        <div class="alert alert-success contact-alert">Message received. We’ll get back to you soon.</div>
      <?php endif; ?>
      <?php if (!empty($error)): ?>
        <div class="alert alert-error contact-alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" class="contact-form" novalidate>
        <?= csrf_field() ?>
        <div class="contact-form-grid">
          <div class="form-group">
            <label for="contact-name">Full name</label>
            <input class="form-control" id="contact-name" name="name" autocomplete="name" required placeholder="Your name">
          </div>
          <div class="form-group">
            <label for="contact-email">Email</label>
            <input class="form-control" id="contact-email" type="email" name="email" autocomplete="email" required placeholder="you@email.com">
          </div>
          <div class="form-group">
            <label for="contact-phone">Phone <span>(optional)</span></label>
            <input class="form-control" id="contact-phone" type="tel" name="phone" autocomplete="tel" placeholder="+92 300 1234567">
          </div>
          <div class="form-group">
            <label for="contact-subject">Topic</label>
            <select class="form-control" id="contact-subject" name="subject">
              <option value="General">General enquiry</option>
              <option value="Order">Order status</option>
              <option value="Product">Product guidance</option>
              <option value="Returns">Returns / refunds</option>
              <option value="Wholesale">Wholesale</option>
            </select>
          </div>
          <div class="form-group full">
            <label for="contact-message">Message</label>
            <textarea class="form-control" id="contact-message" name="message" rows="6" required placeholder="How can we help?"></textarea>
          </div>
        </div>
        <button class="btn btn-primary contact-submit" type="submit">
          Send Message
          <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </button>
      </form>
    </div>
  </div>
</section>
