<?php
require_once 'includes/helpers.php';

// Lấy số liệu thống kê
try {
    // Số sự kiện đã thực hiện
    $stmt = $pdo->query("SELECT COUNT(*) AS total_events FROM events WHERE status = 'completed'");
    $total_events = $stmt->fetch(PDO::FETCH_ASSOC)['total_events'] ?? 0;

    // Tổng số tiền đã quyên góp
    $stmt = $pdo->query("SELECT SUM(amount) AS total_donated FROM donations WHERE status = 'completed'");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_donated = $row['total_donated'] ?? 0;

    // Số sản phẩm đã bán
    $stmt = $pdo->query("
        SELECT SUM(oi.quantity) AS total_sold
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE o.status = 'completed'
    ");
    $total_sold = $stmt->fetch(PDO::FETCH_ASSOC)['total_sold'] ?? 0;

    // Số người đã tham gia sự kiện
    $stmt = $pdo->query("
        SELECT SUM(quantity) AS total_participants
        FROM event_registrations er
        JOIN events e ON er.event_id = e.id
        WHERE er.status = 'confirmed' OR er.status = 'registered'
    ");
    $total_participants = $stmt->fetch(PDO::FETCH_ASSOC)['total_participants'] ?? 0;

    // Lấy sự kiện sắp tới
    $stmt = $pdo->query("
        SELECT *, image_url as image FROM events 
        WHERE event_date >= CURDATE() AND status = 'active'
        ORDER BY event_date ASC 
        LIMIT 3
    ");
    $upcoming_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Lấy sản phẩm nổi bật
    $stmt = $pdo->query("
        SELECT *, image_url as image FROM products
        WHERE status = 'active'
        ORDER BY created_at DESC
        LIMIT 3
    ");
    $featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Lấy dự án hiện tại (dự án xây trường học)
    $stmt = $pdo->prepare("
        SELECT e.*,
               COALESCE(SUM(d.amount), 0) as raised_amount,
               COUNT(d.id) as donor_count
        FROM events e
        LEFT JOIN donations d ON e.id = d.event_id AND d.status IN ('completed', 'confirmed')
        WHERE e.status = 'active' AND e.title LIKE '%trường%'
        GROUP BY e.id
        ORDER BY e.goal_amount DESC
        LIMIT 1
    ");
    $stmt->execute();
    $current_project = $stmt->fetch(PDO::FETCH_ASSOC);

    // Tính phần trăm tiến độ
    $progress_percentage = 0;
    if ($current_project && $current_project['goal_amount'] > 0) {
        $progress_percentage = min(($current_project['raised_amount'] / $current_project['goal_amount']) * 100, 100);
    }

    // Lấy bài viết nổi bật theo lượt xem
    $stmt = $pdo->query("
        SELECT id, title, subtitle, featured_image, view_count, category, published_at
        FROM blog_posts
        WHERE status = 'published'
        ORDER BY view_count DESC, published_at DESC
        LIMIT 3
    ");
    $featured_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Debug: uncomment next line to check
    echo "<!-- Featured posts count: " . count($featured_posts) . " -->";

} catch (PDOException $e) {
    $total_events = $total_donated = $total_sold = $total_participants = 0;
    $upcoming_events = $featured_products = $featured_posts = [];
    $current_project = null;
    $progress_percentage = 0;
}

$page_title = "XAYDUNGTUONGLAI - Kết nối yêu thương, lan tỏa hy vọng";
include 'includes/header.php';
?>

<!-- VinTech Loading Screen -->
<div id="vintech-loading-screen" class="vintech-loading-screen">
    <div class="vintech-loading-container">
        <div class="vintech-loading-logo">
            <div class="vintech-logo-animation">
                <i class="fas fa-leaf"></i>
            </div>
            <div class="vintech-loading-text">
                <span class="vintech-brand-loading">XAYDUNGTUONGLAI</span>
                <span class="vintech-badge-loading">WAG</span>
            </div>
        </div>
        <div class="vintech-loading-progress">
            <div class="vintech-progress-bar"></div>
        </div>
        <div class="vintech-loading-message">
            <span class="loading-text">Đang tải trang...</span>
            <div class="loading-dots">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
        <!-- Skip button -->
        <div style="margin-top: 20px;">
            <button onclick="document.getElementById('vintech-loading-screen').style.display='none'; document.body.style.overflow=''" 
                    style="background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; padding: 8px 16px; border-radius: 20px; cursor: pointer; font-size: 12px;">
                Bỏ qua <i class="fas fa-arrow-right"></i>
            </button>
        </div>
    </div>
    <div class="vintech-loading-background">
        <div class="loading-particle loading-particle-1"></div>
        <div class="loading-particle loading-particle-2"></div>
        <div class="loading-particle loading-particle-3"></div>
        <div class="loading-particle loading-particle-4"></div>
    </div>
</div>

<!-- Auto hide loading screen -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        var loadingScreen = document.getElementById('vintech-loading-screen');
        if (loadingScreen) {
            loadingScreen.style.transition = 'opacity 0.5s ease';
            loadingScreen.style.opacity = '0';
            setTimeout(function() {
                loadingScreen.style.display = 'none';
                document.body.style.overflow = '';
            }, 500);
        }
    }, 1500); // Auto hide after 1.5 seconds
});

window.addEventListener('load', function() {
    var loadingScreen = document.getElementById('vintech-loading-screen');
    if (loadingScreen) {
        loadingScreen.style.display = 'none';
        document.body.style.overflow = '';
    }
});
</script>

<!-- Link VinTech CSS Framework -->
<link rel="stylesheet" href="assets/css/vintech-style.css">
<link rel="stylesheet" href="assets/css/vintech-enhanced.css">

<!-- VinTech Enhanced JavaScript -->
<script src="assets/js/vintech-framework.js"></script>

<!-- VinTech Homepage Styles -->
<style>
:root {
    /* VinTech Enhanced Color Palette */
    --vintech-primary: #2d5a27;      /* Deep Forest Green */
    --vintech-secondary: #4a7c59;     /* Medium Green */
    --vintech-accent: #6fbb6b;        /* Fresh Green */
    --vintech-light: #7fb069;         /* Light Green */
    --vintech-success: #28a745;       /* Success Green */
    --vintech-white: #ffffff;         /* Pure White */
    --vintech-bg-light: #f8f9fa;     /* Light Background */
    --vintech-dark: #1a2f1a;         /* Dark Green */
    --vintech-text: #4a4a4a;         /* Text Gray */
    --vintech-border: #e8f5e8;       /* Light Green Border */
    
    /* VinTech Advanced Gradients */
    --vintech-gradient-hero: linear-gradient(135deg, #2d5a27 0%, #4a7c59 50%, #6fbb6b 100%);
    --vintech-gradient-card: linear-gradient(145deg, #ffffff 0%, #f8f9fa 100%);
    --vintech-gradient-button: linear-gradient(135deg, #6fbb6b 0%, #28a745 100%);
    --vintech-gradient-accent: linear-gradient(135deg, #4a7c59 0%, #6fbb6b 100%);
    
    /* VinTech Professional Shadows */
    --vintech-shadow-soft: 0 2px 8px rgba(45, 90, 39, 0.08);
    --vintech-shadow-medium: 0 4px 16px rgba(45, 90, 39, 0.12);
    --vintech-shadow-strong: 0 8px 24px rgba(45, 90, 39, 0.16);
    --vintech-shadow-intense: 0 12px 32px rgba(45, 90, 39, 0.2);
}

/* VinTech Hero Section */
.vintech-hero {
    background: var(--vintech-gradient-hero);
    color: var(--vintech-white);
    padding: 120px 0;
    position: relative;
    overflow: hidden;
    min-height: 100vh;
    display: flex;
    align-items: center;
}

.vintech-hero::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 50%, rgba(255,255,255,0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255,255,255,0.05) 0%, transparent 50%),
        radial-gradient(circle at 40% 80%, rgba(255,255,255,0.08) 0%, transparent 50%);
    animation: vintech-float 20s ease-in-out infinite;
}

@keyframes vintech-float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    33% { transform: translateY(-10px) rotate(1deg); }
    66% { transform: translateY(5px) rotate(-1deg); }
}

.vintech-hero-content {
    position: relative;
    z-index: 2;
}

.vintech-hero-badge {
    display: inline-block;
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    padding: 8px 20px;
    border-radius: 25px;
    font-size: 0.9rem;
    font-weight: 500;
    margin-bottom: 25px;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.vintech-hero-title {
    font-size: 4rem;
    font-weight: 800;
    line-height: 1.1;
    margin-bottom: 30px;
    background: linear-gradient(135deg, #ffffff 0%, #f0f8f0 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.vintech-hero-subtitle {
    font-size: 1.4rem;
    line-height: 1.7;
    margin-bottom: 45px;
    opacity: 0.9;
    max-width: 600px;
}

.vintech-hero-buttons {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 40px;
}

.vintech-btn {
    padding: 16px 36px;
    font-size: 1.1rem;
    font-weight: 600;
    border-radius: 50px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.vintech-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.6s;
}

.vintech-btn:hover::before {
    left: 100%;
}

.vintech-btn-primary {
    background: var(--vintech-gradient-button);
    color: var(--vintech-white);
    border: 2px solid transparent;
    box-shadow: var(--vintech-shadow-medium);
}

.vintech-btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: var(--vintech-shadow-strong);
    color: var(--vintech-white);
}

.vintech-btn-outline {
    background: rgba(255, 255, 255, 0.1);
    color: var(--vintech-white);
    border: 2px solid rgba(255, 255, 255, 0.3);
    backdrop-filter: blur(10px);
}

.vintech-btn-outline:hover {
    background: var(--vintech-white);
    color: var(--vintech-primary);
    transform: translateY(-3px);
}

.vintech-hero-stats {
    display: flex;
    gap: 40px;
    margin-top: 40px;
}

.vintech-stat-item {
    text-align: center;
}

.vintech-stat-number {
    font-size: 2rem;
    font-weight: 700;
    display: block;
}

.vintech-stat-label {
    font-size: 0.9rem;
    opacity: 0.8;
    margin-top: 5px;
}

.vintech-hero-image {
    position: relative;
}

.vintech-hero-image img {
    border-radius: 20px;
    box-shadow: var(--vintech-shadow-intense);
    transform: perspective(1000px) rotateY(-5deg);
    transition: transform 0.3s ease;
}

.vintech-hero-image:hover img {
    transform: perspective(1000px) rotateY(0deg);
}

/* VinTech Stats Section */
.vintech-stats {
    background: var(--vintech-white);
    padding: 100px 0;
    position: relative;
}

.vintech-stats::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 100px;
    background: linear-gradient(180deg, var(--vintech-bg-light) 0%, var(--vintech-white) 100%);
}

.vintech-section-header {
    text-align: center;
    margin-bottom: 80px;
    position: relative;
    z-index: 2;
}

.vintech-section-badge {
    display: inline-block;
    background: var(--vintech-gradient-accent);
    color: var(--vintech-white);
    padding: 8px 20px;
    border-radius: 25px;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 20px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.vintech-section-title {
    font-size: 3rem;
    font-weight: 800;
    color: var(--vintech-dark);
    margin-bottom: 20px;
    line-height: 1.2;
}

.vintech-section-subtitle {
    font-size: 1.3rem;
    color: var(--vintech-text);
    line-height: 1.6;
    max-width: 700px;
    margin: 0 auto;
}

.vintech-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 40px;
    margin-top: 60px;
}

.vintech-stat-card {
    background: var(--vintech-gradient-card);
    border: 1px solid var(--vintech-border);
    border-radius: 24px;
    padding: 50px 35px;
    text-align: center;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--vintech-shadow-soft);
    position: relative;
    overflow: hidden;
}

.vintech-stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--vintech-gradient-accent);
    transform: scaleX(0);
    transition: transform 0.4s ease;
}

