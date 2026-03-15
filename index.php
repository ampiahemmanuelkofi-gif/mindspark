<?php
/**
 * Homepage - MindSpark Academy
 */
require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

$page_title = 'MindSpark Academy — Spark Your Creative Career in Dubai';

$hero = $pdo->query("SELECT * FROM hero_sections WHERE active = 1 ORDER BY id DESC LIMIT 1")->fetch();
$featured_courses = $pdo->query("SELECT * FROM courses WHERE status = 'published' ORDER BY rating DESC, students_count DESC LIMIT 4")->fetchAll();
$stats = getStats();

try { 
    $upcoming_events = $pdo->query("SELECT * FROM events WHERE status = 'upcoming' AND start_time >= NOW() ORDER BY start_time ASC LIMIT 3")->fetchAll(); 
} catch(Exception $e) { $upcoming_events = []; }

try { $featured_gallery = $pdo->query("SELECT * FROM gallery_items WHERE is_active = 1 AND featured = 1 ORDER BY created_at DESC LIMIT 6")->fetchAll(); }
catch(Exception $e) { $featured_gallery = []; }

try { 
    // Fetch featured first, then fill with active if needed
    $db_testimonials = $pdo->query("SELECT * FROM testimonials WHERE is_active = 1 ORDER BY featured DESC, created_at DESC LIMIT 6")->fetchAll(); 
}
catch(Exception $e) { $db_testimonials = []; }

include 'includes/header.php';
?>

<!-- HERO -->
<section class="hero-premium">
    <div class="hero-orb hero-orb-1"></div>
    <div class="hero-orb hero-orb-2"></div>
    <div class="container" style="position:relative;z-index:2;padding-top:90px;padding-bottom:60px;">
        <div class="row align-items-center min-vh-70 g-5">
            <div class="col-lg-7">
                <span class="hero-eyebrow"><i class="fas fa-certificate me-2"></i>Trusted by 500+ students in the UAE</span>
                <h1 class="hero-title"><?php echo htmlspecialchars($hero['title'] ?? 'Spark Your Creative Career With AI & Design'); ?></h1>
                <p class="hero-subtitle"><?php echo htmlspecialchars($hero['subtitle'] ?? 'Professional graphic design, AI tools & career-readiness courses. No experience required — earn verified certificates.'); ?></p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="<?php echo htmlspecialchars($hero['cta_link'] ?? '/mind/courses.php'); ?>" class="btn-hero-primary">
                        <i class="fas fa-play me-2"></i><?php echo htmlspecialchars($hero['cta_text'] ?? 'Explore Courses'); ?>
                    </a>
                    <a href="#pricing" class="btn-hero-ghost">View Pricing</a>
                </div>
                <div class="hero-trust">
                    <div class="trust-item"><i class="fas fa-star text-warning me-1"></i>4.9 Rated</div>
                    <div class="trust-divider"></div>
                    <div class="trust-item"><i class="fas fa-users me-1"></i><?php echo number_format($stats['total_students'] ?? 500); ?>+ Students</div>
                    <div class="trust-divider"></div>
                    <div class="trust-item"><i class="fas fa-certificate me-1"></i>Verified Certificates</div>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="hc-inner">
                    <div class="hc-badge"><i class="fas fa-bolt me-1"></i>Live Enrollment Open</div>
                    <img src="/mind/assets/img/hero background image.jpeg" alt="MindSpark" class="img-fluid rounded-3 shadow-lg mb-3">
                    <div class="hc-stats">
                        <div class="hc-stat"><span class="hc-num"><?php echo $stats['total_courses'] ?? '10'; ?>+</span><span class="hc-label">Courses</span></div>
                        <div class="hc-stat"><span class="hc-num">98%</span><span class="hc-label">Success</span></div>
                        <div class="hc-stat"><span class="hc-num">AED 199</span><span class="hc-label">From</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- AI Tools Marquee -->
<?php include 'components/tool-marquee.php'; ?>


