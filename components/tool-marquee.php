<?php
/**
 * Infinite Tool Marquee Component
 * Fetches tool logos from DB and displays them in a seamless scrolling slider.
 */
global $pdo;

try {
    $stmt = $pdo->query("SELECT * FROM tool_logos WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
    $tool_logos = $stmt->fetchAll();
} catch (Exception $e) {
    $tool_logos = [];
}

// Fallback if no logos in DB
if (empty($tool_logos)) {
    // Provide some default placeholder-like logos or just return
    // return; 
}
?>

<style>
/* ── TOOL MARQUEE STYLES ── */
.marquee-container {
    background: #fdfdfd;
    border-top: 1px solid rgba(0,0,0,.04);
    border-bottom: 1px solid rgba(0,0,0,.04);
    padding: 30px 0;
    overflow: hidden;
    position: relative;
}

.marquee-container::before,
.marquee-container::after {
    content: "";
    position: absolute;
    top: 0;
    width: 150px;
    height: 100%;
    z-index: 2;
    pointer-events: none;
}

.marquee-container::before {
    left: 0;
    background: linear-gradient(to right, #fdfdfd, transparent);
}

.marquee-container::after {
    right: 0;
    background: linear-gradient(to left, #fdfdfd, transparent);
}

.marquee-content {
    display: flex;
    width: max-content;
    animation: marquee-scroll 40s linear infinite;
}

.marquee-item {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 40px;
}

.marquee-item img {
    height: 32px;
    max-width: 140px;
    object-fit: contain;
    filter: grayscale(1) opacity(0.5);
    transition: filter 0.3s ease, opacity 0.3s ease;
}

.marquee-item:hover img {
    filter: grayscale(0) opacity(1);
}

@keyframes marquee-scroll {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); } /* Scroll half the total width */
}

/* Label for the marquee */
.marquee-label {
    text-align: center;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: #a0aec0;
    margin-bottom: 20px;
}
</style>

<div class="marquee-container">
    <div class="container">
        <div class="marquee-label">Learn with industry-leading AI tools</div>
    </div>
    
    <div class="marquee-content">
        <?php 
        // We output the list twice for a seamless infinite loop
        for ($i = 0; $i < 2; $i++): 
            foreach ($tool_logos as $tool): 
        ?>
            <div class="marquee-item" title="<?php echo htmlspecialchars($tool['name']); ?>">
                <img src="<?php echo htmlspecialchars($tool['logo_url']); ?>" alt="<?php echo htmlspecialchars($tool['name']); ?>">
            </div>
        <?php 
            endforeach; 
        endfor; 
        ?>
        
        <?php if (empty($tool_logos)): ?>
            <!-- Default placeholders if empty -->
            <?php 
            $defaults = [
                ['ChatGPT', 'https://upload.wikimedia.org/wikipedia/commons/0/04/ChatGPT_logo.svg'],
                ['Midjourney', 'https://upload.wikimedia.org/wikipedia/commons/e/e6/Midjourney_Emblem.svg'],
                ['Canva', 'https://upload.wikimedia.org/wikipedia/commons/0/0e/Canva_logo.svg'],
                ['Adobe', 'https://upload.wikimedia.org/wikipedia/commons/8/8d/Adobe_Corporate_Logo.svg'],
                ['Figma', 'https://upload.wikimedia.org/wikipedia/commons/3/33/Figma-logo.svg'],
                ['Claude', 'https://upload.wikimedia.org/wikipedia/commons/e/ed/Claude_AI_logo.svg']
            ];
            for ($i = 0; $i < 4; $i++): 
                foreach ($defaults as $d):
            ?>
                <div class="marquee-item" title="<?php echo $d[0]; ?>">
                    <img src="<?php echo $d[1]; ?>" alt="<?php echo $d[0]; ?>">
                </div>
            <?php 
                endforeach;
            endfor; 
            ?>
        <?php endif; ?>
    </div>
</div>
