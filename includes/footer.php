<!-- ─── Site Footer (KLUBB 10) ───────────────────────────── -->
<footer class="site-footer" id="site-footer">
    <div class="footer-grid">
        <div class="footer-col" id="about-section">
            <div class="footer-brand">
                <?php $footerLightLogoUrl = get_site_logo_light(); ?>
                <span class="footer-logo-badge<?= $footerLightLogoUrl ? ' has-light-logo' : '' ?>">
                    <img src="<?= escHtml(get_site_logo()) ?>" alt="<?= escHtml(SITE_NAME) ?> Logo" class="footer-logo-img logo-img--dark">
                    <?php if ($footerLightLogoUrl): ?>
                        <img src="<?= escHtml($footerLightLogoUrl) ?>" alt="<?= escHtml(SITE_NAME) ?> Logo" class="footer-logo-img logo-img--light">
                    <?php endif; ?>
                </span>
                <div>
                    <div class="footer-brand-name"><?= escHtml(SITE_FULL_NAME) ?></div>
                    <div class="footer-tagline">Discover happiness.</div>
                </div>
            </div>
            <p class="footer-desc">
                KLUBB 10 A Unit of KLUBB STORIES HOSPITALITY PVT. LTD. Located in the heart of Gariahat, Kolkata, India.
            </p>
            <div class="footer-socials">
                <a href="https://www.instagram.com/klubb_10/?hl=en" target="_blank" rel="noopener">Instagram</a>
                <a href="https://www.facebook.com/klubb10" target="_blank" rel="noopener">Facebook</a>
            </div>
        </div>

        <div class="footer-col">
            <h4 class="footer-heading">Quick Links</h4>
            <ul class="footer-links">
                <li><a href="https://klubb10.com/" target="_blank" rel="noopener">Home</a></li>
                <li><a href="https://klubb10.com/about" target="_blank" rel="noopener">About Us</a></li>
                <li><a href="https://klubb10.com/menu" target="_blank" rel="noopener">Menu</a></li>
                <li><a href="https://klubb10.com/gallery" target="_blank" rel="noopener">Gallery</a></li>
                <li><a href="https://klubb10.com/event/bollywood-saturday" target="_blank" rel="noopener">Bollywood Saturday</a></li>
                <li><a href="https://klubb10.com/events" target="_blank" rel="noopener">Events</a></li>
                <li><a href="https://klubb10.com/contact" target="_blank" rel="noopener">Contact Us</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4 class="footer-heading">Important Links</h4>
            <ul class="footer-links">
                <li><a href="https://klubb10.com/page?id=privacy-policy" target="_blank" rel="noopener">Privacy Policy</a></li>
                <li><a href="https://klubb10.com/page?id=terms-conditions" target="_blank" rel="noopener">Terms &amp; Conditions</a></li>
                <li><a href="https://klubb10.com/page?id=return-refund-policy" target="_blank" rel="noopener">Return &amp; Refund Policy</a></li>
                <li><a href="https://klubb10.com/page?id=cancellation-policy" target="_blank" rel="noopener">Cancellation Policy</a></li>
                <li><a href="https://klubb10.com/page?id=shipping-delivery-policy" target="_blank" rel="noopener">Shipping &amp; Delivery Policy</a></li>
            </ul>
        </div>

        <div class="footer-col" id="contact-section">
            <h4 class="footer-heading">Contact &amp; Reserve</h4>
            <p class="footer-contact-item"><i class="bi bi-geo-alt" aria-hidden="true"></i> No. 26, Banik Tower, Junction, Gol Park, Hindusthan Park, Gariahat, Kolkata, West Bengal 700029, India</p>
            <p class="footer-contact-item"><i class="bi bi-telephone" aria-hidden="true"></i> <a href="tel:+918240437319">+91 8240437319</a> · <a href="tel:+919830391144">+91 9830391144</a></p>
            <p class="footer-contact-item"><i class="bi bi-calendar-event" aria-hidden="true"></i> Corporate Event: <a href="tel:+916291301010">+91 6291301010</a></p>
            <p class="footer-contact-item"><i class="bi bi-envelope" aria-hidden="true"></i> <a href="mailto:info@klubb10.com">info@klubb10.com</a></p>
            <p class="footer-contact-item"><i class="bi bi-clock" aria-hidden="true"></i> Sun–Thu: 11:00 AM – 11:59 PM · Fri–Sat: 11:00 AM – 01:00 AM</p>
            <a href="https://klubb10.com/reserve-table" target="_blank" rel="noopener" class="footer-reserve-btn">Reserve Now</a>
        </div>
    </div>

    <div class="footer-bottom">
        Copyright &copy; KLUBB 10 A Unit of KLUBB STORIES HOSPITALITY PVT. LTD. | <?= date('Y') ?> All Rights Reserved.
        Design and Developed by <a href="https://preconetindia.com/" target="_blank" rel="noopener">Preconet Technologies</a>
    </div>
</footer>
