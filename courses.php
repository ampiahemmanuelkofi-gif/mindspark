<?php
/**
 * All Courses - MindSpark Academy
 */
require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

$page_title = 'All Courses — MindSpark Academy';

$filters = [
    'search'     => $_GET['search'] ?? '',
    'category'   => $_GET['category'] ?? '',
    'level'      => $_GET['level'] ?? '',
    'min_rating' => $_GET['min_rating'] ?? '',
    'sort'       => $_GET['sort'] ?? 'popular',
];

$courses    = getAllCourses($filters);
$categories = getCategories();
$per_page   = 12;
$total      = count($courses);
$total_pages = ceil($total / $per_page);
$page_num   = max(1, (int)($_GET['page'] ?? 1));
$courses_page = array_slice($courses, ($page_num-1)*$per_page, $per_page);

include 'includes/header.php';
?>

<!-- PAGE HERO -->
<section class="page-hero-premium">
    <div class="container text-center text-white">
        <span class="badge bg-white bg-opacity-10 text-white mb-3 px-3 py-2" style="font-size:.78rem;letter-spacing:.8px;">
            <i class="fas fa-book-open me-2"></i>Our Curriculum
        </span>
        <h1 class="fw-bold display-5 mb-3">All Courses</h1>
        <p class="text-white-50 mb-0 lead" style="max-width:480px;margin:0 auto;">
            Explore our complete collection of expert-led creative courses
        </p>
        <div class="mt-4">
            <span class="badge bg-white bg-opacity-15 text-white me-2 px-3 py-2"><?php echo $total; ?> courses available</span>
            <?php if ($filters['search'] || $filters['category'] || $filters['level']): ?>
            <a href="/mind/courses.php" class="badge bg-danger text-white px-3 py-2 text-decoration-none">
                <i class="fas fa-times me-1"></i>Clear filters
            </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="container py-5">
    <div class="row g-5">

        <!-- SIDEBAR FILTERS -->
        <div class="col-lg-3">
            <div class="filter-panel sticky-top" style="top:90px;">
                <div class="filter-panel-header">
                    <h6 class="fw-bold mb-0"><i class="fas fa-sliders-h me-2"></i>Filters</h6>
                    <?php if ($filters['search'] || $filters['category'] || $filters['level'] || $filters['min_rating']): ?>
                    <a href="/mind/courses.php" class="small text-danger text-decoration-none">Clear all</a>
                    <?php endif; ?>
                </div>

                <form method="GET" id="filterForm" class="filter-panel-body">
                    <!-- Search -->
                    <div class="filter-group">
                        <label class="filter-label">Search</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" class="form-control border-start-0 ps-0" name="search"
                                placeholder="Find a course…" value="<?php echo htmlspecialchars($filters['search']); ?>">
                        </div>
                    </div>

                    <!-- Category -->
                    <div class="filter-group">
                        <label class="filter-label">Category</label>
                        <select class="form-select form-select-sm" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $filters['category']===$cat?'selected':''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Level -->
                    <div class="filter-group">
                        <label class="filter-label">Level</label>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ([''=>'All Levels','Beginner'=>'Beginner','Intermediate'=>'Intermediate','Advanced'=>'Advanced'] as $val=>$lbl): ?>
                            <label class="filter-radio-label">
                                <input type="radio" name="level" value="<?php echo $val; ?>" class="me-2"
                                    <?php echo $filters['level']===$val?'checked':''; ?>>
                                <?php echo $lbl; ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Rating -->
                    <div class="filter-group">
                        <label class="filter-label">Minimum Rating</label>
                        <select class="form-select form-select-sm" name="min_rating">
                            <option value="">Any Rating</option>
                            <option value="4.5" <?php echo $filters['min_rating']==='4.5'?'selected':''; ?>>4.5+ Stars</option>
                            <option value="4.0" <?php echo $filters['min_rating']==='4.0'?'selected':''; ?>>4.0+ Stars</option>
                            <option value="3.5" <?php echo $filters['min_rating']==='3.5'?'selected':''; ?>>3.5+ Stars</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-gradient w-100 mb-2">Apply Filters</button>
                    <a href="/mind/courses.php" class="btn btn-light w-100 btn-sm">Reset</a>
                </form>
            </div>
        </div>

        <!-- COURSES GRID -->
        <div class="col-lg-9">
            <!-- Toolbar -->
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <p class="mb-0 text-muted small">
                    Showing <strong class="text-dark"><?php echo count($courses_page); ?></strong> of
                    <strong class="text-dark"><?php echo $total; ?></strong> courses
                </p>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small">Sort:</span>
                    <select class="form-select form-select-sm" style="width:auto;" onchange="submitSortFilter(this.value)">
                        <?php foreach ([
                            'popular'=>'Most Popular','newest'=>'Newest First',
                            'price_low'=>'Price ↑','price_high'=>'Price ↓',
                            'rating'=>'Highest Rated'
                        ] as $val=>$lbl): ?>
                        <option value="<?php echo $val; ?>" <?php echo $filters['sort']===$val?'selected':''; ?>><?php echo $lbl; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if (empty($courses_page)): ?>
            <div class="empty-state">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h4>No courses found</h4>
                <p class="text-muted">Try adjusting your filters or search terms</p>
                <a href="/mind/courses.php" class="btn btn-gradient px-4">View All Courses</a>
            </div>
            <?php else: ?>
            <div class="row g-4">
                <?php foreach ($courses_page as $c): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="course-card-v2">
                        <div class="cc-img-wrap">
                            <img src="<?php echo htmlspecialchars($c['image_url'] ?? '/mind/assets/img/hero background image.jpeg'); ?>"
                                 alt="<?php echo htmlspecialchars($c['title']); ?>" class="cc-img">
                            <span class="cc-level-badge cc-level-<?php echo strtolower(str_replace(' ','-',$c['level'])); ?>">
                                <?php echo $c['level']; ?>
                            </span>
                            <span class="cc-cert-badge"><i class="fas fa-certificate me-1"></i>Certificate</span>
                        </div>
                        <div class="cc-body">
                            <div class="cc-category"><?php echo htmlspecialchars($c['category'] ?? ''); ?></div>
                            <h5 class="cc-title"><?php echo htmlspecialchars($c['title']); ?></h5>
                            <p class="cc-desc"><?php echo htmlspecialchars(substr($c['short_description'] ?? $c['description'], 0, 90)); ?>…</p>
                            <div class="cc-instructor small text-muted mb-2">
                                <i class="fas fa-chalkboard-teacher me-1"></i><?php echo htmlspecialchars($c['instructor_name'] ?? 'MindSpark Instructor'); ?>
                            </div>
                            <div class="cc-meta">
                                <span><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($c['duration'] ?? ($c['duration_hours'] ? $c['duration_hours'] . ' hours' : 'N/A')); ?></span>
                                <span><i class="fas fa-users me-1"></i><?php echo number_format($c['students_count'] ?? 0); ?></span>
                            </div>
                            <div class="cc-footer">
                                <div class="cc-rating">
                                    <?php echo displayStars($c['rating'] ?? 5); ?>
                                    <small class="ms-1 text-muted">(<?php echo $c['rating'] ?? '5.0'; ?>)</small>
                                </div>
                                <span class="cc-price"><?php echo formatPrice($c['price']); ?></span>
                            </div>
                        </div>
                        <div class="cc-hover-cta">
                            <a href="/mind/course-detail.php?id=<?php echo $c['id']; ?>" class="btn btn-gradient btn-sm w-100">
                                View & Enroll <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        <a href="/mind/course-detail.php?id=<?php echo $c['id']; ?>" class="stretched-link"></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav class="mt-5 d-flex justify-content-center" aria-label="Course pages">
                <ul class="pagination pagination-modern">
                    <?php if ($page_num > 1): ?>
                    <li class="page-item"><a class="page-link" href="?page=<?php echo $page_num-1; ?>&<?php echo http_build_query($filters); ?>"><i class="fas fa-chevron-left"></i></a></li>
                    <?php endif; ?>
                    <?php for ($i=1;$i<=$total_pages;$i++): ?>
                    <li class="page-item <?php echo $i===$page_num?'active':''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query($filters); ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    <?php if ($page_num < $total_pages): ?>
                    <li class="page-item"><a class="page-link" href="?page=<?php echo $page_num+1; ?>&<?php echo http_build_query($filters); ?>"><i class="fas fa-chevron-right"></i></a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