.vintech-stat-card:hover::before {
    transform: scaleX(1);
}

.vintech-stat-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: var(--vintech-shadow-strong);
    border-color: var(--vintech-accent);
}

.vintech-stat-icon {
    width: 90px;
    height: 90px;
    background: var(--vintech-gradient-accent);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 30px;
    font-size: 2.2rem;
    color: var(--vintech-white);
    box-shadow: var(--vintech-shadow-medium);
    position: relative;
}

.vintech-stat-icon::after {
    content: '';
    position: absolute;
    inset: -2px;
    border-radius: 50%;
    background: var(--vintech-gradient-accent);
    z-index: -1;
    opacity: 0.2;
    animation: vintech-pulse 2s ease-in-out infinite;
}

@keyframes vintech-pulse {
    0%, 100% { transform: scale(1); opacity: 0.2; }
    50% { transform: scale(1.1); opacity: 0.1; }
}

.vintech-stat-number {
    font-size: 3rem;
    font-weight: 800;
    color: var(--vintech-primary);
    margin-bottom: 15px;
    line-height: 1;
}

.vintech-stat-label {
    font-size: 1.2rem;
    color: var(--vintech-text);
    font-weight: 500;
    line-height: 1.4;
}

/* VinTech About Section */
.vintech-about {
    background: var(--vintech-bg-light);
    padding: 100px 0;
    position: relative;
}

.vintech-about-content {
    max-width: 800px;
    margin: 0 auto;
    text-align: center;
    margin-bottom: 80px;
}

.vintech-about-title {
    font-size: 3rem;
    color: var(--vintech-dark);
    margin-bottom: 30px;
    font-weight: 800;
    line-height: 1.2;
}

.vintech-about-text {
    font-size: 1.3rem;
    line-height: 1.8;
    color: var(--vintech-text);
    margin-bottom: 40px;
}

.vintech-feature-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 40px;
    margin-top: 80px;
}

.vintech-feature-card {
    background: var(--vintech-white);
    border-radius: 24px;
    padding: 50px 40px;
    text-align: center;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--vintech-shadow-soft);
    border: 1px solid var(--vintech-border);
    position: relative;
    overflow: hidden;
}

.vintech-feature-card::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, var(--vintech-accent) 0%, transparent 70%);
    opacity: 0;
    transition: opacity 0.4s ease;
    z-index: 1;
}

.vintech-feature-card:hover::before {
    opacity: 0.05;
}

.vintech-feature-card:hover {
    transform: translateY(-12px);
    box-shadow: var(--vintech-shadow-intense);
    border-color: var(--vintech-accent);
}

.vintech-feature-card > * {
    position: relative;
    z-index: 2;
}

.vintech-feature-icon {
    width: 80px;
    height: 80px;
    background: var(--vintech-gradient-accent);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 30px;
    font-size: 2rem;
    color: var(--vintech-white);
    box-shadow: var(--vintech-shadow-medium);
    transition: transform 0.3s ease;
}

.vintech-feature-card:hover .vintech-feature-icon {
    transform: scale(1.1) rotateY(10deg);
}

.vintech-feature-title {
    font-size: 1.5rem;
    color: var(--vintech-dark);
    margin-bottom: 20px;
    font-weight: 700;
}

.vintech-feature-text {
    color: var(--vintech-text);
    line-height: 1.7;
    font-size: 1.1rem;
}

/* VinTech Call to Action */
.vintech-cta {
    background: var(--vintech-gradient-hero);
    color: var(--vintech-white);
    padding: 100px 0;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.vintech-cta::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 30% 70%, rgba(255,255,255,0.1) 0%, transparent 50%),
        radial-gradient(circle at 70% 30%, rgba(255,255,255,0.05) 0%, transparent 50%);
}

.vintech-cta-content {
    position: relative;
    z-index: 2;
    max-width: 800px;
    margin: 0 auto;
}

.vintech-cta-title {
    font-size: 3.5rem;
    margin-bottom: 30px;
    font-weight: 800;
    line-height: 1.2;
}

.vintech-cta-subtitle {
    font-size: 1.4rem;
    margin-bottom: 50px;
    opacity: 0.9;
    line-height: 1.6;
}

.vintech-cta-buttons {
    display: flex;
    justify-content: center;
    gap: 30px;
    flex-wrap: wrap;
}

/* VinTech Content Cards */
.vintech-content-section {
    padding: 100px 0;
}

.vintech-content-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 40px;
    margin-top: 60px;
}

.vintech-content-card {
    background: var(--vintech-white);
    border: 1px solid var(--vintech-border);
    border-radius: 24px;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--vintech-shadow-soft);
    height: 100%;
    display: flex;
    flex-direction: column;
}

.vintech-content-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--vintech-shadow-strong);
    border-color: var(--vintech-accent);
}

.vintech-content-image {
    height: 240px;
    overflow: hidden;
    position: relative;
}

.vintech-content-image::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, var(--vintech-primary) 0%, transparent 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: 1;
}

.vintech-content-card:hover .vintech-content-image::before {
    opacity: 0.2;
}

.vintech-content-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.vintech-content-card:hover .vintech-content-image img {
    transform: scale(1.05);
}

.vintech-content-body {
    padding: 35px;
    flex: 1;
    display: flex;
    flex-direction: column;
}

.vintech-content-title {
    color: var(--vintech-dark);
    font-weight: 700;
    margin-bottom: 15px;
    font-size: 1.3rem;
    line-height: 1.4;
}

.vintech-content-text {
    color: var(--vintech-text);
    line-height: 1.6;
    margin-bottom: 25px;
    flex: 1;
}

.vintech-content-meta {
    margin-bottom: 25px;
}

.vintech-meta-item {
    display: flex;
    align-items: center;
    margin-bottom: 10px;
    color: var(--vintech-text);
    font-size: 0.95rem;
}

.vintech-meta-item i {
    color: var(--vintech-accent);
    margin-right: 12px;
    width: 18px;
    font-size: 1rem;
}

.vintech-content-btn {
    background: var(--vintech-gradient-button);
    color: var(--vintech-white);
    padding: 14px 28px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    align-self: flex-start;
}

.vintech-content-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--vintech-shadow-medium);
    color: var(--vintech-white);
    text-decoration: none;
}

/* VinTech Gallery Section */
.vintech-gallery {
    background: var(--vintech-white);
    padding: 100px 0;
    overflow: hidden;
}

.vintech-gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 60px;
}

.vintech-gallery-item {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    height: 250px;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--vintech-shadow-soft);
    text-decoration: none;
    color: inherit;
    display: block;
}

.vintech-gallery-item:hover {
    transform: scale(1.05);
    box-shadow: var(--vintech-shadow-strong);
    text-decoration: none;
    color: inherit;
}

.vintech-gallery-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.vintech-gallery-item:hover img {
    transform: scale(1.1);
}

.vintech-gallery-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.8) 100%);
    color: white;
    padding: 30px 20px 20px;
    transform: translateY(10px);
    opacity: 0;
    transition: all 0.3s ease;
}

.vintech-gallery-item:hover .vintech-gallery-overlay {
    transform: translateY(0);
    opacity: 1;
}

.vintech-gallery-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 8px;
}

.vintech-gallery-desc {
    font-size: 0.9rem;
    opacity: 0.9;
    margin-bottom: 12px;
}

.vintech-gallery-stats {
    display: flex;
    gap: 15px;
    font-size: 0.8rem;
    margin-bottom: 12px;
    opacity: 0.8;
}

.vintech-gallery-stats span {
    display: flex;
    align-items: center;
    background: rgba(255,255,255,0.2);
    padding: 4px 8px;
    border-radius: 10px;
    backdrop-filter: blur(5px);
}

