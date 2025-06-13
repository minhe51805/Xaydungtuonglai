<?php
require_once 'includes/config.php';

// Pagination settings
$posts_per_page = 6;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $posts_per_page;

// Get category filter
$category = isset($_GET['category']) ? $_GET['category'] : '';

try {
    // Build query with category filter
    $where_clause = "WHERE status = 'published'";
    $params = [];
    
    if (!empty($category)) {
        $where_clause .= " AND category = ?";
        $params[] = $category;
    }
    
    // Get total posts count
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM blog_posts $where_clause");
    $count_stmt->execute($params);
    $total_posts = $count_stmt->fetchColumn();
    $total_pages = ceil($total_posts / $posts_per_page);
    
    // Get blog posts
    $stmt = $pdo->prepare("
        SELECT id, title, subtitle, slug, excerpt, featured_image, category, author, 
               published_at, beneficiaries, locations, budget, donors, view_count
        FROM blog_posts 
        $where_clause
        ORDER BY published_at DESC 
        LIMIT ? OFFSET ?
    ");
    $params[] = $posts_per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $blog_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all categories for filter
    $cat_stmt = $pdo->query("
        SELECT DISTINCT category 
        FROM blog_posts 
        WHERE status = 'published' AND category IS NOT NULL
        ORDER BY category
    ");
    $categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    $blog_posts = [];
    $categories = [];
    $total_pages = 0;
}

$page_title = "Blog - Hoạt động thiện nguyện - CONVOI VinTech";
include 'includes/header.php';
?>

<style>
:root {
    --blog-primary: #2d5a27;
    --blog-secondary: #5a9a52;
    --blog-accent: #6fbb6b;
    --blog-text: #333;
    --blog-text-light: #666;
    --blog-bg: #f8f9fa;
    --blog-white: #ffffff;
    --blog-shadow: 0 10px 30px rgba(0,0,0,0.1);
    --blog-shadow-hover: 0 20px 40px rgba(0,0,0,0.15);
}

.blog-list-hero {
    background: linear-gradient(135deg, var(--blog-primary) 0%, var(--blog-secondary) 50%, var(--blog-accent) 100%);
    padding: 120px 0 80px;
    color: white;
    position: relative;
    overflow: hidden;
}

.blog-list-hero::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 50%, rgba(255,255,255,0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255,255,255,0.05) 0%, transparent 50%),
        linear-gradient(135deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.3) 100%);
    z-index: 1;
}

.blog-list-hero-content {
    position: relative;
    z-index: 2;
    text-align: center;
}

.blog-list-title {
    font-size: 3.5rem;
    font-weight: 900;
    margin-bottom: 20px;
    background: linear-gradient(135deg, #ffffff 0%, #f0f8f0 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.blog-list-subtitle {
    font-size: 1.3rem;
    opacity: 0.9;
    margin-bottom: 40px;
}

.blog-filters {
    background: white;
    margin-top: -40px;
    position: relative;
    z-index: 3;
    border-radius: 25px 25px 0 0;
    padding: 40px 0 20px;
    box-shadow: var(--blog-shadow);
}

.filter-buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.filter-btn {
    padding: 12px 24px;
    border: 2px solid var(--blog-accent);
    background: transparent;
    color: var(--blog-primary);
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    font-size: 0.95rem;
}

.filter-btn:hover,
.filter-btn.active {
    background: var(--blog-accent);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(111, 187, 107, 0.3);
}

.blog-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 30px;
    padding: 60px 0;
}

.blog-card {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--blog-shadow);
    transition: all 0.4s ease;
    text-decoration: none;
    color: inherit;
}

.blog-card:hover {
    transform: translateY(-10px);
    box-shadow: var(--blog-shadow-hover);
    text-decoration: none;
    color: inherit;
}

.blog-card-image {
    position: relative;
    height: 250px;
    overflow: hidden;
}

.blog-card-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.blog-card:hover .blog-card-image img {
    transform: scale(1.1);
}

.blog-card-category {
    position: absolute;
    top: 20px;
    left: 20px;
    background: var(--blog-accent);
    color: white;
    padding: 8px 16px;
    border-radius: 15px;
    font-size: 0.85rem;
    font-weight: 600;
}

.blog-card-views {
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 500;
}

.blog-card-content {
    padding: 30px;
}

.blog-card-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--blog-primary);
    margin-bottom: 15px;
    line-height: 1.3;
}