<!-- STATS STRIP -->
<div class="stats-strip">
    <div class="container">
        <div class="row g-0">
            <?php foreach ([
                [number_format($stats['total_students']??500).'+','Active Students','fa-users'],
                [($stats['total_courses']??10).'+','Expert Courses','fa-book-open'],
                [($stats['avg_rating']??'4.9').'★','Avg Rating','fa-star'],
                ['98%','Success Rate','fa-chart-line'],
            ] as $s): ?>
            <div class="col-6 col-md-3">
                <div class="stat-strip-item">
                    <i class="fas <?php echo $s[2]; ?> stat-strip-icon"></i>
                    <div><div class="stat-strip-val"><?php echo $s[0]; ?></div><div class="stat-strip-label"><?php echo $s[1]; ?></div></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- FEATURED COURSES -->
<section class="section-py" id="courses">
    <div class="container">
        <div class="section-header text-center">
            <span class="section-eyebrow">What We Offer</span>
            <h2 class="section-title">Flagship Masterclasses</h2>
            <p class="section-desc">Practical, mentor-led courses blending creativity, technology, and real-world experience.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($featured_courses as $c): ?>
            <div class="col-lg-3 col-md-6">
                <div class="course-card-v2">
                    <div class="cc-img-wrap">
                        <img src="<?php echo htmlspecialchars($c['image_url'] ?? '/mind/assets/img/hero background image.jpeg'); ?>" alt="<?php echo htmlspecialchars($c['title']); ?>" class="cc-img">
                        <span class="cc-level-badge cc-level-<?php echo strtolower(str_replace(' ','-',$c['level'])); ?>"><?php echo $c['level']; ?></span>
                    </div>
                    <div class="cc-body">
                        <div class="cc-category"><?php echo htmlspecialchars($c['category'] ?? ''); ?></div>
                        <h5 class="cc-title"><?php echo htmlspecialchars($c['title']); ?></h5>
                        <p class="cc-desc"><?php echo htmlspecialchars(substr($c['short_description'] ?? $c['description'], 0, 80)); ?>...</p>
                        <div class="cc-meta">
                            <span><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($c['duration'] ?? ($c['duration_hours'] ? $c['duration_hours'] . ' hours' : 'N/A')); ?></span>
                            <span><i class="fas fa-users me-1"></i><?php echo number_format($c['students_count'] ?? 0); ?></span>
                        </div>
                        <div class="cc-footer">
                            <div class="cc-rating"><?php echo displayStars($c['rating'] ?? 5); ?></div>
                            <span class="cc-price"><?php echo formatPrice($c['price']); ?></span>
                        </div>
                    </div>
                    <div class="cc-hover-cta">
                        <a href="/mind/course-detail.php?id=<?php echo $c['id']; ?>" class="btn btn-gradient btn-sm w-100">Enroll Now <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                    <a href="/mind/course-detail.php?id=<?php echo $c['id']; ?>" class="stretched-link"></a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="/mind/courses.php" class="btn btn-gradient btn-lg px-5">View All Courses <i class="fas fa-arrow-right ms-2"></i></a>
        </div>
    </div>
</section>

<!-- UPCOMING EVENTS PREVIEW -->
<?php if (!empty($upcoming_events)): ?>
<section class="section-py" id="events-preview" style="background-color: #fcfdfe; border-top: 1px solid #f3f5f8; border-bottom: 1px solid #f3f5f8;">
    <div class="container">
        <div class="section-header text-center">
            <span class="section-eyebrow">Join the Community</span>
            <h2 class="section-title">Upcoming Events</h2>
        </div>
        <div class="row g-4 justify-content-center">
            <?php foreach ($upcoming_events as $event): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 event-card-preview overflow-hidden bg-white">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="bg-primary bg-opacity-10 text-primary rounded-3 text-center px-3 py-2">
                                <span class="d-block fw-bold fs-5 lh-1"><?php echo date('d', strtotime($event['start_time'])); ?></span>
                                <span class="d-block small fw-bold text-uppercase mt-1"><?php echo date('M', strtotime($event['start_time'])); ?></span>
                            </div>
                            <?php if ($event['is_virtual']): ?>
                                <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-3 py-2"><i class="fas fa-wifi me-1"></i> Virtual</span>
                            <?php else: ?>
                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2"><i class="fas fa-map-marker-alt me-1"></i> In-person</span>
                            <?php endif; ?>
                        </div>
                        <h5 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($event['title']); ?></h5>
                        <p class="text-muted small mb-3 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            <?php echo htmlspecialchars($event['description']); ?>
                        </p>
                        <div class="d-flex align-items-center text-muted small fw-semibold mb-3">
                            <i class="fas fa-clock me-1 text-primary"></i> <?php echo date('H:i', strtotime($event['start_time'])); ?>
                            <?php if (!$event['is_virtual'] && !empty($event['location'])): ?>
                                <span class="mx-2 text-light">&bull;</span>
                                <i class="fas fa-map-pin me-1 text-danger"></i> <span class="text-truncate d-inline-block" style="max-width: 120px; vertical-align: bottom;"><?php echo htmlspecialchars($event['location']); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($event['external_link'])): ?>
                            <a href="<?php echo htmlspecialchars($event['external_link']); ?>" target="_blank" class="btn btn-outline-primary btn-sm w-100 fw-bold mt-auto" style="border-radius: 8px;">Register Now</a>
                        <?php else: ?>
                            <button class="btn btn-light btn-sm w-100 fw-bold mt-auto text-muted" style="border-radius: 8px;" disabled>More Info Soon</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="/mind/events.php" class="btn btn-outline-primary px-4 fw-bold" style="border-radius: 8px;">View All Events <i class="fas fa-arrow-right ms-1"></i></a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- WHY US (About preview) -->