.vintech-gallery-action {
    font-size: 0.85rem;
    font-weight: 600;
    color: #6fbb6b;
    display: flex;
    align-items: center;
    opacity: 0;
    transform: translateX(-10px);
    transition: all 0.3s ease 0.1s;
}

.vintech-gallery-item:hover .vintech-gallery-action {
    opacity: 1;
    transform: translateX(0);
}

/* VinTech Testimonials */
.vintech-testimonials {
    background: var(--vintech-bg-light);
    padding: 100px 0;
    position: relative;
}

.vintech-testimonials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 40px;
    margin-top: 60px;
}

.vintech-testimonial-card {
    background: var(--vintech-white);
    border-radius: 24px;
    padding: 40px;
    position: relative;
    box-shadow: var(--vintech-shadow-soft);
    border: 1px solid var(--vintech-border);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.vintech-testimonial-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--vintech-shadow-strong);
}

.vintech-testimonial-quote {
    position: absolute;
    top: -15px;
    left: 30px;
    width: 50px;
    height: 50px;
    background: var(--vintech-gradient-accent);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: var(--vintech-white);
    box-shadow: var(--vintech-shadow-medium);
}

.vintech-testimonial-text {
    font-size: 1.1rem;
    line-height: 1.7;
    color: var(--vintech-text);
    margin-bottom: 30px;
    font-style: italic;
}

.vintech-testimonial-author {
    display: flex;
    align-items: center;
    gap: 15px;
}

.vintech-testimonial-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--vintech-gradient-accent);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: var(--vintech-white);
    font-weight: 600;
}

.vintech-testimonial-info h5 {
    margin: 0;
    color: var(--vintech-primary);
    font-weight: 600;
}

.vintech-testimonial-info small {
    color: var(--vintech-text);
    opacity: 0.8;
}

.vintech-testimonial-rating {
    margin-top: 10px;
}

.vintech-testimonial-rating i {
    color: #ffc107;
    margin-right: 2px;
}

/* VinTech Impact Stories */
.vintech-impact {
    background: var(--vintech-white);
    padding: 100px 0;
}

.vintech-impact-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 50px;
    margin-top: 60px;
}

.vintech-impact-story {
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.vintech-impact-image {
    height: 300px;
    border-radius: 20px;
    overflow: hidden;
    position: relative;
    box-shadow: var(--vintech-shadow-medium);
}

.vintech-impact-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.vintech-impact-story:hover .vintech-impact-image img {
    transform: scale(1.05);
}

.vintech-impact-badge {
    position: absolute;
    top: 20px;
    left: 20px;
    background: var(--vintech-gradient-accent);
    color: var(--vintech-white);
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
}

.vintech-impact-content h4 {
    color: var(--vintech-primary);
    font-weight: 700;
    margin-bottom: 15px;
    font-size: 1.4rem;
}

.vintech-impact-content p {
    color: var(--vintech-text);
    line-height: 1.7;
    margin-bottom: 20px;
}

.vintech-impact-meta {
    display: flex;
    gap: 30px;
    margin-top: 20px;
}

.vintech-impact-stat {
    text-align: center;
}

.vintech-impact-stat-number {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--vintech-primary);
    display: block;
}

.vintech-impact-stat-label {
    font-size: 0.9rem;
    color: var(--vintech-text);
    opacity: 0.8;
}

/* VinTech Partners */
.vintech-partners {
    background: var(--vintech-bg-light);
    padding: 80px 0;
}

.vintech-partners-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 40px;
    margin-top: 60px;
    align-items: center;
}

.vintech-partner-logo {
    background: var(--vintech-white);
    border-radius: 20px;
    padding: 30px;
    text-align: center;
    transition: all 0.3s ease;
    border: 1px solid var(--vintech-border);
    box-shadow: var(--vintech-shadow-soft);
    height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.vintech-partner-logo:hover {
    transform: translateY(-5px);
    box-shadow: var(--vintech-shadow-medium);
}

.vintech-partner-logo img {
    max-width: 100%;
    max-height: 60px;
    opacity: 0.7;
    transition: opacity 0.3s ease;
}

.vintech-partner-logo:hover img {
    opacity: 1;
}

/* VinTech Interactive Stats */
.vintech-interactive-stats {
    background: var(--vintech-gradient-hero);
    color: var(--vintech-white);
    padding: 80px 0;
    position: relative;
    overflow: hidden;
}

.vintech-interactive-stats::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>') repeat;
    animation: vintech-float 30s linear infinite;
}

.vintech-interactive-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 40px;
    position: relative;
    z-index: 2;
}

.vintech-interactive-item {
    text-align: center;
    padding: 30px 20px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.vintech-interactive-item:hover {
    transform: scale(1.05);
    background: rgba(255, 255, 255, 0.15);
}

.vintech-interactive-icon {
    font-size: 3rem;
    margin-bottom: 20px;
    opacity: 0.9;
}

.vintech-interactive-number {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 10px;
    display: block;
}

.vintech-interactive-label {
    font-size: 1rem;
    opacity: 0.9;
}

/* VinTech Video Section */
.vintech-video {
    background: var(--vintech-gradient-hero);
    padding: 100px 0;
    position: relative;
    overflow: hidden;
}

.vintech-video::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 25% 25%, rgba(255,255,255,0.1) 0%, transparent 50%),
        radial-gradient(circle at 75% 75%, rgba(255,255,255,0.05) 0%, transparent 50%);
}

.vintech-video-container {
    position: relative;
    z-index: 2;
    text-align: center;
    color: var(--vintech-white);
}

.vintech-video-wrapper {
    position: relative;
    max-width: 800px;
    margin: 0 auto;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--vintech-shadow-intense);
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.vintech-video-placeholder {
    position: relative;
    width: 100%;
    height: 450px;
    background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 100;
    pointer-events: auto;
}

.vintech-video-placeholder:hover {
    background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0.1) 100%);
}

.vintech-play-button {
    width: 100px;
    height: 100px;
    background: rgba(255, 255, 255, 0.9);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    color: var(--vintech-primary);
    transition: all 0.3s ease;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    z-index: 101;
    pointer-events: auto;
}

.vintech-play-button:hover {
    transform: scale(1.1);
    background: white;
}

.vintech-video-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.8) 100%);
    color: white;
    padding: 30px;
    text-align: left;
    pointer-events: none;
    z-index: 99;
}

.vintech-video-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 10px;
}

.vintech-video-desc {
    opacity: 0.9;
    line-height: 1.5;
}

/* VinTech How It Works */
.vintech-how-it-works {
    background: var(--vintech-white);
    padding: 100px 0;
}

.vintech-steps-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 40px;
    margin-top: 60px;
}

.vintech-step-card {
    text-align: center;
    position: relative;
    padding: 40px 30px;
    background: var(--vintech-gradient-card);
    border-radius: 24px;
    border: 1px solid var(--vintech-border);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--vintech-shadow-soft);
}

.vintech-step-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--vintech-shadow-strong);
    border-color: var(--vintech-accent);
}

.vintech-step-number {
    position: absolute;
    top: -20px;
    left: 50%;
    transform: translateX(-50%);
    width: 50px;
    height: 50px;
    background: var(--vintech-gradient-accent);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--vintech-white);
    box-shadow: var(--vintech-shadow-medium);
}

.vintech-step-icon {
    width: 80px;
    height: 80px;
    background: var(--vintech-bg-light);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 30px auto 25px;
    font-size: 2rem;
    color: var(--vintech-primary);
    transition: all 0.3s ease;
}

.vintech-step-card:hover .vintech-step-icon {
    background: var(--vintech-gradient-accent);
    color: var(--vintech-white);
    transform: scale(1.1);
}

.vintech-step-title {
    font-size: 1.3rem;
    color: var(--vintech-dark);
    margin-bottom: 15px;
    font-weight: 700;
}

.vintech-step-desc {
    color: var(--vintech-text);
    line-height: 1.6;
}

/* VinTech News & Updates */
.vintech-news {
    background: var(--vintech-bg-light);
    padding: 100px 0;
}

.vintech-news-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 50px;
    margin-top: 60px;
}

.vintech-featured-news {
    background: var(--vintech-white);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: var(--vintech-shadow-soft);
    border: 1px solid var(--vintech-border);
    transition: all 0.4s ease;
}

.vintech-featured-news:hover {
    transform: translateY(-5px);
    box-shadow: var(--vintech-shadow-strong);
}

.vintech-featured-image {
    height: 300px;
    overflow: hidden;
    position: relative;
}

.vintech-featured-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.vintech-featured-news:hover .vintech-featured-image img {
    transform: scale(1.05);
}

.vintech-news-badge {
    position: absolute;
    top: 20px;
    left: 20px;
    background: var(--vintech-gradient-accent);
    color: var(--vintech-white);
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
}

.vintech-featured-content {
    padding: 35px;
}

.vintech-featured-title {
    font-size: 1.5rem;
    color: var(--vintech-dark);
    margin-bottom: 15px;
    font-weight: 700;
    line-height: 1.3;
}

.vintech-featured-excerpt {
    color: var(--vintech-text);
    line-height: 1.7;
    margin-bottom: 25px;
}

.vintech-featured-meta {
    display: flex;
    align-items: center;
    gap: 20px;
    font-size: 0.9rem;
    color: var(--vintech-text);
    opacity: 0.8;
}

