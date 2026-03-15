<?php
/**
 * Compact Pricing Cards — Homepage embed
 * Shares data logic with components/pricing-section.php (the full pricing page).
 * Called from index.php inside the existing #pricing section.
 */

$_home_plans = [];
try {
    $stmt = $pdo->query("SELECT * FROM pricing_plans ORDER BY price ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $plan) {
        $f = $pdo->prepare("SELECT feature_text FROM pricing_features WHERE plan_id = ? ORDER BY id ASC LIMIT 5");
        $f->execute([$plan['id']]);
        $plan['features_list'] = $f->fetchAll(PDO::FETCH_COLUMN);
        $_home_plans[] = $plan;
    }
} catch (Exception $e) {
    $_home_plans = [];
}

// Hardcoded fallback — mirrors the full pricing page defaults
if (empty($_home_plans)) {
    $_home_plans = [
        [
            'name'           => 'Explorer',
            'description'    => 'Perfect for curious learners just getting started.',
            'price'          => 0,
            'billing_period' => 'month',
            'is_popular'     => 0,
            'button_text'    => 'Start Free',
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
            'features_list'  => [
                'Unlimited course access',
                'Verified digital certificates',
                'Downloadable project files',
                'Priority email support',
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
            'features_list'  => [
                'Everything in Professional',
                'Up to 50 team seats',
                'Custom learning paths',
                'Dedicated account manager',
                'Branded certificates',
            ],
        ],
    ];
}

$_icons = ['fas fa-seedling', 'fas fa-rocket', 'fas fa-building'];
$_bgs   = ['#DCFCE7', '#EFF6FF', '#EDE9FE'];
$_clrs  = ['#10B981', '#0072CE', '#7C3AED'];
?>

<div class="row g-4 justify-content-center">
    <?php foreach ($_home_plans as $i => $p):
        $idx  = $i % 3;
        $pop  = !empty($p['is_popular']);
        $amt  = (float)$p['price'];
        $href = ($p['name'] === 'Enterprise') ? '/mind/page.php?slug=contact' : '/mind/register.php';
    ?>
    <div class="col-lg-4 col-md-6 d-flex">
        <div class="pricing-card-v2 <?php echo $pop ? 'popular' : ''; ?> w-100">
            <?php if ($pop): ?>
            <div class="pricing-popular-badge"><i class="fas fa-star me-1"></i>Most Popular</div>
            <?php endif; ?>

            <div class="pricing-plan-icon mb-3" style="background:<?php echo $_bgs[$idx]; ?>;color:<?php echo $_clrs[$idx]; ?>;width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;">
                <i class="<?php echo $_icons[$idx]; ?>"></i>
            </div>

            <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($p['name']); ?></h4>
            <p class="text-muted small mb-3"><?php echo htmlspecialchars($p['description']); ?></p>

            <div class="d-flex align-items-baseline gap-1 mb-4">
                <?php if ($amt > 0): ?>
                <span style="font-size:.95rem;font-weight:700;color:#6B7280;vertical-align:top;margin-top:6px;">AED</span>
                <span style="font-size:2.8rem;font-weight:900;color:#0A1628;letter-spacing:-2px;line-height:1;"><?php echo number_format($amt); ?></span>
                <span class="text-muted small">/ <?php echo htmlspecialchars($p['billing_period']); ?></span>
                <?php else: ?>
                <span style="font-size:2.2rem;font-weight:900;color:#0A1628;line-height:1;">Free</span>
                <span class="text-muted small">forever</span>
                <?php endif; ?>
            </div>

            <ul class="pricing-features mb-4">
                <?php foreach ($p['features_list'] as $feat): ?>
                <li><i class="fas fa-check text-success"></i><?php echo htmlspecialchars($feat); ?></li>
                <?php endforeach; ?>
            </ul>

            <a href="<?php echo $href; ?>"
               class="btn <?php echo $pop ? 'btn-gradient' : 'btn-outline-gradient'; ?> w-100 fw-bold py-2 mt-auto">
                <?php echo htmlspecialchars($p['button_text'] ?: 'Get Started'); ?>
                <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
