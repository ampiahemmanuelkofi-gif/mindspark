<?php
/**
 * Full About Us Page — included by page.php when slug === 'about'
 */
global $pdo;

// ── Fetch About Settings (Hero, Mission)
$settings = [];
try {
    $settings = $pdo->query("SELECT \`key\`,\`value\` FROM about_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) { $settings = []; }

$_hero_title     = $settings['hero_title']    ?? 'We Exist to Spark<br>Creative Careers';
$_hero_subtitle  = $settings['hero_subtitle'] ?? 'MindSpark Academy is Dubai\'s leading creative skills platform — where design, technology, and ambition collide.';
$_mission_title  = $settings['mission_title'] ?? 'Empowering the Next Generation of <span class="mission-highlight">UAE Creatives</span>';
$_mission_text   = $settings['mission_text']  ?? 'MindSpark was born from a simple belief: <strong>anyone can build a creative career</strong> — with the right tools, the right mentors, and the right community around them.';
$_mission_text_2 = $settings['mission_text_2']?? 'We deliver practical, industry-aligned courses in graphic design, AI tools, Photoshop, Canva, and career development — designed for the real Dubai job market.';
$_promise_text   = $settings['promise_text']  ?? 'Every student who joins MindSpark will leave with a verified skill, a polished portfolio piece, and the confidence to pursue their creative ambitions — or their money back.';

// ── Fetch Core Values
$values = [];
try {
    $values = $pdo->query("SELECT * FROM about_values WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $values = []; }

if (empty($values)) {
    $values = [
        ['icon'=>'fas fa-heart',      'color'=>'#E53935', 'title'=>'People First',      'description'=>'Every course is built with the learner at its centre — practical, jargon-free, and career-focused.'],
        ['icon'=>'fas fa-bolt',       'color'=>'#FFB020', 'title'=>'Action-Oriented',  'description'=>'We believe in learning by doing. Projects, not just lectures.'],
        ['icon'=>'fas fa-globe',      'color'=>'#0072CE', 'title'=>'Community-Driven', 'description'=>'A thriving network of UAE creatives who support and inspire each other.'],
        ['icon'=>'fas fa-shield-alt', 'color'=>'#10B981', 'title'=>'Quality Guaranteed','description'=>'7-day money-back guarantee and continuously updated content.'],
    ];
}

// ── Fetch team members
$team = [];
try {
    $stmt = $pdo->query("SELECT * FROM team_members WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 6");
    $team = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $team = []; }

if (empty($team)) {
    $team = [
        ['name'=>'Dr. Sara Al-Najjar',  'role'=>'Founder & Creative Director', 'bio'=>'15+ years in design education across Dubai & London. Led creative programmes at top UAE universities.', 'avatar_initial'=>'S', 'color'=>'#0072CE'],
        ['name'=>'Mohammed Al-Rashid', 'role'=>'Head of AI & Technology',      'bio'=>'Former Google engineer turned educator. Passionate about making AI tools accessible to every creative.', 'avatar_initial'=>'M', 'color'=>'#7C3AED'],
        ['name'=>'Lina Haddad',        'role'=>'Lead Design Instructor',       'bio'=>'Award-winning graphic designer with a decade of brand identity work across the MENA region.', 'avatar_initial'=>'L', 'color'=>'#10B981'],
    ];
}

$stats = [
    ['500+','Students Trained','fas fa-users','#0072CE'],
    ['10+', 'Expert Courses',  'fas fa-book-open','#10B981'],
    ['98%', 'Success Rate',    'fas fa-chart-line','#FFB020'],
    ['4.9★','Avg Rating',      'fas fa-star','#E53935'],
];
?>

<style>
/* About page styles */
.about-hero{background:linear-gradient(135deg,#0A1628 0%,#0072CE 60%,#00BFFF 100%);padding:90px 0 60px;text-align:center;color:#fff;}
.about-hero .eyebrow{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);border-radius:100px;padding:6px 18px;font-size:.75rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#fff;margin-bottom:20px;}
.about-hero h1{font-size:clamp(2rem,5vw,3.2rem);font-weight:900;line-height:1.15;}
.about-hero p{font-size:1.1rem;color:rgba(255,255,255,.75);max-width:560px;margin:16px auto 0;}

/* Stats banner */
.about-stats-strip{background:#fff;border-bottom:1px solid #E8EDF5;padding:40px 0;}
.about-stat{text-align:center;padding:0 20px;}
.about-stat .num{font-size:2.2rem;font-weight:900;line-height:1;margin-bottom:4px;}
.about-stat .label{font-size:.8rem;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:.5px;}
.about-stat .icon{font-size:1.3rem;margin-bottom:10px;}

/* Mission */
.about-mission{padding:80px 0;background:#F7F9FC;}
.about-mission-text{font-size:1.15rem;color:#374151;line-height:1.9;}
.mission-highlight{background:linear-gradient(135deg,#0072CE,#7C3AED);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;font-weight:900;}

/* Values */
.about-values{padding:80px 0;background:#fff;}
.value-card{background:#fff;border:1px solid #E8EDF5;border-radius:20px;padding:32px 24px;text-align:center;transition:.3s;height:100%;}
.value-card:hover{transform:translateY(-6px);box-shadow:0 20px 50px rgba(0,0,0,.08);border-color:transparent;}
.value-icon{width:60px;height:60px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;margin:0 auto 18px;}

/* Team */
.about-team{padding:80px 0;background:#F7F9FC;}
.team-card{background:#fff;border-radius:20px;padding:32px 24px;text-align:center;box-shadow:0 2px 12px rgba(0,0,0,.06);transition:.3s;height:100%;}
.team-card:hover{transform:translateY(-6px);box-shadow:0 20px 50px rgba(0,0,0,.1);}
.team-avatar{width:80px;height:80px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:900;color:#fff;margin:0 auto 18px;}
.team-name{font-size:1rem;font-weight:800;color:#0A1628;margin-bottom:4px;}
.team-role{font-size:.8rem;font-weight:600;color:#0072CE;margin-bottom:12px;}
.team-bio{font-size:.85rem;color:#6B7280;line-height:1.65;}

/* CTA */
.about-cta{padding:80px 0;background:linear-gradient(135deg,#0A1628,#0072CE);text-align:center;color:#fff;}
.about-cta h2{font-size:clamp(1.8rem,4vw,2.8rem);font-weight:900;margin-bottom:16px;}
.about-cta p{color:rgba(255,255,255,.75);max-width:500px;margin:0 auto 32px;}
.btn-about-white{background:#fff;color:#0072CE;font-weight:800;border-radius:12px;padding:14px 36px;font-size:1rem;text-decoration:none;display:inline-block;transition:.3s;box-shadow:0 8px 28px rgba(0,0,0,.2);}
.btn-about-white:hover{transform:translateY(-3px);box-shadow:0 14px 40px rgba(0,0,0,.3);color:#0072CE;}
</style>

<!-- HERO -->
<section class="about-hero">
    <div class="container">
        <div class="eyebrow"><i class="fas fa-info-circle"></i> About Us</div>
        <h1><?php echo $_hero_title; ?></h1>
        <p><?php echo htmlspecialchars($_hero_subtitle); ?></p>
        <div class="mt-4 d-flex gap-3 justify-content-center flex-wrap">
            <a href="/mind/courses.php" class="btn-pricing-primary" style="background:linear-gradient(135deg,#fff,#f0f0f0);color:#0072CE;border-radius:10px;padding:13px 30px;font-weight:700;text-decoration:none;">
                <i class="fas fa-book-open me-2"></i>Explore Courses
            </a>
            <a href="/mind/page.php?slug=contact" style="background:rgba(255,255,255,.12);border:2px solid rgba(255,255,255,.3);color:#fff;border-radius:10px;padding:13px 30px;font-weight:700;text-decoration:none;transition:.2s;">
                <i class="fas fa-envelope me-2"></i>Get in Touch
            </a>
        </div>
    </div>
</section>

<!-- STATS -->
<div class="about-stats-strip">
    <div class="container">
        <div class="row g-4 justify-content-center">
            <?php foreach ($stats as [$num, $label, $icon, $clr]): ?>
            <div class="col-6 col-md-3">
                <div class="about-stat">
                    <div class="icon" style="color:<?php echo $clr; ?>"><i class="<?php echo $icon; ?>"></i></div>
                    <div class="num" style="color:<?php echo $clr; ?>"><?php echo $num; ?></div>
                    <div class="label"><?php echo $label; ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- MISSION -->
<section class="about-mission">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <span class="section-eyebrow">Our Mission</span>
                <h2 class="section-title"><?php echo $_mission_title; ?></h2>
                <div class="about-mission-text mt-3">
                    <?php echo $_mission_text; ?>
                </div>
                <div class="about-mission-text mt-3">
                    <?php echo $_mission_text_2; ?>
                </div>
                <div class="d-flex gap-4 mt-4">
                    <div>
                        <div style="font-size:1.8rem;font-weight:900;color:#0072CE;">2022</div>
                        <div class="text-muted small fw-600">Founded</div>
                    </div>
                    <div style="width:1px;background:#E8EDF5;"></div>
                    <div>
                        <div style="font-size:1.8rem;font-weight:900;color:#10B981;">UAE</div>
                        <div class="text-muted small fw-600">Based in Dubai</div>
                    </div>
                    <div style="width:1px;background:#E8EDF5;"></div>
                    <div>
                        <div style="font-size:1.8rem;font-weight:900;color:#FFB020;">100%</div>
                        <div class="text-muted small fw-600">Online & Flexible</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div style="background:linear-gradient(135deg,#0072CE,#7C3AED);border-radius:24px;padding:40px;color:#fff;">
                    <h4 class="fw-bold mb-3"><i class="fas fa-quote-left me-2 opacity-50"></i>Our Promise</h4>
                    <p style="font-size:1.1rem;line-height:1.8;opacity:.9;">
                        <?php echo htmlspecialchars($_promise_text); ?>
                    </p>
                    <div class="mt-4 d-flex align-items-center gap-3">
                        <div style="width:48px;height:48px;background:rgba(255,255,255,.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.2rem;">S</div>
                        <div>
                            <div style="font-weight:700;">Dr. Sara Al-Najjar</div>
                            <div style="opacity:.7;font-size:.85rem;">Founder, MindSpark Academy</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- VALUES -->
<section class="about-values">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-eyebrow">What We Stand For</span>
            <h2 class="section-title">Our Core Values</h2>
        </div>
        <div class="row g-4">
            <?php foreach ($values as $v): ?>
            <div class="col-md-6 col-lg-3">
                <div class="value-card">
                    <div class="value-icon" style="background:<?php echo $v['color']; ?>18;color:<?php echo $v['color']; ?>">
                        <i class="<?php echo $v['icon']; ?>"></i>
                    </div>
                    <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($v['title']); ?></h5>
                    <p class="text-muted small mb-0" style="line-height:1.7;"><?php echo htmlspecialchars($v['description']); ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- TEAM -->
<section class="about-team">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-eyebrow">Meet the Team</span>
            <h2 class="section-title">The Minds Behind MindSpark</h2>
            <p class="section-desc">Industry veterans who have worked at Google, top UAE agencies, and leading universities.</p>
        </div>
        <div class="row g-4 justify-content-center">
            <?php foreach ($team as $m): ?>
            <div class="col-md-4">
                <div class="team-card">
                    <div class="team-avatar" style="background:<?php echo $m['color'] ?? '#0072CE'; ?>">
                        <?php echo htmlspecialchars($m['avatar_initial'] ?? strtoupper(substr($m['name'],0,1))); ?>
                    </div>
                    <div class="team-name"><?php echo htmlspecialchars($m['name']); ?></div>
                    <div class="team-role"><?php echo htmlspecialchars($m['role']); ?></div>
                    <p class="team-bio"><?php echo htmlspecialchars($m['bio']); ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="about-cta">
    <div class="container">
        <h2>Ready to Start Your Journey?</h2>
        <p>Join hundreds of UAE creatives already learning with us. No experience needed — just curiosity and ambition.</p>
        <a href="/mind/register.php" class="btn-about-white">
            <i class="fas fa-rocket me-2"></i>Get Started Free
        </a>
        <div class="mt-4">
            <small style="color:rgba(255,255,255,.55);">
                Have a question? <a href="/mind/page.php?slug=contact" style="color:rgba(255,255,255,.9);font-weight:600;">Contact us</a>
            </small>
        </div>
    </div>
</section>