.vintech-news-sidebar {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.vintech-news-item {
    background: var(--vintech-white);
    border-radius: 16px;
    padding: 25px;
    box-shadow: var(--vintech-shadow-soft);
    border: 1px solid var(--vintech-border);
    transition: all 0.3s ease;
}

.vintech-news-item:hover {
    transform: translateX(5px);
    box-shadow: var(--vintech-shadow-medium);
}

.vintech-news-item h6 {
    color: var(--vintech-dark);
    margin-bottom: 10px;
    font-weight: 600;
    line-height: 1.4;
}

.vintech-news-item p {
    color: var(--vintech-text);
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.5;
}

.vintech-news-item .date {
    color: var(--vintech-accent);
    font-size: 0.85rem;
    font-weight: 600;
    margin-bottom: 8px;
    display: block;
}

@media (max-width: 1200px) {
    .vintech-hero-title {
        font-size: 3.5rem;
    }
    
    .vintech-section-title {
        font-size: 2.5rem;
    }
}

@media (max-width: 768px) {
    .vintech-hero {
        padding: 80px 0;
        min-height: auto;
    }
    
    .vintech-hero-title {
        font-size: 2.8rem;
    }
    
    .vintech-hero-subtitle {
        font-size: 1.2rem;
    }
    
    .vintech-hero-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .vintech-hero-stats {
        flex-direction: column;
        gap: 20px;
    }
    
    .vintech-stats-grid,
    .vintech-feature-grid,
    .vintech-content-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .vintech-section-title {
        font-size: 2.2rem;
    }
    
    .vintech-cta-title {
        font-size: 2.5rem;
    }
    
    .vintech-cta-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .vintech-stat-card,
    .vintech-feature-card {
        padding: 40px 30px;
    }
}

@media (max-width: 480px) {
    .vintech-hero-title {
        font-size: 2.2rem;
    }
    
    .vintech-section-title {
        font-size: 1.8rem;
    }
    
    .vintech-cta-title {
        font-size: 2rem;
    }
    
    .vintech-btn {
        padding: 14px 30px;
        font-size: 1rem;
    }
}

/* VinTech Scroll to Top Button */
.vintech-scroll-top {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #6fbb6b, #28a745);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 1.2rem;
    box-shadow: 0 4px 20px rgba(45, 90, 39, 0.3);
}

.vintech-scroll-top:hover {
    transform: scale(1.1) translateY(-2px);
    box-shadow: 0 6px 25px rgba(45, 90, 39, 0.4);
}

/* Enhanced CSS for loading screen */
.vintech-loading-screen {
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: linear-gradient(135deg, #2d5a27 0%, #6fbb6b 100%);
    z-index: 9999; display: flex; align-items: center; justify-content: center;
    transition: opacity 0.5s ease, visibility 0.5s ease;
}
.vintech-loading-screen.hidden {
    opacity: 0;
    visibility: hidden;
}
.vintech-loading-container { text-align: center; position: relative; z-index: 2; }
.vintech-logo-animation {
    width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 20px;
    display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;
    font-size: 2.5rem; color: white; animation: loadingPulse 2s ease-in-out infinite;
}
.vintech-loading-text { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 40px; }
.vintech-brand-loading { font-size: 2.5rem; font-weight: 800; color: white; }
.vintech-badge-loading { background: rgba(255,255,255,0.2); color: white; padding: 5px 12px; border-radius: 12px; }
.vintech-loading-progress { width: 200px; height: 4px; background: rgba(255,255,255,0.2); border-radius: 2px; margin: 0 auto 30px; overflow: hidden; }
.vintech-progress-bar { height: 100%; background: white; animation: progressLoad 3s ease-in-out infinite; }
.loading-dots span { width: 6px; height: 6px; background: white; border-radius: 50%; animation: dotBounce 1.4s ease-in-out infinite; }
.loading-particle { position: absolute; background: rgba(255,255,255,0.1); border-radius: 50%; animation: particleFloat 6s linear infinite; }
@keyframes loadingPulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
@keyframes progressLoad { 0% { width: 0%; } 100% { width: 100%; } }
@keyframes dotBounce { 0%, 80%, 100% { opacity: 0.5; } 40% { opacity: 1; } }
@keyframes particleFloat { 0%, 100% { opacity: 0.3; } 50% { opacity: 0.6; } }
</style>

<!-- VinTech Hero Section -->
<section class="vintech-hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 vintech-hero-content">
                <div class="vintech-hero-badge">
                    <i class="fas fa-school me-2"></i>Xây dựng trường học sạch
                </div>
                <h1 class="vintech-hero-title">
                    Mỗi viên gạch<br>
                    Một nụ cười trẻ thơ
                </h1>
                <p class="vintech-hero-subtitle">
                    Mục tiêu của chúng tôi là xây dựng những ngôi trường học sạch sẽ, an toàn và hiện đại,
                    giúp các em nhỏ có môi trường học tập tốt nhất, tránh khỏi những khó khăn trong việc tiếp cận giáo dục chất lượng.
                </p>
                <div class="vintech-hero-buttons">
                    <a href="charity/" class="vintech-btn-enhanced vintech-btn-primary-enhanced" data-animate="fadeInUp">
                        <i class="fas fa-school"></i>Quyên góp xây trường
                    </a>
                    <a href="shop/" class="vintech-btn-enhanced vintech-btn-outline-enhanced" data-animate="fadeInUp">
                        <i class="fas fa-shopping-cart"></i>Mua sắm ủng hộ
                    </a>
                    <button class="vintech-btn-enhanced vintech-btn-glass" data-share="facebook" data-title="XAYDUNGTUONGLAI WAG - Xây dựng trường học sạch cho trẻ em" data-animate="fadeInUp">
                        <i class="fab fa-facebook-f"></i>Chia sẻ
                    </button>
                </div>
                <!-- <div class="vintech-hero-stats" data-animate="fadeInUp">
                    <div class="vintech-stat-item">
                        <span class="vintech-stat-number" data-counter="<?= $total_donated ?>" data-duration="2000">0</span>₫
                        <span class="vintech-stat-label">Đã quyên góp xây trường</span>
                    </div>
                    <div class="vintech-stat-item">
                        <span class="vintech-stat-number" data-counter="<?= $total_participants ?>" data-duration="1500">0</span>+
                        <span class="vintech-stat-label">Người ủng hộ</span>
                    </div>
                    <div class="vintech-stat-item">
                        <span class="vintech-stat-number" data-counter="<?= $total_events ?>" data-duration="1000">0</span>
                        <span class="vintech-stat-label">Trường đã xây</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="vintech-hero-image">
                    <img src="assets/images/charity-hero.jpg" alt="XAYDUNGTUONGLAI - Xây dựng trường học sạch cho trẻ em"
                         class="img-fluid">
                </div>
            </div> -->
        </div>
    </div>
</section>

<!-- VinTech Stats Section -->
<?php if ($current_project): ?>
<section class="vintech-current-project">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-school me-2"></i>Dự án hiện tại
            </div>
            <h2 class="vintech-section-title"><?= htmlspecialchars($current_project['title']) ?></h2>
            <p class="vintech-section-subtitle">
                <?= htmlspecialchars($current_project['description']) ?>
            </p>
        </div>

        <div class="project-progress-container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="project-progress-card">
                        <div class="progress-header">
                            <div class="progress-stats">
                                <div class="stat-item">
                                    <span class="stat-number"><?= number_format($current_project['raised_amount']) ?>₫</span>
                                    <span class="stat-label">Đã quyên góp</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?= number_format($current_project['goal_amount']) ?>₫</span>
                                    <span class="stat-label">Mục tiêu</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?= number_format($progress_percentage, 1) ?>%</span>
                                    <span class="stat-label">Hoàn thành</span>
                                </div>
                            </div>
                        </div>

                        <div class="progress-bar-container">
                            <div class="progress-bar-bg">
                                <div class="progress-bar-fill" style="width: <?= $progress_percentage ?>%"></div>
                            </div>
                        </div>

                        <div class="project-location">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            <strong>Địa điểm:</strong> <?= htmlspecialchars($current_project['location']) ?>
                        </div>

                        <div class="project-actions">
                            <a href="project-detail.php?id=<?= $current_project['id'] ?>" class="btn-view-detail">
                                <i class="fas fa-eye me-2"></i>Xem chi tiết dự án
                            </a>
                            <a href="charity/donate.php?event_id=<?= $current_project['id'] ?>" class="btn-donate-now">
                                <i class="fas fa-heart me-2"></i>Quyên góp ngay
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="project-image">
                        <img src="assets/images/<?= htmlspecialchars($current_project['image_url']) ?>"
                             alt="<?= htmlspecialchars($current_project['title']) ?>"
                             class="img-fluid">
                        <div class="project-badge">
                            <i class="fas fa-school"></i>
                            <span>Dự án ưu tiên</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.vintech-current-project {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 100px 0;
    position: relative;
}

.project-progress-container {
    margin-top: 60px;
}

.project-progress-card {
    background: white;
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
}

.progress-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
    margin-bottom: 30px;
}

.stat-item {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 1.8rem;
    font-weight: bold;
    color: #2d5a27;
    margin-bottom: 5px;
}

.stat-label {
    color: #666;
    font-size: 0.9rem;
}

.progress-bar-container {
    margin: 30px 0;
}

.progress-bar-bg {
    height: 20px;
    background: #e9ecef;
    border-radius: 10px;
    overflow: hidden;
    position: relative;
}

.progress-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #2d5a27, #5a9a52);
    border-radius: 10px;
    transition: width 1s ease;
    position: relative;
}

.progress-bar-fill::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

.project-location {
    background: #f8f9fa;
    padding: 15px 20px;
    border-radius: 10px;
    margin: 20px 0;
    color: #2d5a27;
}

.project-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    flex-wrap: wrap;
}

.btn-view-detail, .btn-donate-now {
    padding: 12px 24px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
}

.btn-view-detail {
    background: #6c757d;
    color: white;
    border: 2px solid #6c757d;
}

.btn-view-detail:hover {
    background: #5a6268;
    color: white;
    transform: translateY(-2px);
}

.btn-donate-now {
    background: linear-gradient(135deg, #2d5a27, #5a9a52);
    color: white;
    border: 2px solid transparent;
}

.btn-donate-now:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(45, 90, 39, 0.3);
    color: white;
}