.blog-card-subtitle {
    font-size: 1rem;
    color: var(--blog-accent);
    margin-bottom: 15px;
    font-weight: 500;
}

.blog-card-excerpt {
    font-size: 0.95rem;
    color: var(--blog-text-light);
    line-height: 1.6;
    margin-bottom: 20px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.blog-card-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.9rem;
    color: var(--blog-text-light);
    border-top: 1px solid #eee;
    padding-top: 20px;
}

.blog-card-stats {
    display: flex;
    gap: 15px;
    font-size: 0.85rem;
}

.blog-card-stat {
    display: flex;
    align-items: center;
    gap: 5px;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin: 40px 0;
}

.pagination a,
.pagination span {
    padding: 12px 18px;
    border: 2px solid var(--blog-accent);
    border-radius: 10px;
    text-decoration: none;
    color: var(--blog-primary);
    font-weight: 600;
    transition: all 0.3s ease;
}

.pagination a:hover,
.pagination .current {
    background: var(--blog-accent);
    color: white;
}

@media (max-width: 768px) {
    .blog-list-title {
        font-size: 2.5rem;
    }
    
    .blog-grid {
        grid-template-columns: 1fr;
        gap: 20px;
        padding: 40px 0;
    }
    
    .filter-buttons {
        gap: 10px;
    }
    
    .filter-btn {
        padding: 10px 20px;
        font-size: 0.9rem;
    }
    
    .blog-card-content {
        padding: 20px;
    }
}
</style>

<section class="blog-list-hero">
    <div class="container">
        <div class="blog-list-hero-content">
            <h1 class="blog-list-title">Blog Hoạt động</h1>
            <p class="blog-list-subtitle">
                Khám phá những câu chuyện ý nghĩa và tác động tích cực từ các hoạt động thiện nguyện của CONVOI
            </p>
        </div>
    </div>
</section>

<section class="blog-filters">
    <div class="container">
        <div class="filter-buttons">
            <a href="blog-list.php" class="filter-btn <?= empty($category) ? 'active' : '' ?>">
                <i class="fas fa-th-large me-2"></i>Tất cả
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="blog-list.php?category=<?= urlencode($cat) ?>" 
                   class="filter-btn <?= $category === $cat ? 'active' : '' ?>">
                    <i class="fas fa-tag me-2"></i><?= htmlspecialchars($cat) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <?php if (empty($blog_posts)): ?>
            <div class="text-center py-5">
                <i class="fas fa-newspaper fa-4x text-muted mb-4"></i>
                <h3 class="text-muted">Chưa có bài viết nào</h3>
                <p class="text-muted">Vui lòng thêm bài viết từ admin panel</p>
            </div>
        <?php else: ?>
            <div class="blog-grid">
                <?php foreach ($blog_posts as $post): ?>
                    <a href="blog-detail.php?id=<?= $post['id'] ?>" class="blog-card">
                        <div class="blog-card-image">
                            <img src="assets/images/<?= htmlspecialchars($post['featured_image']) ?>" 
                                 alt="<?= htmlspecialchars($post['title']) ?>">
                            <div class="blog-card-category">
                                <?= htmlspecialchars($post['category']) ?>
                            </div>
                            <div class="blog-card-views">
                                <i class="fas fa-eye me-1"></i><?= number_format($post['view_count']) ?>
                            </div>
                        </div>
                        <div class="blog-card-content">
                            <h3 class="blog-card-title"><?= htmlspecialchars($post['title']) ?></h3>
                            <p class="blog-card-subtitle"><?= htmlspecialchars($post['subtitle']) ?></p>
                            <p class="blog-card-excerpt"><?= htmlspecialchars($post['excerpt']) ?></p>
                            <div class="blog-card-meta">
                                <div>
                                    <i class="fas fa-calendar me-2"></i>
                                    <?= date('d/m/Y', strtotime($post['published_at'])) ?>
                                </div>
                                <div class="blog-card-stats">
                                    <div class="blog-card-stat">
                                        <i class="fas fa-users"></i>
                                        <span><?= number_format($post['beneficiaries']) ?></span>
                                    </div>
                                    <div class="blog-card-stat">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?= $post['locations'] ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?><?= !empty($category) ? '&category=' . urlencode($category) : '' ?>">
                            <i class="fas fa-chevron-left"></i> Trước
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= !empty($category) ? '&category=' . urlencode($category) : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?><?= !empty($category) ? '&category=' . urlencode($category) : '' ?>">
                            Sau <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
