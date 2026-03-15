<?php
/**
 * Blog Editor - MindSpark
 */
require_once '../config/db.php';
require_once '../includes/session.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$page_title = 'Blog Editor - Admin Panel';

$error = null;
$success = null;

// Ensure uploads directories exist
if (!is_dir('../uploads')) mkdir('../uploads', 0777, true);
if (!is_dir('../uploads/featured')) mkdir('../uploads/featured', 0777, true);
if (!is_dir('../uploads/blog')) mkdir('../uploads/blog', 0777, true);

// Process Form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = !empty($_POST['post_id']) ? (int)$_POST['post_id'] : null;
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $content = $_POST['content'] ?? '';
    $status = $_POST['status'] ?? 'draft';
    $categories = $_POST['categories'] ?? [];
    $tags_input = trim($_POST['tags'] ?? '');
    $existing_image = $_POST['existing_image'] ?? null;
    $old_status = '';
    
    // Auto-generate slug if empty
    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    }

    if (empty($title)) {
        $error = "Title is required.";
    } else {
        try {
            $pdo->beginTransaction();

            $featured_image = $existing_image;

            // Handle featured image upload
            if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['featured_image'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($ext, $allowed)) {
                    $filename = uniqid('feat_') . '.' . $ext;
                    $dest = '../uploads/featured/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $dest)) {
                        $featured_image = '/mind/uploads/featured/' . $filename;
                    }
                } else {
                    $error = "Invalid file type for featured image.";
                }
            }

            if (!$error) {
                if ($post_id) {
                    // Check if old status was non-published to see if we should set published_at
                    $stmt = $pdo->prepare("SELECT status FROM posts WHERE id = ?");
                    $stmt->execute([$post_id]);
                    $old_status = $stmt->fetchColumn();

                    $pub_sql = ($status === 'published' && $old_status !== 'published') ? ", published_at = CURRENT_TIMESTAMP" : "";

                    $stmt = $pdo->prepare("UPDATE posts SET title = ?, slug = ?, content = ?, status = ?, featured_image = ?, updated_at = CURRENT_TIMESTAMP $pub_sql WHERE id = ?");
                    $stmt->execute([$title, $slug, $content, $status, $featured_image, $post_id]);
                } else {
                    $pub_val = ($status === 'published') ? 'CURRENT_TIMESTAMP' : 'NULL';
                    $stmt = $pdo->prepare("INSERT INTO posts (title, slug, content, status, featured_image, author_id, published_at) VALUES (?, ?, ?, ?, ?, ?, " . ($status === 'published' ? 'CURRENT_TIMESTAMP' : 'NULL') . ")");
                    $stmt->execute([$title, $slug, $content, $status, $featured_image, $_SESSION['admin_id'] ?? 1]);
                    $post_id = $pdo->lastInsertId();
                }

                // Update Categories
                $pdo->prepare("DELETE FROM post_categories WHERE post_id = ?")->execute([$post_id]);
                if (!empty($categories)) {
                    $cat_stmt = $pdo->prepare("INSERT INTO post_categories (post_id, category_id) VALUES (?, ?)");
                    foreach ($categories as $cat_id) {
                        $cat_stmt->execute([$post_id, $cat_id]);
                    }
                }

                // Update Tags
                $pdo->prepare("DELETE FROM post_tags WHERE post_id = ?")->execute([$post_id]);
                if (!empty($tags_input)) {
                    $tags_arr = explode(',', $tags_input);
                    foreach ($tags_arr as $t) {
                        $t = trim($t);
                        if (empty($t)) continue;
                        
                        $t_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $t), '-'));
                        
                        // check if tag exists
                        $stmt = $pdo->prepare("SELECT id FROM tags WHERE slug = ?");
                        $stmt->execute([$t_slug]);
                        $tag_id = $stmt->fetchColumn();
                        
                        if (!$tag_id) {
                            $stmt = $pdo->prepare("INSERT INTO tags (name, slug) VALUES (?, ?)");
                            $stmt->execute([$t, $t_slug]);
                            $tag_id = $pdo->lastInsertId();
                        }
                        
                        try {
                            $pdo->prepare("INSERT INTO post_tags (post_id, tag_id) VALUES (?, ?)")->execute([$post_id, $tag_id]);
                        } catch (Exception $e) {
                            // ignore duplicates silently
                        }
                    }
                }

                $pdo->commit();
                
                // Redirect user back to the list
                header('Location: /mind/admin/blog.php?success=1');
                exit;
            } else {
                $pdo->rollBack();
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Error saving post: " . $e->getMessage();
            
            // Handle slug duplicate error
            if (strpos($e->getMessage(), 'Duplicate entry') !== false && strpos($e->getMessage(), 'for key \'slug\'') !== false) {
                $error = "Error: A post with this slug already exists. Please choose a different title or manually edit the slug.";
            }
        }
    }
}

