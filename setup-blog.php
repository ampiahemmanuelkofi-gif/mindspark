<?php
/**
 * Setup Script - Initialize Blog Posts Table
 */

require_once 'config/db.php';

try {
    // Create categories table (used by posts)
    $sql_categories = "CREATE TABLE IF NOT EXISTS categories (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(100) UNIQUE NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $pdo->exec($sql_categories);
    echo "✓ Categories table created<br>";

    // Create posts table (replaces older blog_posts)
    $sql_posts = "CREATE TABLE IF NOT EXISTS posts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) UNIQUE NOT NULL,
        content LONGTEXT NOT NULL,
        excerpt VARCHAR(500),
        featured_image TEXT,
        category_id INT,
        author_id INT,
        status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
        featured TINYINT(1) DEFAULT 0,
        views INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        published_at TIMESTAMP NULL,
        FOREIGN KEY (author_id) REFERENCES admin_users(id) ON DELETE SET NULL,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
        INDEX idx_status (status),
        INDEX idx_featured (featured),
        INDEX idx_created (created_at),
        FULLTEXT INDEX ft_search (title, content)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $pdo->exec($sql_posts);
    echo "✓ Blog posts table created<br>";

    // Create blog_comments table (references new posts table)
    $sql_comments = "CREATE TABLE IF NOT EXISTS blog_comments (
        id INT PRIMARY KEY AUTO_INCREMENT,
        post_id INT NOT NULL,
        user_id INT,
        author_name VARCHAR(255),
        author_email VARCHAR(255),
        content TEXT NOT NULL,
        status ENUM('pending', 'approved', 'spam') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
        INDEX idx_post (post_id),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $pdo->exec($sql_comments);
    echo "✓ Blog comments table created<br>";

    // Insert sample category and blog post
    $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)");
    $stmt->execute(['News', 'news']);
    $cat_id = $pdo->lastInsertId() ?: $pdo->query("SELECT id FROM categories WHERE slug='news'")->fetchColumn();

    $stmt = $pdo->prepare("INSERT IGNORE INTO posts 
        (title, slug, content, excerpt, category_id, author_id, status, featured, published_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");

    $stmt->execute([
        'Welcome to MindSpark Blog',
        'welcome-to-mindspark-blog',
        '<p>Welcome to the MindSpark Academy Blog! Here you\'ll find the latest news, updates, and insights about graphic design, AI tools, and career development.</p><p>Our expert instructors share valuable tips, industry trends, and success stories from our students. Stay tuned for weekly updates!</p>',
        'Welcome to our blog where we share news, updates, and insights about design and AI courses.',
        $cat_id,
        1,
        'published',
        1
    ]);
    echo "✓ Sample blog post added<br>";

    // check for legacy blog_posts table and migrate data
    $hasOld = $pdo->query("SHOW TABLES LIKE 'blog_posts'")->rowCount() > 0;
    if ($hasOld) {
        echo "<hr>";
        echo "<h4>⚠️ Found existing blog_posts table - migrating data...</h4>";
        $oldPosts = $pdo->query("SELECT * FROM blog_posts")->fetchAll();
        foreach ($oldPosts as $op) {
            // ensure category exists
            $catSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $op['category'] ?? '')));
            if ($catSlug) {
                $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)");
                $stmt->execute([$op['category'], $catSlug]);
                $catId = $pdo->query("SELECT id FROM categories WHERE slug = '" . addslashes($catSlug) . "'")->fetchColumn();
            } else {
                $catId = null;
            }
            // map fields
            $stmt = $pdo->prepare("INSERT IGNORE INTO posts (title, slug, content, excerpt, featured_image, category_id, author_id, status, featured, views, created_at, updated_at, published_at) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $op['title'],
                $op['slug'],
                $op['content'],
                $op['excerpt'],
                $op['featured_image'],
                $catId,
                $op['author_id'],
                $op['status'],
                $op['featured'],
                $op['views'],
                $op['created_at'],
                $op['updated_at'],
                $op['published_at']
            ]);
        }
        echo "<p>Migrated " . count($oldPosts) . " posts into new posts table.</p>";
        echo "<p>You may drop or rename the old <code>blog_posts</code> table manually.</p>";
    }

    echo "<hr>";
    echo "<h3>✓ Blog System Setup Complete!</h3>";
    echo "<p><a href='/mind/admin/index.php' class='btn btn-primary'>Go to Admin Dashboard</a></p>";

} catch (Exception $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
}
?>
