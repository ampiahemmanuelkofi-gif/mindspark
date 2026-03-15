<?php
require_once 'config/db.php';

function ensurePage($pdo, $slug, $title, $html) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pages WHERE slug = ?");
        $stmt->execute(array($slug));
        $exists = (int)$stmt->fetchColumn() > 0;
        if ($exists) {
            return;
        }

        $now  = date('Y-m-d H:i:s');

        // Use status='published' for the current pages schema
        $stmt = $pdo->prepare(
            "INSERT INTO pages (title, slug, content, status, created_at, updated_at)
             VALUES (?, ?, ?, 'published', ?, ?)"
        );
        $stmt->execute(array($title, $slug, $html, $now, $now));
        echo 'Created page: ' . $slug . "\n";
    } catch (Exception $e) {
        echo 'Error ensuring page ' . $slug . ': ' . $e->getMessage() . "\n";
    }
}

// Basic starter HTML; you can edit later in admin.
$pricingHtml = '<h2>Simple, Transparent Pricing</h2><p>Edit this content in the Pages section to match your current pricing section.</p>';
$contactHtml = '<h2>Contact Us</h2><p>Edit this content in the Pages section to match your current contact section (WhatsApp, email, phone, and form).</p>';
$aboutHtml   = '<h2>Why Choose MindSpark</h2><p>Edit this content in the Pages section to mirror your current about/features section.</p>';

ensurePage($pdo, 'pricing', 'Pricing', $pricingHtml);
ensurePage($pdo, 'contact', 'Contact', $contactHtml);
ensurePage($pdo, 'about', 'About Us', $aboutHtml);

echo "Done.\n";

