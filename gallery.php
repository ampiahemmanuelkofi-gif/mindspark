<?php
/**
 * Gallery - MindSpark Academy
 */
require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

$page_title = 'Gallery — MindSpark Events & Moments';

$query = "SELECT * FROM gallery_items WHERE is_active = 1";
$query .= " ORDER BY featured DESC, created_at DESC";

$gallery_items = $pdo->query($query)->fetchAll();
$categories    = []; // Missing 'category' column in table

include 'includes/header.php';
?>

<!-- PAGE HERO -->
<section class="page-hero-premium">
    <div class="container text-center text-white">
        <span class="badge bg-white bg-opacity-10 text-white mb-3 px-3 py-2" style="font-size:.78rem;letter-spacing:.8px;">
            <i class="fas fa-images me-2"></i>Visual Journey
        </span>
        <h1 class="fw-bold display-5 mb-3">Gallery</h1>
        <p class="text-white-50 lead mb-0" style="max-width:460px;margin:0 auto;">
            Explore our events, workshops, and memorable moments from MindSpark&rsquo;s creative community
        </p>
    </div>
</section>

<!-- FILTER BAR -->
<div class="gallery-filter-bar sticky-top" style="top:0;z-index:100;">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between py-3">
            <h6 class="fw-bold mb-0">Discover MindSpark</h6>
            <span class="text-muted small"><strong class="text-dark"><?php echo count($gallery_items); ?></strong> items in total</span>
        </div>
    </div>
</div>

<!-- GALLERY GRID -->
<section class="py-5">
    <div class="container">
        <?php if (!empty($gallery_items)): ?>
        <div class="gallery-masonry">
            <?php foreach ($gallery_items as $item): ?>
            <div class="gallery-item" onclick="openGallery(<?php echo htmlspecialchars(json_encode($item), ENT_QUOTES); ?>)">
                <div class="gallery-img-wrap">
                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>"
                         alt="<?php echo htmlspecialchars($item['title']); ?>"
                         class="gallery-img" loading="lazy">
                    <div class="gallery-overlay">
                        <i class="fas fa-expand-alt fa-lg text-white mb-2 d-block"></i>
                        <p class="gallery-overlay-title"><?php echo htmlspecialchars(substr($item['title'],0,45)); ?></p>
                        <?php if ($item['type']==='event' && $item['event_date']): ?>
                        <small class="text-white-50">
                            <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($item['event_date'])); ?>
                        </small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="gallery-item-info">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <h6 class="fw-bold mb-0 me-2 text-truncate" style="max-width:200px;"><?php echo htmlspecialchars(substr($item['title'],0,40)); ?></h6>
                        <div class="d-flex gap-1 flex-shrink-0">
                            <?php if ($item['featured']): ?><span class="badge bg-warning text-dark" style="font-size:.65rem;"><i class="fas fa-star"></i></span><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-image fa-4x text-muted mb-3 d-block opacity-25"></i>
            <h4 class="text-muted fw-bold">No gallery items found</h4>
            <p class="text-muted">Gallery items will appear here soon.</p>
            <a href="/mind/gallery.php" class="btn btn-gradient px-4">View All</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- LIGHTBOX MODAL -->
<div class="modal fade" id="galleryModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius:20px;">
            <button type="button" class="btn-close position-absolute top-0 end-0 m-3 z-3" data-bs-dismiss="modal" style="background-color:rgba(0,0,0,.5);border-radius:50%;padding:10px;opacity:1;filter:invert(1);"></button>
            <div class="row g-0">
                <div class="col-lg-8">
                    <div style="background:#111;aspect-ratio:16/10;display:flex;align-items:center;justify-content:center;overflow:hidden;">
                        <img id="modalImage" src="" alt="" style="max-width:100%;max-height:100%;object-fit:contain;">
                    </div>
                </div>
                <div class="col-lg-4 d-flex flex-column">
                    <div class="p-4 flex-grow-1 overflow-auto">
                        <h4 class="fw-bold mb-2" id="modalTitle"></h4>
                        <p class="text-muted small" id="modalDesc"></p>
                    </div>
                    <div class="p-4 border-top">
                        <a href="/mind/courses.php" class="btn btn-gradient w-100">
                            <i class="fas fa-book-open me-2"></i>Explore Our Courses
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* FILTER BAR */
.gallery-filter-bar{background:rgba(255,255,255,.95);backdrop-filter:blur(10px);border-bottom:1px solid #eee;}
.gallery-filter-btn{display:inline-flex;align-items:center;padding:7px 18px;border-radius:100px;font-size:.82rem;font-weight:600;border:1.5px solid #dde2e8;color:#555;text-decoration:none;transition:.2s;}
.gallery-filter-btn:hover,.gallery-filter-btn.active{background:linear-gradient(135deg,var(--primary-blue),var(--primary-blue-alt));border-color:transparent;color:#fff;}

/* MASONRY-LIKE GRID */
.gallery-masonry{columns:4 280px;column-gap:16px;}
@media(max-width:768px){.gallery-masonry{columns:2 160px;}}
@media(max-width:480px){.gallery-masonry{columns:1;}}

.gallery-item{break-inside:avoid;margin-bottom:16px;border-radius:14px;overflow:hidden;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.07);cursor:pointer;transition:.3s;}
.gallery-item:hover{transform:translateY(-4px);box-shadow:0 12px 32px rgba(0,0,0,.14);}

.gallery-img-wrap{position:relative;overflow:hidden;}
.gallery-img{width:100%;display:block;transition:transform .4s;}
.gallery-item:hover .gallery-img{transform:scale(1.05);}

.gallery-overlay{
    position:absolute;inset:0;
    background:linear-gradient(to top,rgba(0,0,0,.85) 0%,rgba(0,0,0,.3) 50%,transparent 100%);
    display:flex;flex-direction:column;justify-content:flex-end;
    padding:20px 16px;
    opacity:0;transition:.3s;
}
.gallery-item:hover .gallery-overlay{opacity:1;}
.gallery-overlay-title{color:#fff;font-weight:700;font-size:.85rem;margin-bottom:2px;line-height:1.3;}

.gallery-item-info{padding:12px 14px 14px;}
</style>

<script>
function openGallery(item) {
    const modal = new bootstrap.Modal(document.getElementById('galleryModal'));
    document.getElementById('modalImage').src = item.image_url;
    document.getElementById('modalTitle').textContent = item.title;
    document.getElementById('modalDesc').textContent = item.description || '';
    modal.show();
}
</script>

<?php include 'includes/footer.php'; ?>
