<?php
/**
 * Seed the legacy mind database with sample data
 * Run from: http://localhost/mind/seed-data.php
 */

require_once 'config/db.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['confirmed'])) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Seed Database</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container mt-5">
            <div class="card">
                <div class="card-header bg-warning">
                    <h4>⚠️ Database Seeder</h4>
                </div>
                <div class="card-body">
                    <p>This will add sample data to the legacy database for testing.</p>
                    <form method="GET">
                        <input type="hidden" name="confirmed" value="true">
                        <button type="submit" class="btn btn-warning">Seed Database</button>
                    </form>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

try {
    echo "<h3>Seeding database...</h3>";
    
    // Add sample course
    $stmt = $pdo->prepare("INSERT IGNORE INTO courses (title, slug, category, instructor_id, price, level, status, description, content, created_at) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([
        'Graphic Design Fundamentals',
        'graphic-design-fundamentals',
        'Design',
        1,
        29.99,
        'Beginner',
        'published',
        'Learn the basics of graphic design',
        'Complete guide to graphic design...'
    ]);
    echo "✓ Added sample course<br>";
    
    // Add sample categories
    $categories = [
        ['News', 'news'],
        ['Tutorials', 'tutorials'],
        ['Updates', 'updates'],
    ];
    foreach ($categories as $cat) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)");
        $stmt->execute($cat);
    }
    echo "✓ Added sample categories<br>";
    
    // Add hero sections
    $stmt = $pdo->prepare("INSERT IGNORE INTO hero_sections (title, subtitle, background_image, cta_text, cta_link, active)
                          VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->execute([
        'Welcome to MindSpark Academy',
        'Learn Design, AI, and Business Skills from Experts',
        '/assets/img/hero-bg.jpg',
        'Start Learning Today',
        '/courses.php'
    ]);
    echo "✓ Added hero section<br>";
    
    echo "<hr>";
    echo "<h4>✅ Database seeded successfully!</h4>";
    
} catch (Exception $e) {
    echo "<h4>❌ Error: " . htmlspecialchars($e->getMessage()) . "</h4>";
}
?>