.project-image {
    position: relative;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.project-image img {
    width: 100%;
    height: 300px;
    object-fit: cover;
}

.project-badge {
    position: absolute;
    top: 20px;
    right: 20px;
    background: linear-gradient(135deg, #2d5a27, #5a9a52);
    color: white;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 5px;
}

@media (max-width: 768px) {
    .progress-stats {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .project-actions {
        flex-direction: column;
    }

    .btn-view-detail, .btn-donate-now {
        text-align: center;
        justify-content: center;
    }
}
</style>
<?php else: ?>
<section class="vintech-stats">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-chart-line me-2"></i>Thành tích WAG
            </div>
            <h2 class="vintech-section-title">Tác động tích cực của chúng tôi</h2>
            <p class="vintech-section-subtitle">
                Những con số thực tế cho thấy sức mạnh của cộng đồng XAYDUNGTUONGLAI trong việc tạo ra những thay đổi tích cực và bền vững cho xã hội
            </p>
        </div>

        <div class="vintech-stats-grid">
            <div class="vintech-stat-card">
                <div class="vintech-stat-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="vintech-stat-number"><?= number_format($total_donated) ?>₫</div>
                <div class="vintech-stat-label">Tổng số tiền đã quyên góp</div>
            </div>

            <div class="vintech-stat-card">
                <div class="vintech-stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="vintech-stat-number"><?= number_format($total_participants) ?></div>
                <div class="vintech-stat-label">Người đã tham gia</div>
            </div>

            <div class="vintech-stat-card">
                <div class="vintech-stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="vintech-stat-number"><?= number_format($total_events) ?></div>
                <div class="vintech-stat-label">Dự án đã hoàn thành</div>
            </div>

            <div class="vintech-stat-card">
                <div class="vintech-stat-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="vintech-stat-number"><?= number_format($total_sold) ?></div>
                <div class="vintech-stat-label">Sản phẩm đã bán</div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- VinTech About Section -->
<section class="vintech-about">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-star me-2"></i>Tại sao chọn chúng tôi
            </div>
            <h2 class="vintech-section-title">Lý do bạn nên tin tưởng XAYDUNGTUONGLAI</h2>
            <p class="vintech-section-subtitle">
                Chúng tôi mang đến giải pháp toàn diện và đáng tin cậy nhất để bạn có thể đóng góp
                cho cộng đồng một cách hiệu quả, an toàn và có ý nghĩa thực sự.
            </p>
        </div>

        <div class="vintech-feature-grid">
            <div class="vintech-feature-card">
                <div class="vintech-feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3 class="vintech-feature-title">100% Minh bạch & An toàn</h3>
                <p class="vintech-feature-text">
                    Mọi khoản đóng góp của bạn đều được theo dõi chi tiết và báo cáo công khai.
                    Bạn luôn biết chính xác tiền của mình được sử dụng như thế nào và ở đâu.
                </p>
            </div>

            <div class="vintech-feature-card">
                <div class="vintech-feature-icon">
                    <i class="fas fa-rocket"></i>
                </div>
                <h3 class="vintech-feature-title">Tác động thực sự & Nhanh chóng</h3>
                <p class="vintech-feature-text">
                    Chúng tôi tập trung vào các dự án có tác động lớn và lâu dài.
                    Mỗi đóng góp của bạn đều tạo ra sự thay đổi tích cực ngay lập tức cho cộng đồng.
                </p>
            </div>

            <div class="vintech-feature-card">
                <div class="vintech-feature-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <h3 class="vintech-feature-title">Dễ dàng & Tiện lợi</h3>
                <p class="vintech-feature-text">
                    Giao diện thân thiện, thanh toán đa dạng, và hỗ trợ 24/7.
                    Bạn có thể đóng góp mọi lúc, mọi nơi chỉ với vài cú click đơn giản.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- VinTech Gallery Section -->
<section class="vintech-gallery">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-images me-2"></i>Thư viện WAG
            </div>
            <h2 class="vintech-section-title">Khoảnh khắc ý nghĩa</h2>
            <p class="vintech-section-subtitle">
                Những hình ảnh đẹp nhất từ các hoạt động thiện nguyện và sự kiện cộng đồng XAYDUNGTUONGLAI WAG,
                ghi lại những khoảnh khắc tràn đầy yêu thương và ý nghĩa
            </p>
            <div class="text-center mt-4">
                <a href="#" class="vintech-btn-enhanced vintech-btn-outline-enhanced">
                    <i class="fas fa-newspaper me-2"></i>Xem tất cả bài viết
                </a>
            </div>
        </div>
        
        <div class="vintech-gallery-grid">
            <?php if (!empty($featured_posts)): ?>
                <?php foreach ($featured_posts as $post): ?>
                    <a href="blog/post.php?id=<?= $post['id'] ?>" class="vintech-gallery-item">
                        <img src="assets/images/<?= htmlspecialchars($post['featured_image']) ?>"
                             alt="<?= htmlspecialchars($post['title']) ?>">
                        <div class="vintech-gallery-overlay">
                            <div class="vintech-gallery-title"><?= htmlspecialchars($post['title']) ?></div>
                            <div class="vintech-gallery-desc"><?= htmlspecialchars($post['subtitle']) ?></div>
                            <div class="vintech-gallery-stats">
                                <span><i class="fas fa-eye me-1"></i><?= number_format($post['view_count']) ?> lượt xem</span>
                                <span><i class="fas fa-tag me-1"></i><?= htmlspecialchars($post['category']) ?></span>
                            </div>
                            <div class="vintech-gallery-action">
                                <i class="fas fa-arrow-right me-2"></i>Đọc chi tiết
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- No posts available -->
                <div class="vintech-gallery-item">
                    <img src="https://suckhoedoisong.qltns.mediacdn.vn/324455921873985536/2023/4/27/1-1682562848320191997005.jpg" alt="Cộng đồng Từ trái tim">
                    <div class="vintech-gallery-overlay">
                        <div class="vintech-gallery-title">Cộng đồng Từ trái tim</div>
                        <div class="vintech-gallery-desc">Kết nối hàng ngàn trái tim</div>
                        <div class="vintech-gallery-action">
                            <i class="fas fa-heart me-2"></i>Tham gia cộng đồng
                        </div>
                    </div>
                </div>
            <?php endif; ?>



            <div class="vintech-gallery-item">
                <img src="https://cdn.nhandan.vn/images/1ef398c4e2fb4bf07980a2ded785b3ef48340628fb4192b92ade59c396f7319d14cb470698294b8b33616c696af8ab377da1873c3de1f7f3a29fcf7ef821df206faf2423ca143e7244c69626c9f0b8fa36030183a123083d11515d9db693360d2928faf6d01aad577cd02d08fc00c537/489927939-1095886929240372-4825173181969612886-n-8992-1736-2049-9727.jpg" alt="Cộng đồng XAYDUNGTUONGLAI">
                <div class="vintech-gallery-overlay">
                    <div class="vintech-gallery-title">Cộng đồng XAYDUNGTUONGLAI</div>
                    <div class="vintech-gallery-desc">Kết nối hàng ngàn trái tim</div>
                    <div class="vintech-gallery-action">
                        <i class="fas fa-heart me-2"></i>Tham gia cộng đồng
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- VinTech Upcoming Events -->
<?php if (!empty($upcoming_events)): ?>
<section class="vintech-content-section" style="background: var(--vintech-white);">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-calendar-alt me-2"></i>Sự kiện sắp tới
            </div>
            <h2 class="vintech-section-title">Sự kiện thiện nguyện VinTech</h2>
            <p class="vintech-section-subtitle">
                Tham gia các hoạt động thiện nguyện được tổ chức với công nghệ hiện đại,
                kết nối với cộng đồng và tạo ra tác động tích cực cho xã hội
            </p>

            <!-- Enhanced Search and Filter -->
            <div class="vintech-search-container">
                <i class="fas fa-search vintech-search-icon"></i>
                <input type="text" class="vintech-search-input" placeholder="Tìm kiếm sự kiện..." data-search="events">
            </div>

            <div class="vintech-filter-container">
                <button class="vintech-filter-btn active" data-filter-category="all">Tất cả</button>
                <button class="vintech-filter-btn" data-filter-category="event">Sự kiện</button>
                <button class="vintech-filter-btn" data-filter-category="charity">Thiện nguyện</button>
                <button class="vintech-filter-btn" data-filter-category="community">Cộng đồng</button>
            </div>
        </div>
        
        <div class="vintech-content-grid">
            <?php foreach ($upcoming_events as $index => $event): ?>
                <div class="vintech-content-card vintech-card-modern" data-animate="fadeInUp" data-searchable="events" data-category="event">
                    <div class="vintech-content-image">
                        <img src="assets/images/<?= htmlspecialchars($event['image'] ?: 'default-event.jpg') ?>"
                             alt="<?= htmlspecialchars($event['title']) ?>" data-lightbox>
                        <div class="vintech-card-overlay">
                            <button class="vintech-btn-enhanced vintech-btn-glass" data-wishlist="event-<?= $event['id'] ?>" title="Thêm vào yêu thích">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="vintech-btn-enhanced vintech-btn-glass" data-share="facebook"
                                    data-url="<?= BASE_URL ?>/charity/event_detail.php?id=<?= $event['id'] ?>"
                                    data-title="<?= htmlspecialchars($event['title']) ?>" title="Chia sẻ">
                                <i class="fas fa-share-alt"></i>
                            </button>
                        </div>
                    </div>
                    <div class="vintech-content-body">
                        <h5 class="vintech-content-title">
                            <?= htmlspecialchars($event['title']) ?>
                        </h5>
                        <p class="vintech-content-text">
                            <?= substr(htmlspecialchars($event['description']), 0, 120) ?>...
                        </p>
                        <div class="vintech-content-meta">
                            <div class="vintech-meta-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span><?= formatDateTime($event['event_date']) ?></span>
                            </div>
                            <div class="vintech-meta-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?= htmlspecialchars($event['location'] ?? 'Địa điểm sẽ được thông báo') ?></span>
                            </div>
                            <?php if (isset($event['goal_amount']) && $event['goal_amount'] > 0): ?>
                            <div class="vintech-meta-item">
                                <i class="fas fa-target"></i>
                                <span>Mục tiêu: <?= formatCurrency($event['goal_amount']) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="vintech-card-actions">
                            <a href="charity/event_detail.php?id=<?= $event['id'] ?>" class="vintech-btn-enhanced vintech-btn-primary-enhanced">
                                <i class="fas fa-info-circle"></i>Xem chi tiết
                            </a>
                            <a href="charity/donate.php?event_id=<?= $event['id'] ?>" class="vintech-btn-enhanced vintech-btn-secondary-enhanced">
                                <i class="fas fa-donate"></i>Ủng hộ
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-5">
            <a href="charity/event_list.php" class="vintech-btn vintech-btn-primary" style="font-size: 1.1rem; padding: 16px 40px;">
                Xem tất cả sự kiện <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- VinTech Featured Products -->
<?php if (!empty($featured_products)): ?>
<section class="vintech-content-section" style="background: var(--vintech-bg-light);">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-shopping-bag me-2"></i>Sản phẩm VinTech
            </div>
            <h2 class="vintech-section-title">Sản phẩm ủng hộ công nghệ</h2>
            <p class="vintech-section-subtitle">
                Mua sắm các sản phẩm công nghệ có ý nghĩa, được phát triển với tinh thần VinTech.
                Một phần lợi nhuận sẽ được dành để ủng hộ các dự án thiện nguyện và phát triển công nghệ
            </p>

            <!-- Enhanced Search and Filter -->
            <div class="vintech-search-container">
                <i class="fas fa-search vintech-search-icon"></i>
                <input type="text" class="vintech-search-input" placeholder="Tìm kiếm sản phẩm..." data-search="products">
            </div>

            <div class="vintech-filter-container">
                <button class="vintech-filter-btn active" data-filter-category="all">Tất cả</button>
                <button class="vintech-filter-btn" data-filter-category="product">Sản phẩm</button>
                <button class="vintech-filter-btn" data-filter-category="tech">Công nghệ</button>
                <button class="vintech-filter-btn" data-filter-category="eco">Thân thiện môi trường</button>
            </div>
        </div>
        
        <div class="vintech-content-grid">
            <?php foreach ($featured_products as $index => $product): ?>
                <div class="vintech-content-card vintech-card-modern" data-animate="fadeInUp" data-searchable="products" data-category="product">
                    <div class="vintech-content-image">
                        <img src="assets/images/<?= htmlspecialchars($product['image'] ?: 'default-product.jpg') ?>"
                             alt="<?= htmlspecialchars($product['name']) ?>" data-lightbox>
                        <div class="vintech-card-overlay">
                            <button class="vintech-btn-enhanced vintech-btn-glass" data-wishlist="product-<?= $product['id'] ?>" title="Thêm vào yêu thích">
                                <i class="far fa-heart"></i>
                            </button>
                            <button class="vintech-btn-enhanced vintech-btn-glass" data-share="facebook"
                                    data-url="<?= BASE_URL ?>/shop/product_detail.php?id=<?= $product['id'] ?>"
                                    data-title="<?= htmlspecialchars($product['name']) ?>" title="Chia sẻ">
                                <i class="fas fa-share-alt"></i>
                            </button>
                        </div>
                        <?php if ($product['stock'] <= 5): ?>
                        <div class="vintech-badge vintech-badge-warning">Sắp hết hàng</div>
                        <?php endif; ?>
                    </div>
                    <div class="vintech-content-body">
                        <h5 class="vintech-content-title">
                            <?= htmlspecialchars($product['name']) ?>
                        </h5>
                        <p class="vintech-content-text">
                            <?= substr(htmlspecialchars($product['description']), 0, 100) ?>...
                        </p>
                        <div class="vintech-content-meta">
                            <div class="vintech-meta-item">
                                <i class="fas fa-tag"></i>
                                <span style="color: var(--vintech-primary); font-weight: 700; font-size: 1.2rem;">
                                    <?= formatCurrency($product['price']) ?>
                                </span>
                            </div>
                            <div class="vintech-meta-item">
                                <i class="fas fa-box"></i>
                                <span>Còn <strong><?= $product['stock'] ?></strong> sản phẩm</span>
                            </div>
                            <div class="vintech-meta-item">
                                <i class="fas fa-star"></i>
                                <span>⭐⭐⭐⭐⭐ (4.8/5)</span>
                            </div>
                        </div>
                        <div class="vintech-card-actions">
                            <a href="shop/product_detail.php?id=<?= $product['id'] ?>" class="vintech-btn-enhanced vintech-btn-outline-enhanced">
                                <i class="fas fa-eye"></i>Xem chi tiết
                            </a>
                            <button class="vintech-btn-enhanced vintech-btn-primary-enhanced add-to-cart-btn"
                                    data-product-id="<?= $product['id'] ?>" data-product-name="<?= htmlspecialchars($product['name']) ?>">
                                <i class="fas fa-shopping-cart"></i>Mua ngay
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-5">
            <a href="shop/product_list.php" class="vintech-btn vintech-btn-primary" style="font-size: 1.1rem; padding: 16px 40px;">
                Xem tất cả sản phẩm <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- VinTech Call to Action -->
<section class="vintech-cta">
    <div class="container">
        <div class="vintech-cta-content">
            <h2 class="vintech-cta-title">Cùng nhau tạo nên tương lai WAG</h2>
            <p class="vintech-cta-subtitle">
                Mỗi đóng góp của bạn, dù nhỏ hay lớn, đều có ý nghĩa to lớn với những người cần được giúp đỡ.
                Hãy tham gia cùng cộng đồng XAYDUNGTUONGLAI WAG ngay hôm nay và cùng nhau xây dựng một xã hội tốt đẹp hơn!
            </p>
            <div class="vintech-cta-buttons">
                <a href="charity/donate.php" class="vintech-btn vintech-btn-outline" style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px);">
                    <i class="fas fa-donate"></i>Quyên góp ngay
                </a>
                <a href="charity/event_list.php" class="vintech-btn vintech-btn-outline" style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px);">
                    <i class="fas fa-calendar-plus"></i>Đăng ký tình nguyện
                </a>
            </div>
        </div>
    </div>
</section>



<!-- VinTech Testimonials -->
<section class="vintech-testimonials">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-quote-left me-2"></i>Lời chứng thực
            </div>
            <h2 class="vintech-section-title">Người dùng nói gì về XAYDUNGTUONGLAI</h2>
            <p class="vintech-section-subtitle">
                Những chia sẻ chân thật từ cộng đồng người dùng XAYDUNGTUONGLAI WAG về trải nghiệm 
                và tác động tích cực mà nền tảng mang lại
            </p>
        </div>
        
        <div class="vintech-testimonials-grid">
            <div class="vintech-testimonial-card">
                <div class="vintech-testimonial-quote">
                    <i class="fas fa-quote-left"></i>
                </div>
                <p class="vintech-testimonial-text">
                    "XAYDUNGTUONGLAI WAG đã giúp tôi dễ dàng tham gia các hoạt động thiện nguyện. 
                    Giao diện thân thiện, minh bạch và tôi có thể theo dõi được cách sử dụng tiền quyên góp. 
                    Thật sự là một nền tảng tuyệt vời!"
                </p>
                <div class="vintech-testimonial-author">
                    <div class="vintech-testimonial-avatar">N</div>
                    <div class="vintech-testimonial-info">
                        <h5>Nguyễn Thị Mai</h5>
                        <small>Nhân viên văn phòng, Hà Nội</small>
                        <div class="vintech-testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="vintech-testimonial-card">
                <div class="vintech-testimonial-quote">
                    <i class="fas fa-quote-left"></i>
                </div>
                <p class="vintech-testimonial-text">
                    "Tôi đã mua nhiều sản phẩm công nghệ trên XAYDUNGTUONGLAI và rất hài lòng về chất lượng. 
                    Biết rằng một phần tiền mua hàng được dùng cho thiện nguyện khiến tôi cảm thấy 
                    mua sắm thật ý nghĩa."
                </p>
                <div class="vintech-testimonial-author">
                    <div class="vintech-testimonial-avatar">T</div>
                    <div class="vintech-testimonial-info">
                        <h5>Trần Văn Hưng</h5>
                        <small>Kỹ sư IT, TP.HCM</small>
                        <div class="vintech-testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="vintech-testimonial-card">
                <div class="vintech-testimonial-quote">
                    <i class="fas fa-quote-left"></i>
                </div>
                <p class="vintech-testimonial-text">
                    "Là một sinh viên, tôi không có nhiều tiền để quyên góp, nhưng XAYDUNGTUONGLAI cho phép 
                    tôi đóng góp bằng thời gian và sức lực. Tôi đã tham gia nhiều sự kiện 
                    tình nguyện và gặp được những người bạn tuyệt vời."
                </p>
                <div class="vintech-testimonial-author">
                    <div class="vintech-testimonial-avatar">L</div>
                    <div class="vintech-testimonial-info">
                        <h5>Lê Thị Hương</h5>
                        <small>Sinh viên ĐH Bách Khoa</small>
                        <div class="vintech-testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- VinTech Impact Stories -->
<section class="vintech-impact">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-heart me-2"></i>Câu chuyện tác động
            </div>
            <h2 class="vintech-section-title">Tác động thực sự từ VinTech</h2>
            <p class="vintech-section-subtitle">
                Những câu chuyện cảm động về sự thay đổi tích cực mà XAYDUNGTUONGLAI WAG đã mang lại 
                cho cộng đồng và xã hội qua các dự án thiện nguyện
            </p>
        </div>
        
        <div class="vintech-impact-grid">
            <div class="vintech-impact-story">
                <div class="vintech-impact-image">
                    <img src="https://www.applepie.edu.vn/wp-content/uploads/2020/09/5-1-1024x683.jpg" alt="Dự án giáo dục vùng cao">
                    <div class="vintech-impact-badge">Giáo dục</div>
                </div>
                <div class="vintech-impact-content">
                    <h4>Dự án "Máy tính cho em"</h4>
                    <p>
                        Thông qua nền tảng XAYDUNGTUONGLAI WAG, chúng tôi đã kêu gọi được sự ủng hộ từ cộng đồng 
                        để trao tặng 50 bộ máy tính cho học sinh vùng cao Sapa. Các em giờ đây có thể 
                        tiếp cận với công nghệ và kiến thức hiện đại, mở ra tương lai tươi sáng hơn.
                    </p>
                    <div class="vintech-impact-meta">
                        <div class="vintech-impact-stat">
                            <span class="vintech-impact-stat-number">50</span>
                            <span class="vintech-impact-stat-label">Máy tính</span>
                        </div>
                        <div class="vintech-impact-stat">
                            <span class="vintech-impact-stat-number">120</span>
                            <span class="vintech-impact-stat-label">Học sinh</span>
                        </div>
                        <div class="vintech-impact-stat">
                            <span class="vintech-impact-stat-number">5</span>
                            <span class="vintech-impact-stat-label">Trường học</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="vintech-impact-story">
                <div class="vintech-impact-image">
                    <img src="https://phucloiagape.com/wp-content/uploads/2021/06/COVER-1024x704.jpg" alt="Dự án y tế cộng đồng">
                    <div class="vintech-impact-badge">Y tế</div>
                </div>
                <div class="vintech-impact-content">
                    <h4>Chương trình "Sức khỏe cho mọi nhà"</h4>
                    <p>
                        Sử dụng công nghệ IoT và AI, chúng tôi đã triển khai hệ thống giám sát sức khỏe 
                        tại 10 xã vùng sâu vùng xa. Người dân có thể kiểm tra sức khỏe cơ bản và 
                        nhận tư vấn y tế từ xa thông qua ứng dụng XAYDUNGTUONGLAI WAG.
                    </p>
                    <div class="vintech-impact-meta">
                        <div class="vintech-impact-stat">
                            <span class="vintech-impact-stat-number">2,500</span>
                            <span class="vintech-impact-stat-label">Người dân</span>
                        </div>
                        <div class="vintech-impact-stat">
                            <span class="vintech-impact-stat-number">10</span>
                            <span class="vintech-impact-stat-label">Trạm y tế</span>
                        </div>
                        <div class="vintech-impact-stat">
                            <span class="vintech-impact-stat-number">95%</span>
                            <span class="vintech-impact-stat-label">Hài lòng</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- VinTech Partners -->
<section class="vintech-partners">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-handshake me-2"></i>Đối tác của chúng tôi
            </div>
            <h2 class="vintech-section-title">Những người đồng hành cùng VinTech</h2>
            <p class="vintech-section-subtitle">
                Sự hợp tác và đồng hành của các tổ chức, doanh nghiệp và cá nhân là nguồn động lực lớn 
                giúp XAYDUNGTUONGLAI WAG ngày càng phát triển và lan tỏa tác động tích cực đến cộng đồng
            </p>
        </div>
        
        <div class="vintech-partners-grid">
            <div class="vintech-partner-logo">
                <img src="https://i.pinimg.com/originals/dc/26/9d/dc269d1af23055284244bbbeec951ddb.jpg" alt="Đối tác 1">
            </div>
            
            <div class="vintech-partner-logo">
                <img src="https://congnghieptieudung.vn/Content/images/tin%20t%E1%BB%A9c/%C4%90%E1%BB%8Ba%20ph%C6%B0%C6%A1ng/16003223_1213691522083960_4042672923302424238_n(1).jpg" alt="Đối tác 2">
            </div>
            
            <div class="vintech-partner-logo">
                <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQIxf9x1SVJm-wo-1Q3sIqxaYHPQ5jPZpyWbA&s" alt="Đối tác 3">
            </div>
            
            <div class="vintech-partner-logo">
                <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQwGrTeEf4XTLL-xMleWygLcGdaJSJ33dAX3w&s" alt="Đối tác 4">
            </div>
            
            <div class="vintech-partner-logo">
                <img src="https://i.pinimg.com/736x/81/96/29/819629a26aa2830a1b6fed67d8249036.jpg" alt="Đối tác 5">
            </div>
        </div>
    </div>
</section>

<!-- VinTech Interactive Stats -->
<section class="vintech-interactive-stats">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="vintech-section-title text-white">Thống kê thời gian thực</h2>
            <p class="vintech-section-subtitle text-white opacity-75">
                Cập nhật liên tục các số liệu hoạt động của XAYDUNGTUONGLAI WAG
            </p>
        </div>
        
        <div class="vintech-interactive-grid">
            <div class="vintech-interactive-item">
                <div class="vintech-interactive-icon">
                    <i class="fas fa-users"></i>
                </div>
                <span class="vintech-interactive-number" data-counter="15420">0</span>
                <div class="vintech-interactive-label">Thành viên cộng đồng</div>
            </div>
            
            <div class="vintech-interactive-item">
                <div class="vintech-interactive-icon">
                    <i class="fas fa-hand-holding-heart"></i>
                </div>
                <span class="vintech-interactive-number" data-counter="1250">0</span>
                <div class="vintech-interactive-label">Dự án đã thực hiện</div>
            </div>
            
            <div class="vintech-interactive-item">
                <div class="vintech-interactive-icon">
                    <i class="fas fa-globe-asia"></i>
                </div>
                <span class="vintech-interactive-number" data-counter="63">0</span>
                <div class="vintech-interactive-label">Tỉnh thành phủ sóng</div>
            </div>
            
            <div class="vintech-interactive-item">
                <div class="vintech-interactive-icon">
                    <i class="fas fa-award"></i>
                </div>
                <span class="vintech-interactive-number" data-counter="28">0</span>
                <div class="vintech-interactive-label">Giải thưởng nhận được</div>
            </div>
        </div>
    </div>
</section>

<!-- VinTech Video Section -->
<section class="vintech-video">
    <div class="container">
        <div class="vintech-video-container">
            <div class="text-center mb-5">
                <h2 class="vintech-section-title text-white">Khám phá XAYDUNGTUONGLAI WAG</h2>
                <p class="vintech-section-subtitle text-white opacity-75">
                    Xem video giới thiệu để hiểu rõ hơn về cách XAYDUNGTUONGLAI hoạt động và tác động tích cực đến cộng đồng
                </p>
            </div>
            
            <div class="vintech-video-wrapper">
                <iframe
                    id="youtube-video"
                    width="100%"
                    height="450"
                    src="https://www.youtube.com/embed/yLJMvQXbKeE?enablejsapi=1&autoplay=0&mute=1&controls=1&rel=0&loop=1&playlist=yLJMvQXbKeE"
                    frameborder="0"
                    allow="autoplay; encrypted-media"
                    allowfullscreen
                    style="border-radius: 20px;">
                </iframe>
            </div>



        </div>
    </div>
</section>

<!-- VinTech How It Works -->
<section class="vintech-how-it-works">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-cogs me-2"></i>Cách thức hoạt động
            </div>
            <h2 class="vintech-section-title">Làm thế nào để tham gia?</h2>
            <p class="vintech-section-subtitle">
                Chỉ với 4 bước đơn giản, bạn có thể tham gia vào cộng đồng XAYDUNGTUONGLAI WAG 
                và bắt đầu tạo ra những tác động tích cực cho xã hội
            </p>
        </div>
        
        <div class="vintech-steps-grid">
            <div class="vintech-step-card">
                <div class="vintech-step-number">1</div>
                <div class="vintech-step-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h4 class="vintech-step-title">Đăng ký tài khoản</h4>
                <p class="vintech-step-desc">
                    Tạo tài khoản miễn phí trên nền tảng XAYDUNGTUONGLAI WAG để trở thành thành viên cộng đồng
                </p>
            </div>
            
            <div class="vintech-step-card">
                <div class="vintech-step-number">2</div>
                <div class="vintech-step-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h4 class="vintech-step-title">Khám phá hoạt động</h4>
                <p class="vintech-step-desc">
                    Tìm hiểu các dự án thiện nguyện, sự kiện cộng đồng hoặc sản phẩm có ý nghĩa phù hợp với bạn
                </p>
            </div>
            
            <div class="vintech-step-card">
                <div class="vintech-step-number">3</div>
                <div class="vintech-step-icon">
                    <i class="fas fa-hands-helping"></i>
                </div>
                <h4 class="vintech-step-title">Tham gia đóng góp</h4>
                <p class="vintech-step-desc">
                    Quyên góp tiền, tham gia sự kiện tình nguyện hoặc mua sắm sản phẩm để ủng hộ các dự án
                </p>
            </div>
            
            <div class="vintech-step-card">
                <div class="vintech-step-number">4</div>
                <div class="vintech-step-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h4 class="vintech-step-title">Theo dõi tác động</h4>
                <p class="vintech-step-desc">
                    Xem báo cáo minh bạch về cách sử dụng đóng góp và tác động tích cực đã tạo ra cho cộng đồng
                </p>
            </div>
        </div>
    </div>
</section>

<!-- VinTech News & Updates -->
<section class="vintech-news">
    <div class="container">
        <div class="vintech-section-header">
            <div class="vintech-section-badge">
                <i class="fas fa-newspaper me-2"></i>Tin tức & Cập nhật
            </div>
            <h2 class="vintech-section-title">Tin tức mới nhất</h2>
            <p class="vintech-section-subtitle">
                Cập nhật những thông tin mới nhất về các hoạt động, dự án và thành tựu 
                của cộng đồng XAYDUNGTUONGLAI WAG
            </p>
        </div>
        
        <div class="vintech-news-grid">
            <div class="vintech-featured-news">
                <div class="vintech-featured-image">
                    <img src="https://vcdn1-sohoa.vnecdn.net/2025/01/10/Screenshot-2025-01-10-at-15-53-4502-9916-1736499614.png?w=460&h=0&q=100&dpr=2&fit=crop&s=qK03ywQYgnuEF8NcJu-YBA" alt="Tin tức nổi bật">
                    <div class="vintech-news-badge">Tin nổi bật</div>
                </div>
                <div class="vintech-featured-content">
                    <h3 class="vintech-featured-title">
                        XAYDUNGTUONGLAI WAG nhận giải thưởng "Nền tảng Thiện nguyện Xuất sắc 2025"
                    </h3>
                    <p class="vintech-featured-excerpt">
                        Tại lễ trao giải Công nghệ Vì Cộng đồng 2025, XAYDUNGTUONGLAI WAG đã vinh dự nhận giải thưởng 
                        "Nền tảng Thiện nguyện Xuất sắc" nhờ những đóng góp tích cực trong việc kết nối cộng đồng 
                        và tạo ra tác động xã hội bền vững thông qua công nghệ.
                    </p>
                    <div class="vintech-featured-meta">
                        <span><i class="fas fa-calendar-alt me-2"></i>5 tháng 6, 2025</span>
                        <span><i class="fas fa-user me-2"></i>Ban biên tập XAYDUNGTUONGLAI</span>
                        <span><i class="fas fa-eye me-2"></i>2,340 lượt xem</span>
                    </div>
                </div>
            </div>
            
            <div class="vintech-news-sidebar">
                <div class="vintech-news-item">
                    <span class="date">3 tháng 6, 2025</span>
                    <h6>Cập nhật tính năng thanh toán VNPay mới</h6>
                    <p>
                        XAYDUNGTUONGLAI WAG đã tích hợp thành công hệ thống thanh toán VNPay, 
                        giúp người dùng có thêm lựa chọn thanh toán an toàn và tiện lợi.
                    </p>
                </div>
                
                <div class="vintech-news-item">
                    <span class="date">1 tháng 6, 2025</span>
                    <h6>Chương trình "Tết ấm cho em" đạt mục tiêu</h6>
                    <p>
                        Với sự ủng hộ của cộng đồng, chúng tôi đã trao tặng thành công 
                        500 phần quà Tết cho trẻ em vùng cao, mang lại niềm vui và hy vọng.
                    </p>
                </div>
                
                <div class="vintech-news-item">
                    <span class="date">28 tháng 5, 2025</span>
                    <h6>Mở rộng hệ thống đối tác công nghệ</h6>
                    <p>
                        XAYDUNGTUONGLAI WAG ký kết hợp tác với 5 doanh nghiệp công nghệ lớn 
                        để mở rộng mạng lưới và nâng cao chất lượng dịch vụ.
                    </p>
                </div>
                
                <div class="vintech-news-item">
                    <span class="date">25 tháng 5, 2025</span>
                    <h6>Ra mắt ứng dụng XAYDUNGTUONGLAI Mobile</h6>
                    <p>
                        Ứng dụng di động XAYDUNGTUONGLAI WAG chính thức có mặt trên App Store 
                        và Google Play, giúp người dùng tham gia thiện nguyện mọi lúc mọi nơi.
                    </p>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-5">
            <a href="blog/" class="vintech-btn vintech-btn-primary" style="font-size: 1.1rem; padding: 16px 40px;">
                Xem tất cả tin tức <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
<?php require_once 'includes/footer.php'; ?>
</section>

<!-- VinTech JavaScript for Interactive Features -->
<script>
// YouTube API auto-play on scroll
function initYouTubeAutoPlay() {
    const videoFrame = document.getElementById('youtube-video');
    let hasPlayed = false;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !hasPlayed) {
                hasPlayed = true;
                console.log('Video in view - starting autoplay');

                // Change src to include autoplay=1 when in view
                const currentSrc = videoFrame.src;
                const newSrc = currentSrc.replace('autoplay=0', 'autoplay=1');
                videoFrame.src = newSrc;
            }
        });
    }, {
        threshold: 0.5 // Trigger when 50% of video is visible
    });

    if (videoFrame) {
        observer.observe(videoFrame);
        console.log('YouTube autoplay observer attached');
    }
}