/* Filter Panel */
.filter-panel{background:#fff;border-radius:16px;border:1px solid #e8edf5;overflow:hidden;}
.filter-panel-header{display:flex;justify-content:space-between;align-items:center;padding:18px 20px;border-bottom:1px solid #f0f0f0;background:#f9fafb;}
.filter-panel-body{padding:20px;}
.filter-group{margin-bottom:22px;}
.filter-label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#888;margin-bottom:8px;}
.filter-radio-label{display:flex;align-items:center;font-size:.875rem;color:#444;cursor:pointer;padding:4px 0;}
.filter-radio-label:hover{color:#0072CE;}
/* Courses page course card styles reuse index.php styles */
.course-card-v2{border-radius:16px;overflow:hidden;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.07);transition:.3s;position:relative;height:100%;display:flex;flex-direction:column;}
.course-card-v2:hover{transform:translateY(-6px);box-shadow:0 16px 48px rgba(0,0,0,.12);}
.cc-img-wrap{height:190px;overflow:hidden;position:relative;}
.cc-img{width:100%;height:100%;object-fit:cover;transition:.4s;}
.course-card-v2:hover .cc-img{transform:scale(1.05);}
.cc-level-badge{position:absolute;top:10px;right:10px;padding:4px 10px;border-radius:100px;font-size:.68rem;font-weight:700;color:#fff;}
.cc-level-beginner{background:#22B573;}.cc-level-intermediate{background:#FFB020;color:#333;}.cc-level-advanced{background:#E53935;}.cc-level-all-levels{background:#0072CE;}
.cc-cert-badge{position:absolute;bottom:8px;left:8px;background:rgba(0,0,0,.6);color:#fff;font-size:.65rem;font-weight:600;padding:3px 8px;border-radius:6px;backdrop-filter:blur(4px);}
.cc-body{padding:16px;flex:1;display:flex;flex-direction:column;}
.cc-category{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#0072CE;margin-bottom:4px;}
.cc-title{font-size:.95rem;font-weight:700;color:#111;margin-bottom:6px;line-height:1.4;}
.cc-desc{font-size:.78rem;color:#666;flex:1;margin-bottom:8px;line-height:1.55;}
.cc-meta{display:flex;gap:12px;font-size:.7rem;color:#888;margin-bottom:8px;}
.cc-footer{display:flex;justify-content:space-between;align-items:center;padding-top:8px;border-top:1px solid #f0f0f0;}
.cc-rating{font-size:.75rem;color:#FFA500;}
.cc-price{font-size:.95rem;font-weight:800;color:var(--primary-blue);}
.cc-hover-cta{padding:0 16px 14px;transform:translateY(10px);opacity:0;transition:.25s;position:relative;z-index:2;}
.course-card-v2:hover .cc-hover-cta{transform:translateY(0);opacity:1;}
/* Empty state */
.empty-state{text-align:center;padding:80px 20px;}
/* Pagination */
.pagination-modern .page-link{border:1px solid #e8edf5;color:#333;border-radius:8px!important;margin:0 3px;padding:8px 14px;font-size:.875rem;transition:.2s;}
.pagination-modern .page-link:hover{background:var(--primary-blue);color:#fff;border-color:var(--primary-blue);}
.pagination-modern .page-item.active .page-link{background:var(--primary-blue);border-color:var(--primary-blue);color:#fff;}
</style>

<script>
function submitSortFilter(val) {
    const form = document.getElementById('filterForm');
    let input = form.querySelector('input[name="sort"]');
    if (!input) { input = document.createElement('input'); input.type='hidden'; input.name='sort'; form.appendChild(input); }
    input.value = val;
    form.submit();
}
</script>

<?php include 'includes/footer.php'; ?>