<section class="section-py bg-light-custom" id="about">
    <div class="container">
        <div class="section-header text-center">
            <span class="section-eyebrow">Why Choose Us</span>
            <h2 class="section-title">Invest in Your Future</h2>
        </div>
        <div class="row g-4">
            <?php foreach ([
                ['fa-palette','#0072CE','Learn Creatively','Explore design, AI & branding through interactive projects using Photoshop, Canva, and ChatGPT.'],
                ['fa-tags','#22B573','Save More as You Grow','Bundle courses or follow a full MindSpark track and reduce your overall tuition cost.'],
                ['fa-clock','#FFB020','Flexible Learning','Study anytime, anywhere. Revisit sessions and balance training with your daily life.'],
                ['fa-certificate','#E53935','Verified Certificates','Receive an official MindSpark Certificate of Completion for every module you finish.'],
            ] as $f): ?>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon" style="background:<?php echo $f[1]; ?>1A;color:<?php echo $f[1]; ?>">
                        <i class="fas <?php echo $f[0]; ?>"></i>
                    </div>
                    <h5 class="feature-title"><?php echo $f[2]; ?></h5>
                    <p class="feature-desc"><?php echo $f[3]; ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="/mind/page.php?slug=about" class="btn btn-outline-gradient px-5">
                <i class="fas fa-info-circle me-2"></i>Learn More About Us
            </a>
        </div>
    </div>
</section>

<!-- PRICING -->
<section class="section-py" id="pricing">
    <div class="container">
        <div class="section-header text-center">
            <span class="section-eyebrow">Investment</span>
            <h2 class="section-title">Simple, Transparent Pricing</h2>
            <p class="section-desc">🚀 Launch offer: <strong>50% OFF</strong> for the first 100 students — Use code <strong>SPARK50</strong></p>
        </div>

        <?php include __DIR__ . '/components/pricing-cards.php'; ?>

        <div class="text-center mt-5">
            <a href="/mind/page.php?slug=pricing" class="btn btn-outline-gradient px-5">
                <i class="fas fa-tags me-2"></i>See All Plans & Details
            </a>
        </div>
    </div>
</section>

<!-- GALLERY PREVIEW -->
<?php if (!empty($featured_gallery)): ?>
<section class="section-py bg-light-custom">
    <div class="container">
        <div class="section-header text-center">
            <span class="section-eyebrow">Moments</span>
            <h2 class="section-title">Events & Gallery</h2>
        </div>
        <div class="row g-3">
            <?php foreach (array_slice($featured_gallery,0,6) as $gi): ?>
            <div class="col-lg-4 col-md-6">
                <div class="gallery-thumb" onclick="openGM(<?php echo htmlspecialchars(json_encode($gi),ENT_QUOTES); ?>)">
                    <img src="<?php echo htmlspecialchars($gi['image_url']); ?>" alt="<?php echo htmlspecialchars($gi['title']); ?>" class="gallery-thumb-img">
                    <div class="gallery-thumb-overlay"><i class="fas fa-search-plus fa-lg text-white mb-1 d-block"></i><small class="text-white fw-bold"><?php echo htmlspecialchars(substr($gi['title'],0,36)); ?></small></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="/mind/gallery.php" class="btn btn-outline-gradient px-5">View Full Gallery</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- TESTIMONIALS -->