// Counter Animation for Interactive Stats
function animateCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.classList.contains('counted')) {
                const counter = entry.target;
                const target = parseInt(counter.getAttribute('data-counter'));
                let current = 0;
                const increment = target / 100;
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                        counter.classList.add('counted');
                    }
                    counter.textContent = Math.floor(current).toLocaleString();
                }, 20);
            }
        });
    }, observerOptions);
    
    counters.forEach(counter => observer.observe(counter));
}



// Smooth scrolling for hero buttons
function initSmoothScrolling() {
    const scrollButtons = document.querySelectorAll('a[href^="#"]');
    
    scrollButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href === '#' || href === '') return;
            
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Parallax effect for hero section
function initParallaxEffect() {
    const hero = document.querySelector('.vintech-hero');
    if (!hero) return;
    
    window.addEventListener('scroll', () => {
        const scrolled = window.pageYOffset;
        const parallax = scrolled * 0.5;
        
        if (scrolled < window.innerHeight) {
            hero.style.transform = `translateY(${parallax}px)`;
        }
    });
}





// Enhanced scroll animations
function initScrollAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
            }
        });
    }, observerOptions);
    
    // Observe elements for animation
    const animatedElements = document.querySelectorAll(`
        .vintech-stat-card,
        .vintech-feature-card,
        .vintech-content-card,
        .vintech-testimonial-card,
        .vintech-gallery-item,
        .vintech-impact-story,
        .vintech-step-card,
        .vintech-news-item,
        .vintech-partner-logo
    `);
    
    animatedElements.forEach(el => observer.observe(el));
}

