<?php
/**
 * Pricing Page Component
 * Included automatically by page.php when slug === 'pricing'
 * Fetches plans from pricing_plans / pricing_features tables (with hardcoded fallback).
 */

$pricing_plans = [];
try {
    $stmt = $pdo->query("SELECT * FROM pricing_plans ORDER BY price ASC");
    $all_plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($all_plans as $plan) {
        $f_stmt = $pdo->prepare("SELECT feature_text FROM pricing_features WHERE plan_id = ? ORDER BY id ASC");
        $f_stmt->execute([$plan['id']]);
        $plan['features_list'] = $f_stmt->fetchAll(PDO::FETCH_COLUMN);
        $pricing_plans[] = $plan;
    }
} catch (Exception $e) {
    $pricing_plans = [];
}

// Hardcoded fallback when DB has no plans
if (empty($pricing_plans)) {
    $pricing_plans = [
        [
            'name'           => 'Explorer',
            'description'    => 'Perfect for curious learners just getting started.',
            'price'          => 0,
            'billing_period' => 'month',
            'is_popular'     => 0,
            'button_text'    => 'Start Free',
            'badge_color'    => '#6B7280',
            'features_list'  => [
                'Access to 3 free courses',
                'Community forum access',
                'Course completion badges',
                'Mobile-friendly learning',
            ],
        ],
        [
            'name'           => 'Professional',
            'description'    => 'For driven creatives who want to level up fast.',
            'price'          => 299,
            'billing_period' => 'month',
            'is_popular'     => 1,
            'button_text'    => 'Get Started',
            'badge_color'    => '#0072CE',
            'features_list'  => [
                'Unlimited course access',
                'Verified digital certificates',
                'Downloadable project files',
                'Priority email support',
                'Live Q&A sessions monthly',
                '1-on-1 mentor session (1/mo)',
            ],
        ],
        [
            'name'           => 'Enterprise',
            'description'    => 'Custom training solutions for teams & organisations.',
            'price'          => 999,
            'billing_period' => 'month',
            'is_popular'     => 0,
            'button_text'    => 'Contact Sales',
            'badge_color'    => '#7C3AED',
            'features_list'  => [
                'Everything in Professional',
                'Up to 50 team seats',
                'Custom learning paths',
                'Dedicated account manager',
                'Analytics & progress reports',
                'Branded certificates',
                'API & LMS integration',
            ],
        ],
    ];
}

$faqs = [
    ['q' => 'Is there a free trial?',
     'a' => 'Yes! Our Explorer plan is completely free forever. You can access 3 full courses and our community — no credit card required.'],
    ['q' => 'Can I switch plans at any time?',
     'a' => 'Absolutely. You can upgrade or downgrade your plan at any time. Changes take effect at the start of your next billing cycle.'],
    ['q' => 'Do certificates expire?',
     'a' => 'No. Once you earn a certificate it is yours for life. Our certificates are digitally verifiable and can be shared directly to LinkedIn.'],
    ['q' => 'What payment methods do you accept?',
     'a' => 'We accept all major credit/debit cards (Visa, Mastercard, Amex), as well as Apple Pay and bank transfers for Enterprise plans.'],
    ['q' => 'Can I get a refund?',
     'a' => 'We offer a 7-day money-back guarantee on all paid plans. If you are not satisfied, contact us within 7 days for a full refund.'],
    ['q' => 'Does the Enterprise plan include onboarding?',
     'a' => 'Yes. Every Enterprise team gets a dedicated onboarding call and a customised 90-day rollout plan with your account manager.'],
];
?>

<!-- ══════════════════════════════════════════════
     PRICING HERO OVERRIDE — replaces the generic page hero
     We hook in right after the generic hero via CSS trick
     ══════════════════════════════════════════════ -->

<style>
/* Hide the generic static-page hero eyebrow text only on pricing */
body.pricing-page .page-hero-premium .badge { display: none; }