// Load existing post if requested
$post = null;
$selected_categories = [];
$post_tags_str = '';

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $post = $stmt->fetch();
    
    if ($post) {
        $selected_categories = $pdo->query("SELECT category_id FROM post_categories WHERE post_id = {$post['id']}")->fetchAll(PDO::FETCH_COLUMN);
        
        $tags = $pdo->query("SELECT t.name FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = {$post['id']}")->fetchAll(PDO::FETCH_COLUMN);
        $post_tags_str = implode(', ', $tags);
    } else {
        $error = "Post not found.";
    }
}

// Get all categories for select
$all_categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data" id="postForm">
        <?php if ($post): ?>
            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($post['featured_image']); ?>">
        <?php endif; ?>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0"><?php echo $post ? 'Edit Post' : 'Add New Post'; ?></h2>
            <div>
                <a href="blog.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" name="status" value="draft" class="btn btn-secondary me-2">Save Draft</button>
                <button type="button" class="btn btn-outline-primary me-2" id="previewBtn">Preview</button>
                <button type="submit" name="status" value="<?php echo (isset($post['status']) && $post['status'] == 'scheduled') ? 'scheduled' : 'published'; ?>" class="btn btn-primary d-none" id="realPublishBtn">Publish</button>
                <button type="button" class="btn btn-primary" onclick="document.getElementById('realPublishBtn').click();">
                    Publish
                </button>
            </div>
        </div>

        <div class="row">
            <!-- Main Content Area -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body">
                        <!-- Title Field -->
                        <div class="mb-4">
                            <input type="text" name="title" id="postTitle" value="<?php echo htmlspecialchars($post['title'] ?? ''); ?>" 
                                class="form-control form-control-lg fw-bold border-0 bg-light" 
                                placeholder="Enter post title here" 
                                style="font-size: 1.5rem;" required>
                        </div>
                        
                        <!-- Slug Edit -->
                        <div class="mb-4 text-muted small d-flex align-items-center">
                            <strong>Permalink:</strong>&nbsp; /mind/blog-detail.php?slug=
                            <span id="slugDisplay" class="ms-1"><?php echo htmlspecialchars($post['slug'] ?? ''); ?></span>
                            <input type="text" name="slug" id="slugInput" value="<?php echo htmlspecialchars($post['slug'] ?? ''); ?>" class="form-control form-control-sm ms-2 d-none" style="width: auto; display: inline-block;">
                            <button type="button" class="btn btn-sm btn-link text-decoration-none ms-2 p-0" id="editSlugBtn">Edit</button>
                        </div>

                        <!-- TinyMCE Editor -->
                        <div class="mb-3">
                            <textarea name="content" id="contentEditor"><?php echo htmlspecialchars($post['content'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Sidebar -->
            <div class="col-lg-4">
                <!-- Publish Box -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="fas fa-paper-plane text-primary me-2"></i> Publish Settings
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted text-uppercase">Status</label>
                            <select name="status" class="form-select" id="postStatus">
                                <option value="draft" <?php echo ($post && $post['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                <option value="published" <?php echo ($post && $post['status'] == 'published') ? 'selected' : ''; ?>>Published</option>
                                <option value="scheduled" <?php echo ($post && $post['status'] == 'scheduled') ? 'selected' : ''; ?>>Scheduled</option>
                            </select>
                        </div>
                        
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <span class="text-muted small"><i class="fas fa-eye me-1"></i> Visibility:</span>
                            <span class="fw-bold small">Public</span>
                        </div>
                        
                        <?php if ($post && $post['created_at']): ?>
                        <div class="mb-0 d-flex justify-content-between align-items-center">
                            <span class="text-muted small"><i class="fas fa-calendar-alt me-1"></i> Created on:</span>
                            <span class="fw-bold small"><?php echo date('M d, Y', strtotime($post['created_at'])); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-light d-flex justify-content-between">
                        <?php if($post): ?>
                        <a href="#" class="text-danger small text-decoration-none" onclick="if(confirm('Are you sure you want to delete this post?')) window.location.href='blog-delete.php?id=<?php echo $post['id']; ?>';">Move to Trash</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Categories -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="fas fa-folder text-warning me-2"></i> Categories
                    </div>
                    <div class="card-body" style="max-height: 200px; overflow-y: auto;">
                        <?php if (empty($all_categories)): ?>
                            <p class="text-muted small mb-0">No categories found. <a href="category-form.php" class="text-decoration-none">Create one</a>.</p>
                        <?php else: ?>
                            <?php foreach ($all_categories as $cat): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="categories[]" value="<?php echo $cat['id']; ?>" id="cat_<?php echo $cat['id']; ?>" <?php echo in_array($cat['id'], $selected_categories) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="cat_<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tags -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="fas fa-tags text-success me-2"></i> Tags
                    </div>
                    <div class="card-body">
                        <textarea class="form-control" name="tags" rows="2" placeholder="Separate tags with commas (e.g., PHP, Web Development, Tutorial)"><?php echo htmlspecialchars($post_tags_str); ?></textarea>
                        <small class="form-text text-muted mt-2 d-block">Add descriptive keywords relevant to this post.</small>
                    </div>
                </div>

                <!-- Featured Image -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="fas fa-image text-info me-2"></i> Featured Image
                    </div>
                    <div class="card-body text-center">
                        <div id="imagePreviewContainer" class="mb-3 <?php echo ($post && $post['featured_image']) ? '' : 'd-none'; ?>">
                            <img src="<?php echo htmlspecialchars($post['featured_image'] ?? ''); ?>" id="imagePreview" class="img-fluid rounded" alt="Featured Image Preview" style="max-height: 200px; object-fit: cover; width: 100%;">
                        </div>
                        
                        <div id="uploadContainer" class="<?php echo ($post && $post['featured_image']) ? 'd-none' : ''; ?>">
                            <div class="border border-dashed rounded p-4 bg-light cursor-pointer" onclick="document.getElementById('featuredImageInput').click();">
                                <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-2"></i>
                                <p class="mb-0 text-muted small fw-bold">Click to upload image</p>
                            </div>
                        </div>
                        
                        <input type="file" name="featured_image" id="featuredImageInput" class="d-none" accept="image/jpeg, image/png, image/webp, image/gif">
                        
                        <?php if ($post && $post['featured_image']): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger mt-3" id="removeImageBtn">
                            <i class="fas fa-trash me-1"></i> Remove Image
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- TinyMCE Script -->
<script src="https://cdn.tiny.cloud/1/5vwcc3i13z4fyeo0c7q1lvujjglddnqdsoy1cq66lv6fk09r/tinymce/8/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous"></script>
<script>
    // Initialize TinyMCE
    tinymce.init({
        selector: '#contentEditor',
        height: 500,
        menubar: true,
        plugins: [
            // Core editing features
            'anchor', 'autolink', 'charmap', 'codesample', 'emoticons', 'link', 'lists', 'media', 'searchreplace', 'table', 'visualblocks', 'wordcount',
            // Premium features:
            'checklist', 'mediaembed', 'casechange', 'formatpainter', 'pageembed', 'a11ychecker', 'tinymcespellchecker', 'permanentpen', 'powerpaste', 'advtable', 'advcode', 'advtemplate', 'ai', 'uploadcare', 'mentions', 'tinycomments', 'tableofcontents', 'footnotes', 'mergetags', 'autocorrect', 'typography', 'inlinecss', 'markdown','importword', 'exportword', 'exportpdf'
        ],
        toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link media table mergetags | addcomment showcomments | spellcheckdialog a11ycheck typography uploadcare | align lineheight | checklist numlist bullist indent outdent | emoticons charmap | removeformat',
        content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; font-size: 14px; line-height: 1.6; }',
        
        tinycomments_mode: 'embedded',
        tinycomments_author: 'Author name',
        mergetags_list: [
            { value: 'First.Name', title: 'First Name' },
            { value: 'Email', title: 'Email' },
        ],
        ai_request: (request, respondWith) => respondWith.string(() => Promise.reject('See docs to implement AI Assistant')),
        uploadcare_public_key: '75555da14a761989b0ce'
    });

    // Auto-generate slug from title
    const titleInput = document.getElementById('postTitle');
    const slugDisplay = document.getElementById('slugDisplay');
    const slugInput = document.getElementById('slugInput');
    const editSlugBtn = document.getElementById('editSlugBtn');
    
    // Only auto-generate if we are creating a new post (slug is empty)
    <?php if (!$post): ?>
    titleInput.addEventListener('keyup', function() {
        if (!slugInput.classList.contains('manually-edited')) {
            const slug = this.value
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/(^-|-$)+/g, '');
            slugDisplay.textContent = slug;
            slugInput.value = slug;
        }
    });
    <?php endif; ?>

    // Edit Slug handling
    editSlugBtn.addEventListener('click', function() {
        if (slugInput.classList.contains('d-none')) {
            // Switch to edit mode
            slugDisplay.classList.add('d-none');
            slugInput.classList.remove('d-none');
            slugInput.classList.add('manually-edited');
            this.textContent = 'OK';
            slugInput.focus();
        } else {
            // Save mode
            const customSlug = slugInput.value
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/(^-|-$)+/g, '');
            
            slugInput.value = customSlug;
            slugDisplay.textContent = customSlug;
            
            slugDisplay.classList.remove('d-none');
            slugInput.classList.add('d-none');
            this.textContent = 'Edit';
        }
    });

    // Featured Image Preview
    const imageInput = document.getElementById('featuredImageInput');
    const imagePreview = document.getElementById('imagePreview');
    const previewContainer = document.getElementById('imagePreviewContainer');
    const uploadContainer = document.getElementById('uploadContainer');
    const removeBtn = document.getElementById('removeImageBtn');

    imageInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                previewContainer.classList.remove('d-none');
                uploadContainer.classList.add('d-none');
                
                // Add remove button dynamically if it doesn't exist
                if (!removeBtn) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn btn-sm btn-outline-danger mt-3';
                    btn.id = 'removeImageBtn';
                    btn.innerHTML = '<i class="fas fa-trash me-1"></i> Remove Image';
                    previewContainer.parentNode.appendChild(btn);
                    
                    btn.addEventListener('click', removeImageHandler);
                }
            }
            
            reader.readAsDataURL(this.files[0]);
        }
    });

    function removeImageHandler() {
        imageInput.value = '';
        imagePreview.src = '';
        previewContainer.classList.add('d-none');
        uploadContainer.classList.remove('d-none');
        
        let existingImgInput = document.querySelector('input[name="existing_image"]');
        if (existingImgInput) {
            existingImgInput.value = '';
        }
        
        this.remove();
    }

    if (removeBtn) {
        removeBtn.addEventListener('click', removeImageHandler);
    }

    // Preview button
    document.getElementById('previewBtn').addEventListener('click', function() {
        tinymce.triggerSave();
        const formData = new FormData(document.getElementById('postForm'));
        // In a real app we would open a popup and post data or save as draft and redirect to preview.
        // For now, let's just alert
        alert("Preview feature is simulated. Usually this opens a new tab with the unsaved content.");
    });
</script>

<?php include 'includes/footer.php'; ?>