<section class="section-py">
    <div class="container">
        <div class="section-header text-center">
            <span class="section-eyebrow">Success Stories</span>
            <h2 class="section-title">What Our Students Say</h2>
        </div>
        <div class="row g-4">
            <?php 
            $display_testimonials = (count($db_testimonials) >= 3) ? $db_testimonials : [
                ['student_name'=>'Ahmed Al-Mansouri', 'student_role'=>'Marketing Manager, Dubai', 'testimonial_text'=>'The AI Tools course completely transformed how I work. Increased productivity by 300% and landed my dream job!', 'rating'=>5],
                ['student_name'=>'Sarah Johnson', 'student_role'=>'Freelance Designer', 'testimonial_text'=>'MindSpark\'s Graphic Design course gave me the skills to start my own design agency. Best investment ever!', 'rating'=>5],
                ['student_name'=>'Michael Chen', 'student_role'=>'Software Developer', 'testimonial_text'=>'World-class instructors, always up-to-date content. I\'ve taken 3 courses and recommend MindSpark to everyone!', 'rating'=>5]
            ];
            // If we have some from DB but less than 3, we show what we have and then the samples? 
            // Better: If DB has at least 1, show DB. If 0, show samples.
            if (empty($db_testimonials)) {
                $display_testimonials = [
                    ['student_name'=>'Ahmed Al-Mansouri', 'student_role'=>'Marketing Manager, Dubai', 'testimonial_text'=>'The AI Tools course completely transformed how I work. Increased productivity by 300% and landed my dream job!', 'rating'=>5],
                    ['student_name'=>'Sarah Johnson', 'student_role'=>'Freelance Designer', 'testimonial_text'=>'MindSpark\'s Graphic Design course gave me the skills to start my own design agency. Best investment ever!', 'rating'=>5],
                    ['student_name'=>'Michael Chen', 'student_role'=>'Software Developer', 'testimonial_text'=>'World-class instructors, always up-to-date content. I\'ve taken 3 courses and recommend MindSpark to everyone!', 'rating'=>5]
                ];
            } else {
                $display_testimonials = $db_testimonials;
            }
            
            foreach ($display_testimonials as $t): ?>
            <div class="col-md-4">
                <div class="testimonial-v2">
                    <div class="mb-2"><?php for($i=0;$i<$t['rating'];$i++) echo '<i class="fas fa-star text-warning me-1"></i>'; ?></div>
                    <p class="testimonial-text">"<?php echo $t['testimonial_text']; ?>"</p>
                    <div class="d-flex align-items-center gap-3">
                        <div class="ta-avatar"><?php echo strtoupper(substr($t['student_name'],0,1)); ?></div>
                        <div><div class="fw-bold small"><?php echo $t['student_name']; ?></div><div class="text-muted small" style="font-size:.75rem"><?php echo $t['student_role']; ?></div></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CONTACT / ENROLL -->
