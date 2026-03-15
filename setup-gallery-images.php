<?php
/**
 * Setup Script - Populate Gallery with Images
 */

require_once 'config/db.php';

try {
    // Gallery items to add
    $gallery_items = [
        [
            'title' => 'Design Workshop - Photoshop Basics',
            'description' => 'students learning photoshop fundamentals in our live workshop',
            'image' => '/mind/assets/img/gallery-event-01.png',
            'type' => 'event',
            'category' => 'Workshop'
        ],
        [
            'title' => 'AI Tools Training Session',
            'description' => 'Advanced AI tools training for creative professionals',
            'image' => '/mind/assets/img/gallery-event-02.png',
            'type' => 'event',
            'category' => 'Training'
        ],
        [
            'title' => 'Student Portfolio Showcase',
            'description' => 'Graduation showcase featuring student design projects',
            'image' => '/mind/assets/img/gallery-event-03.png',
            'type' => 'event',
            'category' => 'Showcase'
        ],
        [
            'title' => 'Canva Masterclass Live',
            'description' => 'Live canva training with industry experts',
            'image' => '/mind/assets/img/gallery-event-04.png',
            'type' => 'event',
            'category' => 'Training'
        ],
        [
            'title' => 'Career Day Workshop',
            'description' => 'Mock interview and career guidance session',
            'image' => '/mind/assets/img/gallery-event-05.png',
            'type' => 'event',
            'category' => 'Career'
        ],
        [
            'title' => 'Design Challenge Winners',
            'description' => 'Monthly design competition award ceremony',
            'image' => '/mind/assets/img/gallery-event-06.png',
            'type' => 'event',
            'category' => 'Contest'
        ],
        [
            'title' => 'Student Workspace Tour',
            'description' => 'Behind the scenes at MindSpark Academy',
            'image' => '/mind/assets/img/gallery-event-07.png',
            'type' => 'event',
            'category' => 'Tour'
        ],
        [
            'title' => 'Networking Event',
            'description' => 'Industry professionals meet with alumni',
            'image' => '/mind/assets/img/gallery-event-08.png',
            'type' => 'event',
            'category' => 'Networking'
        ],
        [
            'title' => 'Brand Design Workshop',
            'description' => 'Comprehensive branding and identity design training',
            'image' => '/mind/assets/img/gallery-event-09.png',
            'type' => 'event',
            'category' => 'Workshop'
        ],
        [
            'title' => 'Certificate Ceremony',
            'description' => 'Graduation and certificate distribution event',
            'image' => '/mind/assets/img/gallery-event-10.png',
            'type' => 'event',
            'category' => 'Graduation'
        ],
        [
            'title' => 'Creative Project Kickoff',
            'description' => 'Group project briefing for student teams',
            'image' => '/mind/assets/img/gallery-event-11.png',
            'type' => 'event',
            'category' => 'Project'
        ],
        [
            'title' => 'Alumni Success Stories',
            'description' => 'Meet graduates working at top creative agencies',
            'image' => '/mind/assets/img/gallery-event-12.png',
            'type' => 'event',
            'category' => 'Success'
        ]
    ];

    // Insert gallery items
    $stmt = $pdo->prepare("INSERT INTO gallery_items (title, description, image_url, type, category, is_active, featured) 
                          VALUES (?, ?, ?, ?, ?, 1, ?)");
    
    $inserted = 0;
    $featured = true;
    
    foreach ($gallery_items as $item) {
        // Check if already exists
        $check = $pdo->prepare("SELECT id FROM gallery_items WHERE title = ? LIMIT 1");
        $check->execute([$item['title']]);
        
        if ($check->rowCount() == 0) {
            // Feature first 6 items
            $is_featured = ($inserted < 6) ? 1 : 0;
            
            if ($stmt->execute([
                $item['title'],
                $item['description'],
                $item['image'],
                $item['type'],
                $item['category'],
                $is_featured
            ])) {
                $inserted++;
            }
        }
    }

    echo "<h2>Gallery Setup Complete!</h2>";
    echo "<p>✓ Added <strong>$inserted</strong> new gallery items</p>";
    echo "<p>✓ First 6 items marked as featured</p>";
    echo "<hr>";
    echo "<a href='/mind/gallery.php' class='btn btn-primary'>View Gallery</a>";
    echo " | ";
    echo "<a href='/mind/index.php' class='btn btn-secondary'>Back to Home</a>";

} catch (Exception $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
}
?>
