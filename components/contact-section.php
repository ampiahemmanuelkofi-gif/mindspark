<?php
/**
 * Full Contact Page — included by page.php when slug === 'contact'
 * Contact details and FAQs are driven from the admin (contact_settings / contact_faqs tables).
 */
global $pdo;

// ── Fetch courses for dropdown
$_contact_courses = [];
try {
    $stmt = $pdo->query("SELECT id, title FROM courses WHERE status='published' ORDER BY title ASC");
    $_contact_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $_contact_courses = []; }

// ── Fetch contact settings from DB (admin-managed)
$_cs_defaults = [
    'hero_title'   => 'Let’s Talk —<br>We’d Love to Help',
    'hero_subtitle' => 'Whether you have a question about a course, need a custom training quote, or just want to say hi — we’re here.',
    'whatsapp'     => '+971000000000',
    'email'        => 'info@mindsparkacademy.ae',
    'phone'        => '+971000000000',
    'location'     => 'Dubai, United Arab Emirates',
    'office_hours' => 'Mon–Fri, 9am–6pm GST',
];
try {
    $rows = $pdo->query("SELECT `key`,`value` FROM contact_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    $_cs = array_merge($_cs_defaults, $rows);
} catch (Exception $e) { $_cs = $_cs_defaults; }

$contact_links = [
    ['https://wa.me/' . preg_replace('/\D/','',$_cs['whatsapp']), 'fab fa-whatsapp','#22B573','WhatsApp Us',   'Instant responses & enrollment help',  $_cs['whatsapp']],
    ['mailto:'.$_cs['email'],                                      'fas fa-envelope','#0072CE','Email Us',      'We respond within 24 hours',           $_cs['email']],
    ['tel:'.preg_replace('/\s+/','',$_cs['phone']),                'fas fa-phone',   '#7C3AED','Call Now',      'Speak directly with a course advisor', $_cs['phone']],
    ['https://maps.google.com/?q='.urlencode($_cs['location']),    'fas fa-map-marker-alt','#E53935','Visit Us', $_cs['office_hours'],                  $_cs['location']],
];

// ── Fetch FAQs from DB
try {
    $faq_rows = $pdo->query("SELECT question, answer FROM contact_faqs WHERE is_active=1 ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $faqs = array_map(fn($r) => [$r['question'], $r['answer']], $faq_rows);
} catch (Exception $e) { $faqs = []; }

// Hardcoded fallback if DB has no FAQs yet
if (empty($faqs)) {
    $faqs = [
        ['How quickly will I hear back after submitting this form?', 'Our team aims to respond within 1 business hour during weekday office hours (9am–6pm GST).'],
        ['Can I book a free consultation before enrolling?', 'Absolutely! Use the form to request a free 15-minute intro call and we will schedule a time that works for you.'],
        ['Do you offer corporate or group training?', 'Yes. We offer tailored corporate packages for teams of 5 or more. Mention this in your message and our Enterprise team will reach out.'],
    ];
}
?>

<style>
.contact-hero{background:linear-gradient(135deg,#0A1628 0%,#0072CE 60%,#00BFFF 100%);padding:90px 0 60px;text-align:center;color:#fff;}
.contact-hero .eyebrow{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);border-radius:100px;padding:6px 18px;font-size:.75rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#fff;margin-bottom:20px;}
.contact-hero h1{font-size:clamp(2rem,5vw,3.2rem);font-weight:900;line-height:1.15;}
.contact-hero p{font-size:1.1rem;color:rgba(255,255,255,.75);max-width:520px;margin:16px auto 0;}

/* Main contact section */
.contact-main{padding:80px 0;background:#F7F9FC;}

.contact-link-card{display:flex;align-items:center;gap:16px;background:#fff;border:1px solid #E8EDF5;border-radius:16px;padding:20px 24px;text-decoration:none;color:inherit;transition:.25s;margin-bottom:14px;}
.contact-link-card:hover{transform:translateX(6px);box-shadow:0 8px 24px rgba(0,0,0,.08);border-color:transparent;color:inherit;}
.contact-link-icon{width:50px;height:50px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;}
.contact-link-title{font-weight:700;font-size:.95rem;color:#0A1628;margin-bottom:2px;}
.contact-link-desc{font-size:.8rem;color:#6B7280;}
.contact-link-val{font-size:.8rem;font-weight:600;margin-top:2px;}

/* Form card */
.contact-form-card{background:#fff;border-radius:24px;padding:40px 36px;box-shadow:0 4px 24px rgba(0,0,0,.07);border:1px solid #E8EDF5;}
.contact-form-card .form-control,
.contact-form-card .form-select{border:1px solid #E2E8F0;border-radius:10px;padding:12px 16px;font-size:.9rem;transition:.2s;}
.contact-form-card .form-control:focus,
.contact-form-card .form-select:focus{border-color:#0072CE;box-shadow:0 0 0 3px rgba(0,114,206,.12);}
.contact-form-card .form-label{font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#6B7280;margin-bottom:6px;}
.btn-contact-submit{background:linear-gradient(135deg,#0072CE,#005A9E);color:#fff;border:none;border-radius:12px;padding:14px 24px;font-weight:700;font-size:.95rem;width:100%;transition:.3s;}
.btn-contact-submit:hover{box-shadow:0 10px 28px rgba(0,114,206,.4);transform:translateY(-2px);color:#fff;}

/* Map placeholder */
.map-placeholder{border-radius:20px;overflow:hidden;background:linear-gradient(135deg,#0A1628,#0d2d52);min-height:220px;display:flex;align-items:center;justify-content:center;color:#fff;text-align:center;padding:40px;}

/* Contact FAQs */
.contact-faq-section{padding:70px 0;background:#fff;}

/* contact page reuse faq styles from pricing */
.cfaq-item{border:1px solid #E8EDF5;border-radius:14px;margin-bottom:10px;overflow:hidden;}
.cfaq-item:hover{border-color:#0072CE;}
.cfaq-question{padding:16px 22px;font-weight:700;font-size:.9rem;cursor:pointer;display:flex;justify-content:space-between;align-items:center;color:#0A1628;user-select:none;}
.cfaq-question .icon{transition:transform .3s;color:#0072CE;flex-shrink:0;margin-left:12px;}
.cfaq-item.open .cfaq-question .icon{transform:rotate(45deg);}
.cfaq-answer{max-height:0;overflow:hidden;transition:max-height .4s ease;}
.cfaq-answer p{padding:0 22px 18px;margin:0;color:#6B7280;font-size:.875rem;line-height:1.7;}
.cfaq-item.open .cfaq-answer{max-height:200px;}
</style>

<!-- HERO -->
<section class="contact-hero">
    <div class="container">
        <div class="eyebrow"><i class="fas fa-envelope"></i> Contact</div>
        <h1><?php echo $_cs['hero_title']; ?></h1>
        <p><?php echo htmlspecialchars($_cs['hero_subtitle']); ?></p>
    </div>
</section>

<!-- MAIN CONTACT -->
<section class="contact-main">
    <div class="container">
        <div class="row g-5">

            <!-- LEFT: Contact links + map -->
            <div class="col-lg-5">
                <h3 class="fw-bold mb-2" style="color:#0A1628;">Reach Us Directly</h3>
                <p class="text-muted small mb-4">Prefer to talk? Here are the fastest ways to get hold of us.</p>

                <?php foreach ($contact_links as [$href, $icon, $clr, $title, $desc, $val]): ?>
                <a href="<?php echo $href; ?>" class="contact-link-card" <?php echo str_starts_with($href,'http')?'target="_blank"':''; ?>>
                    <div class="contact-link-icon" style="background:<?php echo $clr; ?>18;color:<?php echo $clr; ?>">
                        <i class="<?php echo $icon; ?>"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="contact-link-title"><?php echo $title; ?></div>
                        <div class="contact-link-desc"><?php echo $desc; ?></div>
                        <div class="contact-link-val" style="color:<?php echo $clr; ?>"><?php echo $val; ?></div>
                    </div>
                    <i class="fas fa-chevron-right text-muted" style="font-size:.75rem;"></i>
                </a>
                <?php endforeach; ?>

                <div class="map-placeholder mt-4">
                    <div>
                        <i class="fas fa-map-marker-alt fa-2x mb-3" style="color:#FFD700;"></i>
                        <h5 class="fw-bold">MindSpark Academy</h5>
                        <p class="mb-0 opacity-75 small">Dubai, United Arab Emirates<br>Available 9am–6pm GST, Mon–Fri</p>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Contact form -->
            <div class="col-lg-7">
                <div class="contact-form-card">
                    <h4 class="fw-bold mb-1" style="color:#0A1628;">Send Us a Message</h4>
                    <p class="text-muted small mb-4">Fill in the form and we'll get back to you within 1 business hour.</p>

                    <?php if (!empty($_GET['sent'])): ?>
                    <div class="alert alert-success rounded-3 mb-4">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Message sent!</strong> We'll be in touch very soon.
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="/mind/enroll.php">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" placeholder="Ahmed Al-Mansouri" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" placeholder="you@example.com" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">WhatsApp Number <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" name="phone" placeholder="+971 50 000 0000" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">Interested In</label>
                                <select class="form-select" name="course">
                                    <option value="">General Inquiry</option>
                                    <?php foreach ($_contact_courses as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                                    <?php endforeach; ?>
                                    <option value="enterprise">Corporate / Group Training</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Message</label>
                                <textarea class="form-control" name="message" rows="4" placeholder="Tell us more about your goals or ask a question..."></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn-contact-submit">
                                    <i class="fas fa-paper-plane me-2"></i>Send Message
                                </button>
                                <p class="text-center text-muted small mt-3 mb-0">
                                    <i class="fas fa-shield-alt me-1 text-success"></i>Secure &amp; private. We never share your data.
                                </p>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- FAQ -->
<section class="contact-faq-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center mb-5">
                <span class="section-eyebrow">Quick Answers</span>
                <h2 class="section-title">Common Questions</h2>
            </div>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php foreach ($faqs as $ci => $faq): ?>
                <div class="cfaq-item" id="cfaq-<?php echo $ci; ?>">
                    <div class="cfaq-question" onclick="toggleCFaq(<?php echo $ci; ?>)">
                        <?php echo htmlspecialchars($faq[0]); ?>
                        <i class="fas fa-plus icon"></i>
                    </div>
                    <div class="cfaq-answer"><p><?php echo htmlspecialchars($faq[1]); ?></p></div>
                </div>
                <?php endforeach; ?>
                <p class="text-center text-muted small mt-4">
                    Didn't find your answer? Check our <a href="/mind/page.php?slug=pricing" class="text-primary fw-semibold">pricing FAQ</a> or email us directly.
                </p>
            </div>
        </div>
    </div>
</section>

<script>
function toggleCFaq(id) {
    const item = document.getElementById('cfaq-' + id);
    const isOpen = item.classList.contains('open');
    document.querySelectorAll('.cfaq-item.open').forEach(i => i.classList.remove('open'));
    if (!isOpen) item.classList.add('open');
}
</script>
