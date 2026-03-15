</main><!-- /main-content -->

<!-- Footer -->
<footer class="site-footer">
    <!-- Pre-footer CTA strip -->
    <div class="footer-cta-strip">
        <div class="container">
            <div class="row align-items-center gy-3">
                <div class="col-md-7">
                    <h3 class="fw-bold mb-1 text-white">Ready to spark your creative career?</h3>
                    <p class="mb-0 text-white-50">Join thousands of students transforming their skills in Dubai &amp; the UAE.</p>
                </div>
                <div class="col-md-5 text-md-end">
                    <a href="/mind/register.php" class="btn btn-light fw-bold px-4 py-2 me-2 shadow-sm">
                        <i class="fas fa-rocket me-2"></i>Enroll Now
                    </a>
                    <a href="/mind/courses.php" class="btn btn-outline-light px-4 py-2">Browse Courses</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main footer body -->
    <div class="footer-body">
        <div class="container">
            <div class="row g-5">
                <!-- Brand -->
                <div class="col-lg-4 col-md-6">
                    <a href="/mind/index.php">
                        <img src="/mind/assets/img/logo.png" alt="MindSpark" height="44" class="mb-4 footer-logo">
                    </a>
                    <p class="footer-desc">Dubai-based online learning academy offering professional graphic design, AI tools, and career-readiness courses. Licensed in Sharjah SRTIP, UAE.</p>
                    <div class="footer-social mt-3">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                        <a href="https://wa.me/971000000000" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>

                <!-- Courses -->
                <div class="col-lg-2 col-md-3 col-6">
                    <h6 class="footer-heading">Courses</h6>
                    <ul class="footer-links">
                        <li><a href="/mind/courses.php">All Courses</a></li>
                        <li><a href="/mind/courses.php?category=Graphic+Design">Graphic Design</a></li>
                        <li><a href="/mind/courses.php?category=AI+Tools">AI Tools</a></li>
                        <li><a href="/mind/courses.php?category=Canva">Canva</a></li>
                        <li><a href="/mind/courses.php">Career Launch</a></li>
                    </ul>
                </div>

                <!-- Company -->
                <div class="col-lg-2 col-md-3 col-6">
                    <h6 class="footer-heading">Company</h6>
                    <ul class="footer-links">
                        <li><a href="/mind/page.php?slug=about">About Us</a></li>
                        <li><a href="/mind/page.php?slug=pricing">Pricing</a></li>
                        <li><a href="/mind/gallery.php">Gallery</a></li>
                        <li><a href="/mind/blog.php">Blog</a></li>
                        <li><a href="/mind/page.php?slug=contact">Contact</a></li>
                    </ul>
                </div>

                <!-- Contact -->
                <div class="col-lg-4 col-md-6">
                    <h6 class="footer-heading">Get in Touch</h6>
                    <ul class="footer-contact-list">
                        <li>
                            <span class="fc-icon"><i class="fab fa-whatsapp"></i></span>
                            <a href="https://wa.me/971000000000" target="_blank">WhatsApp Us</a>
                        </li>
                        <li>
                            <span class="fc-icon"><i class="fas fa-envelope"></i></span>
                            <a href="mailto:info@mindsparkacademy.ae">info@mindsparkacademy.ae</a>
                        </li>
                        <li>
                            <span class="fc-icon"><i class="fas fa-map-marker-alt"></i></span>
                            <span>Sharjah SRTIP, UAE</span>
                        </li>
                    </ul>
                    <!-- Newsletter strip -->
                    <div class="footer-newsletter mt-4">
                        <p class="small text-white-50 mb-2">Get course updates &amp; offers:</p>
                        <form class="d-flex gap-2" onsubmit="return false;">
                            <input type="email" class="form-control form-control-sm footer-email-input" placeholder="your@email.com">
                            <button class="btn btn-gradient btn-sm px-3 flex-shrink-0">Join</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer bottom -->
    <div class="footer-bottom">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <p class="mb-0 small">&copy; <?php echo date('Y'); ?> MindSpark Academy. All rights reserved. Licensed in Sharjah SRTIP, UAE.</p>
            <div class="d-flex gap-3">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="#">Cookie Policy</a>
            </div>
        </div>
    </div>
</footer>

<style>
/* ── FOOTER STYLES ── */
.site-footer { background: #0B1120; font-family: 'Inter', sans-serif; }

.footer-cta-strip {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--dark-navy) 100%);
    padding: 40px 0;
}

.footer-body { padding: 64px 0 48px; }

.footer-logo { filter: brightness(0) invert(1); opacity: .9; }

.footer-desc { color: #8896A0; font-size: .875rem; line-height: 1.7; }

.footer-social { display: flex; gap: 10px; }
.footer-social a {
    width: 36px; height: 36px;
    border-radius: 8px;
    background: rgba(255,255,255,.06);
    color: #8896A0;
    display: flex; align-items: center; justify-content: center;
    font-size: .85rem;
    transition: background .2s, color .2s, transform .2s;
    text-decoration: none;
}
.footer-social a:hover { background: var(--primary-blue); color: #fff; transform: translateY(-2px); }

.footer-heading { color: #fff; font-weight: 700; font-size: .8rem; text-transform: uppercase; letter-spacing: 1.2px; margin-bottom: 18px; }

.footer-links { list-style: none; padding: 0; margin: 0; }
.footer-links li { margin-bottom: 10px; }
.footer-links a { color: #8896A0; font-size: .875rem; text-decoration: none; transition: color .2s; }
.footer-links a:hover { color: #fff; }

.footer-contact-list { list-style: none; padding: 0; margin: 0; }
.footer-contact-list li { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 14px; color: #8896A0; font-size: .875rem; }
.footer-contact-list a { color: #8896A0; text-decoration: none; transition: color .2s; }
.footer-contact-list a:hover { color: #fff; }
.fc-icon { color: var(--primary-blue); width: 18px; flex-shrink: 0; margin-top: 2px; }

.footer-email-input { background: rgba(255,255,255,.06) !important; border: 1px solid rgba(255,255,255,.1) !important; color: #fff !important; }
.footer-email-input::placeholder { color: #596572; }
.footer-email-input:focus { box-shadow: none !important; border-color: var(--primary-blue) !important; }

.footer-bottom {
    border-top: 1px solid rgba(255,255,255,.06);
    padding: 20px 0;
    color: #596572;
    font-size: .8rem;
}
.footer-bottom a { color: #596572; text-decoration: none; transition: color .2s; }
.footer-bottom a:hover { color: #fff; }
</style>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Custom JS -->
<script src="/mind/assets/js/main.js"></script>

<!-- Smooth scroll for anchor links -->
<script>
document.querySelectorAll('a[href*="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
        const url = new URL(this.href, location.href);
        if (url.pathname === location.pathname && url.hash) {
            const target = document.querySelector(url.hash);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    });
});
</script>
</body>
</html>