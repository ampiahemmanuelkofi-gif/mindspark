<?php
/**
 * Setup Script - Update Courses with Local Images
 * This script updates the courses table to use local image files
 */

require_once 'config/db.php';

try {
    // Update courses with local images
    $courses = [
        [
            'id' => 1,
            'image' => '/mind/assets/img/photoshop-masterclass.png',
            'title' => 'Complete Graphic Design Masterclass'
        ],
        [
            'id' => 2,
            'image' => '/mind/assets/img/canva-masterclass.png',
            'title' => 'AI Tools for Professionals'
        ],
        [
            'id' => 3,
            'image' => '/mind/assets/img/design-ai-bundle.png',
            'title' => 'Design & AI Complete Bundle'
        ],
        [
            'id' => 4,
            'image' => '/mind/assets/img/career-launch.png',
            'title' => 'Career Launch Masterclass'
        ]
    ];

    // Update each course
    $stmt = $pdo->prepare("UPDATE courses SET image_url = ? WHERE id = ?");
    $updated = 0;
    
    foreach ($courses as $course) {
        if ($stmt->execute([$course['image'], $course['id']])) {
            $updated++;
            echo "✓ Updated: {$course['title']}<br>";
        }
    }

    echo "<hr><strong>Updated {$updated} courses with local images.</strong><br><br>";

    // Also setup gallery images if they don't exist
    echo "<h3>Gallery Images Ready:</h3>";
    $galleryImages = glob('/mind/assets/img/gallery-event-*.png');
    
    if (empty($galleryImages)) {
        // Check in the actual directory
        $galleryImages = glob('c:\\xampp\\htdocs\\mind\\assets\\img\\gallery-event-*.png');
        $count = count($galleryImages);
        echo "<p>Found <strong>$count</strong> gallery event images ready to use.</p>";
    }

    echo "<hr>";
    echo "<h3>✓ Setup Complete!</h3>";
    echo "<p><a href='/mind/index.php'>Return to Homepage</a></p>";

} catch (Exception $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
}
?>