// Interactive hover effects for stats
function initInteractiveStats() {
    const statCards = document.querySelectorAll('.vintech-stat-card');
    
    statCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            const icon = this.querySelector('.vintech-stat-icon');
            icon.style.transform = 'scale(1.1) rotateY(10deg)';
        });
        
        card.addEventListener('mouseleave', function() {
            const icon = this.querySelector('.vintech-stat-icon');
            icon.style.transform = 'scale(1) rotateY(0deg)';
        });
    });
}

// Progress bar animation for impact stats
function initProgressBars() {
    const impactStats = document.querySelectorAll('.vintech-impact-stat-number');
    
    const observerOptions = {
        threshold: 0.5
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.classList.contains('animated')) {
                const stat = entry.target;
                const originalText = stat.textContent;
                let progress = 0;
                const duration = 2000; // 2 seconds
                const increment = 100 / (duration / 16); // 60fps
                
                const animate = () => {
                    progress += increment;
                    if (progress <= 100) {
                        stat.style.background = `linear-gradient(90deg, var(--vintech-accent) ${progress}%, transparent ${progress}%)`;
                        stat.style.webkitBackgroundClip = 'text';
                        stat.style.webkitTextFillColor = 'transparent';
                        stat.style.backgroundClip = 'text';
                        requestAnimationFrame(animate);
                    } else {
                        stat.style.background = '';
                        stat.style.webkitBackgroundClip = '';
                        stat.style.webkitTextFillColor = '';
                        stat.style.backgroundClip = '';
                        stat.classList.add('animated');
                    }
                };
                
                animate();
            }
        });
    }, observerOptions);
    
    impactStats.forEach(stat => observer.observe(stat));
}