/* ── PRICING HERO ── */
.pricing-hero {
    background: linear-gradient(135deg, #0A1628 0%, #0072CE 60%, #00BFFF 100%);
    padding: 90px 0 60px;
    text-align: center;
    color: #fff;
}
.pricing-hero .eyebrow {
    display: inline-flex; align-items: center; gap: 8px;
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 100px; padding: 6px 18px;
    font-size: .75rem; font-weight: 700; letter-spacing: 1px;
    text-transform: uppercase; color: #fff; margin-bottom: 20px;
}
.pricing-hero h1 { font-size: clamp(2rem, 5vw, 3.2rem); font-weight: 900; line-height: 1.15; }
.pricing-hero p   { font-size: 1.1rem; color: rgba(255,255,255,.75); max-width: 520px; margin: 16px auto 0; }

/* ── BILLING TOGGLE ── */
.billing-toggle-wrap {
    display: inline-flex; align-items: center; gap: 14px;
    background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2);
    border-radius: 100px; padding: 8px 24px; margin-top: 32px;
    font-size: .875rem; font-weight: 600; color: rgba(255,255,255,.9);
}
.billing-toggle-wrap .form-check-input {
    width: 42px; height: 22px; cursor: pointer;
    background-color: rgba(255,255,255,.3);
    border-color: rgba(255,255,255,.4);
}
.billing-toggle-wrap .form-check-input:checked { background-color: #FFD700; border-color: #FFD700; }
.billing-save-badge {
    background: #FFD700; color: #0A1628;
    font-size: .65rem; font-weight: 800; padding: 2px 8px;
    border-radius: 100px; letter-spacing: .5px;
}

/* ── PRICING CARDS ── */
.pricing-section { padding: 70px 0 80px; background: #F7F9FC; }
.pricing-card {
    border-radius: 24px; background: #fff;
    border: 2px solid #E8EDF5;
    padding: 40px 32px;
    display: flex; flex-direction: column;
    position: relative; height: 100%;
    transition: transform .3s, box-shadow .3s;
}
.pricing-card:hover { transform: translateY(-8px); box-shadow: 0 24px 56px rgba(0,0,0,.1); }
.pricing-card.popular {
    border-color: #0072CE;
    box-shadow: 0 16px 48px rgba(0,114,206,.18);
    transform: scale(1.02);
}
.pricing-card.popular:hover { transform: scale(1.02) translateY(-8px); }
.pricing-badge-popular {
    position: absolute; top: -16px; left: 50%; transform: translateX(-50%);
    background: linear-gradient(135deg, #0072CE, #005A9E);
    color: #fff; font-size: .72rem; font-weight: 800;
    padding: 6px 22px; border-radius: 100px;
    text-transform: uppercase; letter-spacing: .8px;
    box-shadow: 0 4px 16px rgba(0,114,206,.35); white-space: nowrap;
}
.pricing-plan-icon {
    width: 52px; height: 52px; border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem; margin-bottom: 18px;
}
.pricing-price-wrap { margin-bottom: 24px; }
.pricing-price-wrap .currency { font-size: 1.1rem; font-weight: 700; color: #6B7280; vertical-align: top; margin-top: 10px; display: inline-block; }
.pricing-price-wrap .amount { font-size: 3.5rem; font-weight: 900; line-height: 1; color: #0A1628; letter-spacing: -2px; }
.pricing-price-wrap .period { font-size: .875rem; color: #9CA3AF; margin-left: 4px; }
.pricing-feature-list { list-style: none; padding: 0; margin: 0 0 32px; flex: 1; }
.pricing-feature-list li {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 10px 0; border-bottom: 1px solid #F3F4F6;
    font-size: .9rem; color: #374151; line-height: 1.4;
}
.pricing-feature-list li:last-child { border-bottom: none; }
.pricing-feature-list .check { flex-shrink: 0; width: 20px; height: 20px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .65rem; }
.pricing-feature-list .check.yes { background: #DCFCE7; color: #16A34A; }
.btn-pricing-primary {
    background: linear-gradient(135deg, #0072CE, #005A9E);
    color: #fff; border: none; border-radius: 12px;
    padding: 14px 24px; font-weight: 700; font-size: .95rem;
    transition: .3s; text-decoration: none; text-align: center;
    display: block;
}
.btn-pricing-primary:hover { box-shadow: 0 10px 28px rgba(0,114,206,.4); transform: translateY(-2px); color: #fff; }
.btn-pricing-outline {
    background: #fff; color: #0072CE;
    border: 2px solid #0072CE; border-radius: 12px;
    padding: 13px 24px; font-weight: 700; font-size: .95rem;
    transition: .3s; text-decoration: none; text-align: center;
    display: block;
}
.btn-pricing-outline:hover { background: #0072CE; color: #fff; box-shadow: 0 8px 20px rgba(0,114,206,.2); }

/* Annual discount hiding logic */
.annual-price { display: none; }
.monthly-price { display: flex; }
body.annual-billing .annual-price { display: flex; }
body.annual-billing .monthly-price { display: none; }

/* ── FAQ ── */
.faq-section { padding: 70px 0; background: #fff; }
.faq-section h2 { font-size: 2rem; font-weight: 800; }
.faq-item {
    border: 1px solid #E8EDF5; border-radius: 14px;
    margin-bottom: 12px; overflow: hidden; transition: .25s;
}
.faq-item:hover { border-color: #0072CE; }
.faq-question {
    padding: 18px 24px; font-weight: 700; font-size: .95rem;
    cursor: pointer; display: flex; justify-content: space-between; align-items: center;
    color: #0A1628; background: #fff; user-select: none;
}
.faq-question .icon { transition: transform .3s; color: #0072CE; font-size: 1rem; flex-shrink: 0; margin-left: 12px; }
.faq-item.open .faq-question .icon { transform: rotate(45deg); }
.faq-answer { max-height: 0; overflow: hidden; transition: max-height .4s ease; }
.faq-answer p { padding: 0 24px 20px; margin: 0; color: #6B7280; font-size: .9rem; line-height: 1.7; }
.faq-item.open .faq-answer { max-height: 300px; }

/* ── CTA Banner ── */
.pricing-cta {
    padding: 80px 0;
    background: linear-gradient(135deg, #0A1628, #0072CE);
    text-align: center; color: #fff;
}
.pricing-cta h2 { font-size: clamp(1.8rem, 4vw, 2.8rem); font-weight: 900; margin-bottom: 16px; }
.pricing-cta p { color: rgba(255,255,255,.75); font-size: 1.05rem; max-width: 500px; margin: 0 auto 32px; }
.btn-pricing-white {
    background: #fff; color: #0072CE; font-weight: 800;
    border-radius: 12px; padding: 15px 40px; font-size: 1rem;
    text-decoration: none; display: inline-block; transition: .3s;
    box-shadow: 0 8px 30px rgba(0,0,0,.2);
}
.btn-pricing-white:hover { transform: translateY(-3px); box-shadow: 0 14px 40px rgba(0,0,0,.3); color: #0072CE; }

/* Trust logos strip */
.trust-strip { text-align: center; padding: 40px 0; background: #F7F9FC; border-top: 1px solid #E8EDF5; }
.trust-strip p { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9CA3AF; margin-bottom: 20px; }
.trust-item { display: inline-flex; align-items: center; gap: 8px; margin: 0 18px; font-size: .85rem; font-weight: 600; color: #6B7280; }
.trust-item i { font-size: 1.1rem; }
</style>

<script>
// Add class to body for pricing-specific styles
document.body.classList.add('pricing-page');
</script>

<!-- ══════════════════════════════
     1. HERO (replaces generic one visually by being placed right after)
     ══════════════════════════════ -->
<section class="pricing-hero" id="pricing-top">
    <div class="container">
        <div class="eyebrow"><i class="fas fa-tag"></i> Pricing</div>
        <h1>Simple, Transparent<br>Plans for Everyone</h1>
        <p>Invest in your creative future. No hidden fees, no surprise charges — cancel anytime.</p>

        <!-- Billing toggle -->
        <div class="billing-toggle-wrap">
            <span>Monthly</span>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="billingToggle" onchange="toggleBilling(this)">
            </div>
            <span>Annual <span class="billing-save-badge ms-1">SAVE 20%</span></span>
        </div>
    </div>
</section>

<!-- Trust strip -->
<div class="trust-strip">
    <p>Trusted by creatives across the region</p>
    <span class="trust-item"><i class="fas fa-shield-alt text-success"></i> SSL Secured Payments</span>
    <span class="trust-item"><i class="fas fa-undo text-primary"></i> 7-Day Money Back</span>
    <span class="trust-item"><i class="fas fa-infinity text-warning"></i> Lifetime Certificate Access</span>
    <span class="trust-item"><i class="fas fa-headset text-info"></i> Priority Support</span>
</div>

<!-- ══════════════════════════════
     2. PRICING CARDS
     ══════════════════════════════ -->
<section class="pricing-section">
    <div class="container">
        <div class="row g-4 justify-content-center align-items-stretch">
            <?php foreach ($pricing_plans as $i => $plan):
                $icons   = ['fas fa-seedling', 'fas fa-rocket', 'fas fa-building'];
                $colors  = ['#10B981', '#0072CE', '#7C3AED'];
                $bgs     = ['#DCFCE7', '#EFF6FF', '#EDE9FE'];
                $idx     = $i % 3;
                $icon    = $icons[$idx];
                $clr     = $colors[$idx];
                $bg      = $bgs[$idx];
                $monthly = (float)$plan['price'];
                $annual  = round($monthly * 12 * 0.80);
                $popular = !empty($plan['is_popular']);
            ?>
            <div class="col-lg-4 col-md-6 d-flex">
                <div class="pricing-card <?php echo $popular ? 'popular' : ''; ?> w-100">
                    <?php if ($popular): ?>
                    <div class="pricing-badge-popular"><i class="fas fa-star me-1"></i>Most Popular</div>
                    <?php endif; ?>

                    <div class="pricing-plan-icon" style="background:<?php echo $bg; ?>; color:<?php echo $clr; ?>;">
                        <i class="<?php echo $icon; ?>"></i>
                    </div>

                    <h4 class="fw-bold mb-1" style="color:#0A1628;"><?php echo htmlspecialchars($plan['name']); ?></h4>
                    <?php if (!empty($plan['description'])): ?>
                    <p class="text-muted small mb-4"><?php echo htmlspecialchars($plan['description']); ?></p>
                    <?php endif; ?>

                    <!-- Monthly price -->
                    <div class="pricing-price-wrap monthly-price align-items-baseline gap-1">
                        <?php if ($monthly > 0): ?>
                            <span class="currency">AED</span>
                            <span class="amount"><?php echo number_format($monthly); ?></span>
                            <span class="period">/ mo</span>
                        <?php else: ?>
                            <span class="amount" style="font-size:2.5rem;">Free</span>
                            <span class="period">forever</span>
                        <?php endif; ?>
                    </div>

                    <!-- Annual price -->
                    <div class="pricing-price-wrap annual-price align-items-baseline gap-1">
                        <?php if ($monthly > 0): ?>
                            <span class="currency">AED</span>
                            <span class="amount"><?php echo number_format($annual); ?></span>
                            <span class="period">/ yr</span>
                        <?php else: ?>
                            <span class="amount" style="font-size:2.5rem;">Free</span>
                            <span class="period">forever</span>
                        <?php endif; ?>
                    </div>

                    <ul class="pricing-feature-list">
                        <?php foreach ($plan['features_list'] as $feat): ?>
                        <li>
                            <span class="check yes"><i class="fas fa-check"></i></span>
                            <?php echo htmlspecialchars($feat); ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php
                    $btn_text = htmlspecialchars($plan['button_text'] ?: 'Get Started');
                    $btn_href = ($plan['name'] === 'Enterprise') ? '/mind/page.php?slug=contact' : '/mind/register.php';
                    ?>
                    <a href="<?php echo $btn_href; ?>" class="<?php echo $popular ? 'btn-pricing-primary' : 'btn-pricing-outline'; ?>">
                        <?php echo $btn_text; ?> <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Footnote -->
        <p class="text-center text-muted small mt-4">
            <i class="fas fa-lock me-1"></i> All transactions are encrypted &amp; secure &nbsp;·&nbsp;
            <i class="fas fa-sync me-1"></i> Cancel anytime &nbsp;·&nbsp;
            <i class="fas fa-file-invoice me-1"></i> Invoices available for business accounts
        </p>
    </div>
</section>

<!-- ══════════════════════════════
     3. FAQ
     ══════════════════════════════ -->
<section class="faq-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Got Questions?</span>
            <h2 class="section-title">Frequently Asked Questions</h2>
            <p class="section-desc">Can't find an answer? <a href="/mind/page.php?slug=contact" class="text-primary fw-semibold">Contact our team</a></p>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php foreach ($faqs as $idx => $faq): ?>
                <div class="faq-item" id="faq-<?php echo $idx; ?>">
                    <div class="faq-question" onclick="toggleFaq(<?php echo $idx; ?>)">
                        <?php echo htmlspecialchars($faq['q']); ?>
                        <i class="fas fa-plus icon"></i>
                    </div>
                    <div class="faq-answer"><p><?php echo htmlspecialchars($faq['a']); ?></p></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════
     4. CTA BANNER
     ══════════════════════════════ -->
<section class="pricing-cta">
    <div class="container">
        <h2>Ready to transform your creative career?</h2>
        <p>Join thousands of students already learning with MindSpark Academy. Start free today — no credit card needed.</p>
        <a href="/mind/register.php" class="btn-pricing-white">
            <i class="fas fa-rocket me-2"></i>Start Learning Free
        </a>
        <div class="mt-4">
            <small style="color:rgba(255,255,255,.55);">
                Already have an account? <a href="/mind/login.php" style="color:rgba(255,255,255,.9);font-weight:600;">Sign in</a>
            </small>
        </div>
    </div>
</section>

<script>
function toggleBilling(el) {
    document.body.classList.toggle('annual-billing', el.checked);
}
function toggleFaq(id) {
    const item = document.getElementById('faq-' + id);
    const isOpen = item.classList.contains('open');
    // Close all
    document.querySelectorAll('.faq-item.open').forEach(i => i.classList.remove('open'));
    // Open clicked if it wasn't open
    if (!isOpen) item.classList.add('open');
}
</script>
