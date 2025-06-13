<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is logged in and is admin
if (!$auth->isLoggedIn()) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

if (!$auth->isAdmin()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$message = '';
$messageType = '';

// Handle blog actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_post') {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        if (empty($title) || empty($content)) {
            $message = 'Tiêu đề và nội dung không được để trống.';
            $messageType = 'error';
        } else {
            try {
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
                $author_id = $auth->getCurrentUser()['id'];
                
                $stmt = $pdo->prepare("
                    INSERT INTO blog_posts (title, slug, content, excerpt, author_id, status, featured, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$title, $slug, $content, $excerpt, $author_id, $status, $featured]);
                
                $message = 'Tạo bài viết thành công!';
                $messageType = 'success';
            } catch (Exception $e) {
                $message = 'Có lỗi xảy ra khi tạo bài viết.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'update_status') {
        $post_id = $_POST['post_id'] ?? '';
        $new_status = $_POST['new_status'] ?? '';
        
        if ($post_id && in_array($new_status, ['draft', 'published', 'archived'])) {
            try {
                $stmt = $pdo->prepare("UPDATE blog_posts SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $post_id]);
                
                $message = 'Cập nhật trạng thái bài viết thành công!';
                $messageType = 'success';
            } catch (Exception $e) {
                $message = 'Có lỗi xảy ra khi cập nhật trạng thái.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete_post') {
        $post_id = $_POST['post_id'] ?? '';
        
        if ($post_id) {
            try {
                $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
                $stmt->execute([$post_id]);
                
                $message = 'Xóa bài viết thành công!';
                $messageType = 'success';
            } catch (Exception $e) {
                $message = 'Có lỗi xảy ra khi xóa bài viết.';
                $messageType = 'error';
            }
        }
    }
}

// Get blog posts
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

try {
    // Get total count
    $count_sql = "SELECT COUNT(*) FROM blog_posts $where_clause";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_posts = $stmt->fetchColumn();
    
    // Get posts with author info
    $sql = "
        SELECT bp.*, u.full_name as author_name 
        FROM blog_posts bp 
        LEFT JOIN users u ON bp.author_id = u.id 
        $where_clause 
        ORDER BY bp.created_at DESC 
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total_pages = ceil($total_posts / $limit);
    
} catch (Exception $e) {
    $posts = [];
    $total_posts = 0;
    $total_pages = 0;
}

$page_title = "Quản lý blog - CONVOI VinTech";
include '../includes/header.php';
?>

<div class="admin-blog-page">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="page-title">
                        <i class="fas fa-blog me-3"></i>
                        Quản lý blog
                    </h1>
                    <p class="page-subtitle">Tổng cộng: <?= number_format($total_posts) ?> bài viết</p>
                </div>
                <div class="col-lg-6 text-end">
                    <button class="vintech-btn-enhanced vintech-btn-primary-enhanced" data-bs-toggle="modal" data-bs-target="#createPostModal">
                        <i class="fas fa-plus"></i> Tạo bài viết mới
                    </button>
                    <a href="index.php" class="vintech-btn-enhanced vintech-btn-outline-enhanced">
                        <i class="fas fa-arrow-left"></i> Quay lại
                    </a>
                </div>
            </div>
        </div>

        <!-- Message -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="filters-card">
            <form method="GET" class="filters-form">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Tìm kiếm</label>
                            <input type="text" 
                                   name="search" 
                                   class="form-control" 
                                   placeholder="Tiêu đề, nội dung..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label">Trạng thái</label>
                            <select name="status" class="form-control">
                                <option value="">Tất cả</option>
                                <option value="draft" <?= $status_filter === 'draft' ? 'selected' : '' ?>>Bản nháp</option>
                                <option value="published" <?= $status_filter === 'published' ? 'selected' : '' ?>>Đã xuất bản</option>
                                <option value="archived" <?= $status_filter === 'archived' ? 'selected' : '' ?>>Lưu trữ</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="vintech-btn-enhanced vintech-btn-primary-enhanced w-100">
                                <i class="fas fa-search"></i> Lọc
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Blog Posts -->
        <div class="posts-grid">
            <?php foreach ($posts as $post): ?>
            <div class="post-card">
                <div class="post-header">
                    <div class="post-meta">
                        <span class="post-status status-<?= $post['status'] ?>">
                            <?= ucfirst($post['status']) ?>
                        </span>
                        <?php if ($post['featured']): ?>
                        <span class="post-featured">
                            <i class="fas fa-star"></i> Nổi bật
                        </span>
                        <?php endif; ?>
                    </div>
                    <div class="post-actions">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                    type="button" 
                                    data-bs-toggle="dropdown">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="editPost(<?= $post['id'] ?>)">
                                    <i class="fas fa-edit"></i> Chỉnh sửa
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="viewPost(<?= $post['id'] ?>)">
                                    <i class="fas fa-eye"></i> Xem
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="#" onclick="deletePost(<?= $post['id'] ?>)">
                                    <i class="fas fa-trash"></i> Xóa
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="post-content">
                    <h5 class="post-title"><?= htmlspecialchars($post['title']) ?></h5>
                    <p class="post-excerpt">
                        <?= htmlspecialchars(substr($post['excerpt'] ?: $post['content'], 0, 150)) ?>...
                    </p>
                    
                    <div class="post-info">
                        <div class="author-info">
                            <i class="fas fa-user"></i>
                            <span><?= htmlspecialchars($post['author_name']) ?></span>
                        </div>
                        <div class="post-date">
                            <i class="fas fa-calendar"></i>
                            <span><?= date('d/m/Y', strtotime($post['created_at'])) ?></span>
                        </div>
                        <div class="post-views">
                            <i class="fas fa-eye"></i>
                            <span><?= number_format($post['views'] ?? 0) ?> lượt xem</span>
                        </div>
                    </div>
                </div>
                
                <div class="post-footer">
                    <form method="POST" class="status-form">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                        <select name="new_status" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="draft" <?= $post['status'] === 'draft' ? 'selected' : '' ?>>Bản nháp</option>
                            <option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>>Xuất bản</option>
                            <option value="archived" <?= $post['status'] === 'archived' ? 'selected' : '' ?>>Lưu trữ</option>
                        </select>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination-wrapper">
            <nav aria-label="Blog pagination">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">
                            <?= $i ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Create Post Modal -->
<div class="modal fade" id="createPostModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tạo bài viết mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create_post">
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Tiêu đề *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Tóm tắt</label>
                        <textarea name="excerpt" class="form-control" rows="3" placeholder="Tóm tắt ngắn gọn về bài viết..."></textarea>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Nội dung *</label>
                        <textarea name="content" class="form-control" rows="10" required placeholder="Nội dung chi tiết của bài viết..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Trạng thái</label>
                                <select name="status" class="form-control">
                                    <option value="draft">Bản nháp</option>
                                    <option value="published">Xuất bản ngay</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <div class="form-check mt-4">
                                    <input type="checkbox" name="featured" class="form-check-input" id="featured">
                                    <label class="form-check-label" for="featured">
                                        Bài viết nổi bật
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="vintech-btn-enhanced vintech-btn-primary-enhanced">
                        <i class="fas fa-save"></i> Tạo bài viết
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.admin-blog-page {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    min-height: 100vh;
    padding: 2rem 0;
}

.page-header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 1rem;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.page-title {
    color: var(--vintech-primary);
    font-weight: 700;
    margin: 0;
}

.page-subtitle {
    color: #6c757d;
    margin: 0;
}

.filters-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 1rem;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.posts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

.post-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 1rem;
    padding: 1.5rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
}

.post-card:hover {
    transform: translateY(-5px);
}

.post-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.post-meta {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.post-status {
    padding: 0.25rem 0.75rem;
    border-radius: 1rem;
    font-size: 0.8rem;
    font-weight: 600;
}

.status-draft {
    background: rgba(108, 117, 125, 0.1);
    color: #6c757d;
}

.status-published {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
}

.status-archived {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.post-featured {
    background: rgba(255, 193, 7, 0.1);
    color: #ffc107;
    padding: 0.25rem 0.75rem;
    border-radius: 1rem;
    font-size: 0.8rem;
    font-weight: 600;
}

.post-title {
    color: var(--vintech-primary);
    margin-bottom: 0.75rem;
    font-weight: 600;
}

.post-excerpt {
    color: #6c757d;
    margin-bottom: 1rem;
    line-height: 1.5;
}

.post-info {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1rem;
    font-size: 0.8rem;
    color: #6c757d;
}

.post-info > div {
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.post-footer {
    border-top: 1px solid #eee;
    padding-top: 1rem;
}

.status-form {
    margin: 0;
}

.pagination-wrapper {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid #eee;
}

.pagination .page-link {
    border-radius: 0.5rem;
    margin: 0 0.25rem;
    border: 1px solid #ddd;
    color: var(--vintech-primary);
}

.pagination .page-item.active .page-link {
    background: var(--vintech-primary);
    border-color: var(--vintech-primary);
}

.alert {
    border-radius: 1rem;
    border: none;
    font-weight: 500;
}

.alert-success {
    background: rgba(40, 167, 69, 0.1);
    color: #155724;
    border: 1px solid rgba(40, 167, 69, 0.2);
}

.alert-danger {
    background: rgba(220, 53, 69, 0.1);
    color: #721c24;
    border: 1px solid rgba(220, 53, 69, 0.2);
}

@media (max-width: 768px) {
    .admin-blog-page {
        padding: 1rem 0;
    }
    
    .posts-grid {
        grid-template-columns: 1fr;
    }
    
    .page-header {
        text-align: center;
    }
    
    .post-info {
        flex-direction: column;
        gap: 0.5rem;
    }
}
</style>

<script>
function editPost(postId) {
    alert('Chức năng chỉnh sửa bài viết sẽ được phát triển!');
}

function viewPost(postId) {
    window.open('../blog/post.php?id=' + postId, '_blank');
}

function deletePost(postId) {
    if (confirm('Bạn có chắc chắn muốn xóa bài viết này?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_post">
            <input type="hidden" name="post_id" value="${postId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?>