// News ticker effect
function initNewsTicker() {
    const newsItems = document.querySelectorAll('.vintech-news-item');
    
    newsItems.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.1}s`;
        
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(10px) scale(1.02)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0) scale(1)';
        });
    });
}

// Initialize all features when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    animateCounters();
    initSmoothScrolling();
    initParallaxEffect();
    initScrollAnimations();
    initInteractiveStats();
    initProgressBars();
    initNewsTicker();
    initYouTubeAutoPlay(); // Add YouTube auto-play functionality

    // Add loading animation
    document.body.classList.add('loaded');
});

// Add CSS for loading animation
const loadingStyles = `
    body {
        opacity: 0;
        transition: opacity 0.5s ease;
    }
    
    body.loaded {
        opacity: 1;
    }
    
    .vintech-content-card,
    .vintech-testimonial-card,
    .vintech-gallery-item {
        transform: translateY(30px);
        opacity: 0;
        animation: slideInUp 0.6s ease forwards;
    }
    
    .vintech-content-card:nth-child(2) { animation-delay: 0.1s; }
    .vintech-content-card:nth-child(3) { animation-delay: 0.2s; }
    .vintech-testimonial-card:nth-child(2) { animation-delay: 0.1s; }
    .vintech-testimonial-card:nth-child(3) { animation-delay: 0.2s; }
    .vintech-gallery-item:nth-child(2) { animation-delay: 0.1s; }
    .vintech-gallery-item:nth-child(3) { animation-delay: 0.2s; }
    .vintech-gallery-item:nth-child(4) { animation-delay: 0.3s; }
    .vintech-gallery-item:nth-child(5) { animation-delay: 0.4s; }
    .vintech-gallery-item:nth-child(6) { animation-delay: 0.5s; }
    
    @keyframes slideInUp {
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
`;

const animationStyleSheet = document.createElement('style');
animationStyleSheet.textContent = loadingStyles;
document.head.appendChild(animationStyleSheet);