<section class="section-py contact-section" id="contact">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <span class="section-eyebrow" style="color:rgba(255,255,255,.5)">Get in Touch</span>
                <h2 class="fw-bold display-6 text-white mb-4">Ready to Spark Your Creative Career?</h2>
                <p class="text-white-50 mb-4">Our mentors guide you every step of the way.</p>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ([
                        ['https://wa.me/971000000000','fab fa-whatsapp','green','WhatsApp','Instant responses & enrollment help'],
                        ['mailto:info@mindsparkacademy.ae','fas fa-envelope','blue','Email Us','We respond within 24 hours'],
                        ['tel:+971000000000','fas fa-phone','purple','Call Now','Personalized course guidance'],
                    ] as $cl): ?>
                    <a href="<?php echo $cl[0]; ?>" class="contact-link" <?php echo str_starts_with($cl[0],'http')?'target="_blank"':''; ?>>
                        <div class="cl-icon <?php echo $cl[2]; ?>"><i class="<?php echo $cl[1]; ?>"></i></div>
                        <div><div class="cl-title"><?php echo $cl[3]; ?></div><div class="cl-desc"><?php echo $cl[4]; ?></div></div>
                        <i class="fas fa-chevron-right cl-arrow ms-auto"></i>
                    </a>
                    <?php endforeach; ?>
                    <a href="/mind/page.php?slug=contact" class="contact-link" style="border-color:rgba(255,255,255,.2);">
                        <div class="cl-icon" style="background:rgba(255,215,0,.15);color:#FFD700;"><i class="fas fa-arrow-right"></i></div>
                        <div><div class="cl-title">Full Contact Page</div><div class="cl-desc">Message form, map & more</div></div>
                        <i class="fas fa-chevron-right cl-arrow ms-auto"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="enroll-form-card">
                    <h4 class="fw-bold mb-1">Quick Enrollment Form</h4>
                    <p class="text-muted small mb-4">Fill in your details and we'll reach out within 1 hour.</p>
                    <form method="POST" action="/mind/enroll.php">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">Full Name</label>
                                <input type="text" class="form-control" name="name" placeholder="Ahmed Al-Mansouri" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">Email</label>
                                <input type="email" class="form-control" name="email" placeholder="you@example.com" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">WhatsApp</label>
                                <input type="tel" class="form-control" name="phone" placeholder="+971 50 000 0000" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">Interested Course</label>
                                <select class="form-select" name="course" required>
                                    <option value="">Select…</option>
                                    <?php foreach ($featured_courses as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-gradient w-100 py-3 fw-bold">
                                    <i class="fas fa-rocket me-2"></i>Get Started — Enroll Now
                                </button>
                                <p class="text-center text-muted small mt-2 mb-0"><i class="fas fa-shield-alt me-1 text-success"></i>Secure &amp; private. No spam.</p>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Gallery modal -->
<div class="modal fade" id="galleryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0"><h5 class="modal-title fw-bold" id="modalTitle"></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><img id="modalImage" src="" class="img-fluid w-100 rounded-3 mb-3"><div id="modalInfo"></div></div>
        </div>
    </div>
</div>

<style>
/* HERO */
.hero-premium{min-height:92vh;background:linear-gradient(135deg,rgba(0,30,70,.9),rgba(0,70,140,.8)),url('/mind/assets/img/hero background image.jpeg') center/cover no-repeat fixed;color:#fff;position:relative;overflow:hidden;display:flex;align-items:center;}
.hero-orb{position:absolute;border-radius:50%;filter:blur(80px);pointer-events:none;}
.hero-orb-1{width:500px;height:500px;background:rgba(0,114,206,.25);top:-100px;right:-100px;}
.hero-orb-2{width:400px;height:400px;background:rgba(0,163,255,.15);bottom:-80px;left:5%;}
.min-vh-70{min-height:70vh;}
.hero-eyebrow{display:inline-flex;align-items:center;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);color:rgba(255,255,255,.85);font-size:.78rem;font-weight:600;padding:6px 16px;border-radius:100px;margin-bottom:20px;}
.hero-title{font-size:clamp(2.2rem,5vw,3.6rem);font-weight:800;line-height:1.15;letter-spacing:-1px;margin-bottom:18px;}
.hero-subtitle{font-size:1.05rem;opacity:.85;line-height:1.75;max-width:560px;margin-bottom:28px;}
.btn-hero-primary{background:linear-gradient(135deg,var(--primary-blue),var(--primary-blue-alt));color:#fff;border:none;padding:14px 30px;border-radius:10px;font-weight:700;font-size:1rem;transition:.2s;box-shadow:0 8px 24px rgba(0,114,206,.35);display:inline-block;text-decoration:none;}
.btn-hero-primary:hover{transform:translateY(-3px);box-shadow:0 12px 32px rgba(0,114,206,.45);color:#fff;}
.btn-hero-ghost{background:rgba(255,255,255,.1);border:2px solid rgba(255,255,255,.3);color:#fff;padding:14px 30px;border-radius:10px;font-weight:700;transition:.2s;display:inline-block;text-decoration:none;}
.btn-hero-ghost:hover{background:rgba(255,255,255,.2);color:#fff;}
.hero-trust{display:flex;align-items:center;gap:18px;flex-wrap:wrap;font-size:.82rem;font-weight:500;opacity:.85;}
.trust-divider{width:1px;height:16px;background:rgba(255,255,255,.3);}
.hc-inner{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-radius:20px;padding:20px;backdrop-filter:blur(10px);animation:float 4s ease-in-out infinite;}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
.hc-badge{background:rgba(255,255,255,.12);color:#fff;font-size:.72rem;font-weight:600;padding:4px 12px;border-radius:100px;display:inline-block;margin-bottom:12px;}
.hc-stats{display:flex;gap:10px;}
.hc-stat{flex:1;text-align:center;background:rgba(255,255,255,.07);border-radius:10px;padding:10px 6px;}
.hc-num{display:block;font-weight:800;font-size:.95rem;color:#fff;}
.hc-label{font-size:.65rem;color:rgba(255,255,255,.5);}
/* STATS STRIP */
.stats-strip{background:#fff;border-bottom:1px solid #eee;padding:24px 0;}
.stat-strip-item{display:flex;align-items:center;gap:12px;padding:10px 20px;}
.stat-strip-icon{font-size:1.5rem;color:var(--primary-blue);opacity:.65;}
.stat-strip-val{font-size:1.25rem;font-weight:800;color:#111;line-height:1.1;}
.stat-strip-label{font-size:.72rem;color:#888;}
/* SECTIONS */
.section-py{padding:80px 0;}
.bg-light-custom{background:#F7F9FC;}
.section-header{margin-bottom:44px;}
.section-eyebrow{display:inline-block;font-size:.72rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--primary-blue);margin-bottom:8px;}
.section-title{font-size:clamp(1.8rem,3vw,2.3rem);font-weight:800;color:#111;margin-bottom:10px;}
.section-desc{color:#666;max-width:540px;margin:0 auto;}
/* COURSE CARD V2 */
.course-card-v2{border-radius:16px;overflow:hidden;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.07);transition:.3s;position:relative;height:100%;display:flex;flex-direction:column;}
.course-card-v2:hover{transform:translateY(-6px);box-shadow:0 16px 48px rgba(0,0,0,.12);}
.cc-img-wrap{height:200px;overflow:hidden;position:relative;}
.cc-img{width:100%;height:100%;object-fit:cover;transition:.4s;}
.course-card-v2:hover .cc-img{transform:scale(1.05);}
.cc-level-badge{position:absolute;top:12px;right:12px;padding:4px 10px;border-radius:100px;font-size:.68rem;font-weight:700;color:#fff;}
.cc-level-beginner{background:#22B573;}.cc-level-intermediate{background:#FFB020;color:#333;}.cc-level-advanced{background:#E53935;}.cc-level-all-levels{background:#0072CE;}
.cc-body{padding:16px;flex:1;display:flex;flex-direction:column;}
.cc-category{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#0072CE;margin-bottom:4px;}
.cc-title{font-size:1rem;font-weight:700;color:#111;margin-bottom:6px;line-height:1.4;}
.cc-desc{font-size:.8rem;color:#666;flex:1;margin-bottom:10px;line-height:1.55;}
.cc-meta{display:flex;gap:12px;font-size:.72rem;color:#888;margin-bottom:10px;}
.cc-footer{display:flex;justify-content:space-between;align-items:center;padding-top:8px;border-top:1px solid #f0f0f0;}
.cc-rating{font-size:.78rem;color:#FFA500;}
.cc-price{font-size:1rem;font-weight:800;color:var(--primary-blue);}
.cc-hover-cta{padding:0 16px 14px;transform:translateY(10px);opacity:0;transition:.25s;position:relative;z-index:2;}
.course-card-v2:hover .cc-hover-cta{transform:translateY(0);opacity:1;}
/* FEATURES */
.feature-card{background:#fff;border-radius:16px;padding:30px 22px;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,.05);transition:.3s;height:100%;}
.feature-card:hover{transform:translateY(-4px);box-shadow:0 8px 24px rgba(0,0,0,.1);}
.feature-icon{width:58px;height:58px;border-radius:14px;display:inline-flex;align-items:center;justify-content:center;font-size:1.4rem;margin-bottom:16px;}
.feature-title{font-size:1rem;font-weight:700;margin-bottom:8px;}
.feature-desc{font-size:.84rem;color:#666;line-height:1.65;margin:0;}
/* EVENT PREVIEW CARDS */
.event-card-preview{transition:transform 0.3s ease,box-shadow 0.3s ease;border:1px solid #eef0f4;}
.event-card-preview:hover{transform:translateY(-5px);box-shadow:0 10px 30px rgba(0,0,0,0.08) !important;border-color:transparent;}
/* PRICING */
.pricing-card-v2{border-radius:20px;background:#fff;border:2px solid #E8EDF5;padding:32px 26px;position:relative;transition:.3s;height:100%;display:flex;flex-direction:column;}
.pricing-card-v2:hover{transform:translateY(-5px);box-shadow:0 16px 40px rgba(0,0,0,.09);}
.pricing-card-v2.popular{border-color:var(--primary-blue);box-shadow:0 8px 32px rgba(0,114,206,.15);}
.pricing-popular-badge{position:absolute;top:-14px;left:50%;transform:translateX(-50%);background:linear-gradient(135deg,var(--primary-blue),var(--primary-blue-alt));color:#fff;font-size:.7rem;font-weight:700;padding:4px 16px;border-radius:100px;white-space:nowrap;}
.pricing-features{list-style:none;padding:0;margin:0 0 20px;flex:1;}
.pricing-features li{display:flex;align-items:flex-start;gap:9px;font-size:.84rem;color:#444;padding:7px 0;border-bottom:1px solid #f3f3f3;}
.pricing-features li:last-child{border:none;}
.pricing-features li i{color:var(--success-green);margin-top:2px;flex-shrink:0;}
/* GALLERY THUMBS */
.gallery-thumb{position:relative;border-radius:12px;overflow:hidden;cursor:pointer;aspect-ratio:4/3;}
.gallery-thumb-img{width:100%;height:100%;object-fit:cover;transition:.4s;}
.gallery-thumb:hover .gallery-thumb-img{transform:scale(1.06);}
.gallery-thumb-overlay{position:absolute;inset:0;background:rgba(0,0,0,.55);display:flex;flex-direction:column;align-items:center;justify-content:center;opacity:0;transition:.3s;}
.gallery-thumb:hover .gallery-thumb-overlay{opacity:1;}
.gallery-thumb-type{position:absolute;top:10px;right:10px;}
/* TESTIMONIALS */
.testimonial-v2{background:#fff;border-radius:16px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.06);border:1px solid #eef0f4;transition:.3s;height:100%;}
.testimonial-v2:hover{transform:translateY(-4px);box-shadow:0 10px 30px rgba(0,0,0,.1);}
.testimonial-text{font-size:.875rem;color:#444;line-height:1.7;font-style:italic;margin-bottom:18px;}
.ta-avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--primary-blue),var(--primary-blue-alt));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0;}
/* CONTACT */
.contact-section{background:linear-gradient(135deg,#071829,#0d2d52,#0f3d6e);position:relative;overflow:hidden;}
.contact-link{display:flex;align-items:center;gap:14px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:14px;padding:14px 18px;text-decoration:none;color:inherit;transition:.2s;}
.contact-link:hover{background:rgba(255,255,255,.1);transform:translateX(4px);color:inherit;}
.cl-icon{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;}
.cl-icon.green{background:rgba(34,181,115,.15);color:#22B573;}
.cl-icon.blue{background:rgba(0,114,206,.15);color:#0072CE;}
.cl-icon.purple{background:rgba(139,92,246,.15);color:#8B5CF6;}
.cl-title{color:#fff;font-weight:600;font-size:.875rem;}
.cl-desc{color:rgba(255,255,255,.45);font-size:.75rem;}
.cl-arrow{color:rgba(255,255,255,.25);font-size:.75rem;}
.enroll-form-card{background:#fff;border-radius:20px;padding:34px 30px;box-shadow:0 20px 60px rgba(0,0,0,.2);}
.enroll-form-card .form-control,.enroll-form-card .form-select{border:1px solid #E2E8F0;border-radius:8px;padding:10px 14px;font-size:.9rem;}
.enroll-form-card .form-control:focus,.enroll-form-card .form-select:focus{border-color:var(--primary-blue);box-shadow:0 0 0 3px rgba(0,114,206,.1);}
</style>

<script>
function openGM(item) {
    const m = new bootstrap.Modal(document.getElementById('galleryModal'));
    document.getElementById('modalTitle').textContent = item.title;
    document.getElementById('modalImage').src = item.image_url;
    let info = '';
    if (item.description) info += '<p class="text-muted small">' + item.description + '</p>';
    document.getElementById('modalInfo').innerHTML = info;
    m.show();
}
</script>

<?php include 'includes/footer.php'; ?>