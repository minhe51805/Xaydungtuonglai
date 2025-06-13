<?php
require_once 'includes/config.php';

// Get blog ID from URL
$blog_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$blog_id) {
    header('Location: index.php');
    exit;
}

try {
    // Get blog post from database
    $stmt = $pdo->prepare("
        SELECT * FROM blog_posts
        WHERE id = ? AND status = 'published'
    ");
    $stmt->execute([$blog_id]);
    $blog = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$blog) {
        header('Location: index.php');
        exit;
    }

    // Increase view count
    $update_stmt = $pdo->prepare("UPDATE blog_posts SET view_count = view_count + 1 WHERE id = ?");
    $update_stmt->execute([$blog_id]);

    // Format the blog data
    $blog['image'] = $blog['featured_image'];
    $blog['date'] = $blog['published_at'];
    $blog['stats'] = [
        'beneficiaries' => $blog['beneficiaries'],
        'locations' => $blog['locations'],
        'budget' => $blog['budget'],
        'donors' => $blog['donors']
    ];

} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}
$page_title = $blog['title'] . " - CONVOI VinTech";
include 'includes/header.php';
?>

<style>
/* Modern Blog Styling */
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

.blog-hero {
    background: linear-gradient(135deg, var(--blog-primary) 0%, var(--blog-secondary) 50%, var(--blog-accent) 100%);
    padding: 140px 0 100px;
    color: white;
    position: relative;
    overflow: hidden;
    min-height: 70vh;
    display: flex;
    align-items: center;
}

.blog-hero::before {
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

.blog-hero-content {
    position: relative;
    z-index: 2;
    text-align: center;
    max-width: 900px;
    margin: 0 auto;
}

.blog-category {
    display: inline-flex;
    align-items: center;
    background: rgba(255,255,255,0.15);
    padding: 12px 24px;
    border-radius: 30px;
    font-size: 0.95rem;
    font-weight: 600;
    margin-bottom: 30px;
    backdrop-filter: blur(15px);
    border: 1px solid rgba(255,255,255,0.2);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
}

.blog-category:hover {
    background: rgba(255,255,255,0.25);
    transform: translateY(-2px);
}

.blog-title {
    font-size: 4rem;
    font-weight: 900;
    margin-bottom: 25px;
    line-height: 1.1;
    background: linear-gradient(135deg, #ffffff 0%, #f0f8f0 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.blog-subtitle {
    font-size: 1.5rem;
    opacity: 0.95;
    margin-bottom: 40px;
    line-height: 1.6;
    font-weight: 300;
}

.blog-meta {
    display: flex;
    justify-content: center;
    gap: 40px;
    font-size: 1rem;
    opacity: 0.9;
    flex-wrap: wrap;
}

.blog-meta > div {
    display: flex;
    align-items: center;
    background: rgba(255,255,255,0.1);
    padding: 8px 16px;
    border-radius: 20px;
    backdrop-filter: blur(10px);
}

.blog-content {
    background: var(--blog-white);
    margin-top: -80px;
    position: relative;
    z-index: 3;
    border-radius: 40px 40px 0 0;
    padding: 80px 0 60px;
    box-shadow: var(--blog-shadow);
}

.blog-article {
    max-width: 900px;
    margin: 0 auto;
    padding: 0 40px;
}

.blog-article h2 {
    color: var(--blog-primary);
    font-size: 2.5rem;
    font-weight: 800;
    margin: 60px 0 30px;
    padding-bottom: 20px;
    border-bottom: 4px solid var(--blog-accent);
    position: relative;
    text-align: center;
}

.blog-article h2::after {
    content: '';
    position: absolute;
    bottom: -4px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 4px;
    background: var(--blog-primary);
    border-radius: 2px;
}

.blog-article p {
    font-size: 1.2rem;
    line-height: 1.9;
    margin-bottom: 25px;
    color: var(--blog-text);
    text-align: justify;
    font-weight: 400;
}

.blog-excerpt {
    font-size: 1.3rem;
    font-weight: 500;
    color: var(--blog-text-light);
    border-left: 4px solid var(--blog-accent);
    padding: 25px;
    margin-bottom: 40px;
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    border-radius: 15px;
    line-height: 1.8;
}

.blog-main-content h2 {
    color: var(--blog-primary);
    font-size: 2.5rem;
    font-weight: 800;
    margin: 60px 0 30px;
    padding-bottom: 20px;
    border-bottom: 4px solid var(--blog-accent);
    position: relative;
    text-align: center;
}

.blog-main-content h2::after {
    content: '';
    position: absolute;
    bottom: -4px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 4px;
    background: var(--blog-primary);
    border-radius: 2px;
}

.blog-main-content p {
    font-size: 1.2rem;
    line-height: 1.9;
    margin-bottom: 25px;
    color: var(--blog-text);
    text-align: justify;
    font-weight: 400;
}

.blog-main-content ul {
    margin: 30px 0;
    padding: 30px;
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    border-radius: 20px;
    border-left: 5px solid var(--blog-accent);
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.blog-main-content li {
    list-style: none;
    padding: 15px 0 15px 40px;
    position: relative;
    font-size: 1.15rem;
    line-height: 1.7;
    color: var(--blog-text);
    border-bottom: 1px solid #eee;
}

.blog-main-content li:last-child {
    border-bottom: none;
}

.blog-main-content li::before {
    content: '✓';
    position: absolute;
    left: 0;
    top: 15px;
    color: var(--blog-accent);
    font-weight: bold;
    font-size: 1.3rem;
    width: 25px;
    height: 25px;
    background: rgba(111, 187, 107, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.blog-main-content .blog-content-image {
    max-width: 100%;
    border-radius: 25px;
    box-shadow: var(--blog-shadow-hover);
    transition: all 0.4s ease;
    border: 8px solid white;
    margin: 50px auto;
    display: block;
}

.blog-main-content .blog-content-image:hover {
    transform: scale(1.02);
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
}

.blog-main-content blockquote {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    border: none;
    padding: 40px;
    margin: 50px 0;
    border-radius: 25px;
    font-style: italic;
    font-size: 1.4rem;
    line-height: 1.8;
    position: relative;
    box-shadow: var(--blog-shadow);
    border-left: 6px solid var(--blog-accent);
}

.blog-main-content blockquote::before {
    content: '"';
    position: absolute;
    top: -10px;
    left: 30px;
    font-size: 4rem;
    color: var(--blog-accent);
    font-family: serif;
    opacity: 0.3;
}

.blog-main-content blockquote cite {
    display: block;
    margin-top: 25px;
    font-weight: 700;
    color: var(--blog-primary);
    font-style: normal;
    font-size: 1.1rem;
    text-align: right;
    border-top: 2px solid #eee;
    padding-top: 20px;
}

.blog-article ul {
    margin: 30px 0;
    padding: 30px;
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    border-radius: 20px;
    border-left: 5px solid var(--blog-accent);
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.blog-article li {
    list-style: none;
    padding: 15px 0 15px 40px;
    position: relative;
    font-size: 1.15rem;
    line-height: 1.7;
    color: var(--blog-text);
    border-bottom: 1px solid #eee;
}

.blog-article li:last-child {
    border-bottom: none;
}

.blog-article li::before {
    content: '✓';
    position: absolute;
    left: 0;
    top: 15px;
    color: var(--blog-accent);
    font-weight: bold;
    font-size: 1.3rem;
    width: 25px;
    height: 25px;
    background: rgba(111, 187, 107, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.blog-image {
    margin: 50px 0;
    text-align: center;
    position: relative;
}

.blog-image img {
    max-width: 100%;
    border-radius: 25px;
    box-shadow: var(--blog-shadow-hover);
    transition: all 0.4s ease;
    border: 8px solid white;
}

.blog-image img:hover {
    transform: scale(1.02);
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
}

.blog-image-caption {
    font-style: italic;
    color: var(--blog-text-light);
    margin-top: 20px;
    font-size: 1rem;
    background: white;
    padding: 15px 25px;
    border-radius: 20px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    display: inline-block;
    border-left: 4px solid var(--blog-accent);
}

.blog-quote {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    border: none;
    padding: 40px;
    margin: 50px 0;
    border-radius: 25px;
    font-style: italic;
    font-size: 1.4rem;
    line-height: 1.8;
    position: relative;
    box-shadow: var(--blog-shadow);
    border-left: 6px solid var(--blog-accent);
}

.blog-quote::before {
    content: '"';
    position: absolute;
    top: -10px;
    left: 30px;
    font-size: 4rem;
    color: var(--blog-accent);
    font-family: serif;
    opacity: 0.3;
}

.blog-quote-author {
    margin-top: 25px;
    font-weight: 700;
    color: var(--blog-primary);
    font-style: normal;
    font-size: 1.1rem;
    text-align: right;
    border-top: 2px solid #eee;
    padding-top: 20px;
}

.blog-stats {
    background: linear-gradient(135deg, var(--blog-primary) 0%, var(--blog-secondary) 100%);
    padding: 60px 40px;
    border-radius: 30px;
    margin: 60px 0;
    position: relative;
    overflow: hidden;
    color: white;
}

.blog-stats::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background:
        radial-gradient(circle at 20% 20%, rgba(255,255,255,0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(255,255,255,0.05) 0%, transparent 50%);
    z-index: 1;
}

.blog-stats h3 {
    position: relative;
    z-index: 2;
    text-align: center;
    margin-bottom: 40px;
    color: white;
    font-size: 2.5rem;
    font-weight: 800;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 30px;
    text-align: center;
    position: relative;
    z-index: 2;
}

.stat-item {
    background: rgba(255,255,255,0.15);
    padding: 30px 20px;
    border-radius: 20px;
    backdrop-filter: blur(15px);
    border: 1px solid rgba(255,255,255,0.2);
    transition: all 0.3s ease;
}

.stat-item:hover {
    background: rgba(255,255,255,0.25);
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.2);
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 900;
    color: white;
    display: block;
    margin-bottom: 10px;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stat-label {
    color: rgba(255,255,255,0.9);
    font-size: 1rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.blog-navigation {
    background: linear-gradient(135deg, var(--blog-bg) 0%, #ffffff 100%);
    padding: 60px 0;
    text-align: center;
    position: relative;
}

.blog-navigation::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent 0%, var(--blog-accent) 50%, transparent 100%);
}

.btn-back {
    background: linear-gradient(135deg, var(--blog-primary), var(--blog-secondary));
    color: white;
    padding: 18px 40px;
    border-radius: 30px;
    text-decoration: none;
    font-weight: 700;
    font-size: 1.1rem;
    display: inline-flex;
    align-items: center;
    gap: 12px;
    transition: all 0.4s ease;
    box-shadow: var(--blog-shadow);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn-back:hover {
    transform: translateY(-3px);
    box-shadow: var(--blog-shadow-hover);
    color: white;
    background: linear-gradient(135deg, var(--blog-secondary), var(--blog-accent));
}

.btn-back i {
    transition: transform 0.3s ease;
}

.btn-back:hover i {
    transform: translateX(-3px);
}

/* Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.blog-article > * {
    animation: fadeInUp 0.6s ease forwards;
}

.blog-article > *:nth-child(odd) {
    animation: slideInLeft 0.6s ease forwards;
}

.blog-article > *:nth-child(even) {
    animation: slideInRight 0.6s ease forwards;
}

.blog-article > *:nth-child(1) { animation-delay: 0.1s; }
.blog-article > *:nth-child(2) { animation-delay: 0.2s; }
.blog-article > *:nth-child(3) { animation-delay: 0.3s; }
.blog-article > *:nth-child(4) { animation-delay: 0.4s; }
.blog-article > *:nth-child(5) { animation-delay: 0.5s; }

/* Responsive Design */
@media (max-width: 1200px) {
    .blog-article {
        padding: 0 30px;
    }
}

@media (max-width: 768px) {
    .blog-hero {
        padding: 100px 0 60px;
        min-height: 60vh;
    }

    .blog-title {
        font-size: 2.8rem;
        line-height: 1.2;
    }

    .blog-subtitle {
        font-size: 1.2rem;
    }

    .blog-meta {
        flex-direction: column;
        gap: 15px;
        align-items: center;
    }

    .blog-content {
        margin-top: -40px;
        border-radius: 25px 25px 0 0;
        padding: 50px 0 40px;
    }

    .blog-article {
        padding: 0 20px;
    }

    .blog-article h2 {
        font-size: 2rem;
        margin: 40px 0 20px;
    }

    .blog-article p {
        font-size: 1.1rem;
        line-height: 1.7;
    }

    .blog-article p:first-of-type {
        font-size: 1.2rem;
        padding: 20px;
    }

    .blog-article ul {
        padding: 20px;
    }

    .blog-article li {
        font-size: 1rem;
        padding: 12px 0 12px 35px;
    }

    .blog-quote {
        padding: 25px;
        font-size: 1.2rem;
        margin: 30px 0;
    }

    .blog-quote::before {
        font-size: 3rem;
        top: -5px;
        left: 20px;
    }

    .blog-image {
        margin: 30px 0;
    }

    .blog-image img {
        border-radius: 15px;
        border: 4px solid white;
    }

    .blog-stats {
        padding: 40px 20px;
        margin: 40px 0;
        border-radius: 20px;
    }

    .blog-stats h3 {
        font-size: 2rem;
        margin-bottom: 30px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .stat-item {
        padding: 20px 15px;
    }

    .stat-number {
        font-size: 2rem;
    }

    .stat-label {
        font-size: 0.9rem;
    }

    .blog-navigation {
        padding: 40px 0;
    }

    .btn-back {
        padding: 15px 30px;
        font-size: 1rem;
    }
}

@media (max-width: 480px) {
    .blog-title {
        font-size: 2.2rem;
    }

    .blog-category {
        padding: 10px 20px;
        font-size: 0.85rem;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .blog-article h2 {
        font-size: 1.8rem;
    }

    .blog-quote {
        padding: 20px;
        font-size: 1.1rem;
    }
}

/* Smooth scrolling */
html {
    scroll-behavior: smooth;
}

/* Loading animation */
body {
    opacity: 0;
    animation: fadeInUp 0.8s ease forwards;
}
</style>

<section class="blog-hero">
    <div class="container">
        <div class="blog-hero-content">
            <div class="blog-category">
                <i class="fas fa-tag me-2"></i><?= htmlspecialchars($blog['category']) ?>
            </div>
            <h1 class="blog-title"><?= htmlspecialchars($blog['title']) ?></h1>
            <p class="blog-subtitle"><?= htmlspecialchars($blog['subtitle']) ?></p>
            <div class="blog-meta">
                <div><i class="fas fa-calendar me-2"></i><?= date('d/m/Y', strtotime($blog['date'])) ?></div>
                <div><i class="fas fa-user me-2"></i><?= htmlspecialchars($blog['author']) ?></div>
                <div><i class="fas fa-users me-2"></i><?= number_format($blog['stats']['beneficiaries']) ?> người thụ hưởng</div>
            </div>
        </div>
    </div>
</section>

<section class="blog-content">
    <div class="container">
        <article class="blog-article">
            <!-- Excerpt as introduction -->
            <?php if (!empty($blog['excerpt'])): ?>
                <div class="blog-excerpt">
                    <?= nl2br(htmlspecialchars($blog['excerpt'])) ?>
                </div>
            <?php endif; ?>

            <!-- Main content from database -->
            <div class="blog-main-content">
                <?= $blog['content'] ?>
            </div>
            
            <div class="blog-stats">
                <h3>🎯 Kết quả đạt được</h3>
                <div class="stats-grid">
                    <div class="stat-item">
                        <span class="stat-number"><?= number_format($blog['stats']['beneficiaries']) ?></span>
                        <div class="stat-label">Người thụ hưởng</div>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?= $blog['stats']['locations'] ?></span>
                        <div class="stat-label">Địa điểm</div>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?= number_format($blog['stats']['budget']) ?>₫</span>
                        <div class="stat-label">Kinh phí</div>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?= number_format($blog['stats']['donors']) ?></span>
                        <div class="stat-label">Nhà hảo tâm</div>
                    </div>
                </div>
            </div>
        </article>
    </div>
</section>

<section class="blog-navigation">
    <div class="container">
        <a href="index.php#gallery" class="btn-back">
            <i class="fas fa-arrow-left"></i>Quay lại trang chủ
        </a>
    </div>
</section>

<script>
function shareOnFacebook() {
    const url = encodeURIComponent(window.location.href);
    const title = encodeURIComponent('<?= addslashes($blog['title']) ?>');
    window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${title}`, '_blank', 'width=600,height=400');
}

function shareOnTwitter() {
    const url = encodeURIComponent(window.location.href);
    const title = encodeURIComponent('<?= addslashes($blog['title']) ?>');
    window.open(`https://twitter.com/intent/tweet?url=${url}&text=${title}`, '_blank', 'width=600,height=400');
}

function copyLink() {
    navigator.clipboard.writeText(window.location.href).then(() => {
        // Create a beautiful notification
        const notification = document.createElement('div');
        notification.innerHTML = `
            <div style="
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #2d5a27, #5a9a52);
                color: white;
                padding: 15px 25px;
                border-radius: 25px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                z-index: 10000;
                font-weight: 600;
                animation: slideInRight 0.3s ease;
            ">
                <i class="fas fa-check-circle" style="margin-right: 10px;"></i>
                Đã sao chép link vào clipboard!
            </div>
        `;
        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => document.body.removeChild(notification), 300);
        }, 2000);
    });
}

// Enhanced animations and interactions
document.addEventListener('DOMContentLoaded', function() {
    // Animate stats numbers
    const statNumbers = document.querySelectorAll('.stat-number');
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px 0px -100px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.classList.contains('animated')) {
                animateNumber(entry.target);
                entry.target.classList.add('animated');
            }
        });
    }, observerOptions);

    statNumbers.forEach(stat => observer.observe(stat));

    // Smooth scroll for internal links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Add hover effects to images
    document.querySelectorAll('.blog-image img').forEach(img => {
        img.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.02) rotate(0.5deg)';
        });

        img.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1) rotate(0deg)';
        });
    });

    // Parallax effect for hero
    window.addEventListener('scroll', () => {
        const scrolled = window.pageYOffset;
        const hero = document.querySelector('.blog-hero');
        if (hero && scrolled < window.innerHeight) {
            hero.style.transform = `translateY(${scrolled * 0.3}px)`;
        }
    });
});

function animateNumber(element) {
    const target = parseInt(element.textContent.replace(/[^\d]/g, ''));
    const duration = 2000;
    const step = target / (duration / 16);
    let current = 0;

    const timer = setInterval(() => {
        current += step;
        if (current >= target) {
            current = target;
            clearInterval(timer);
        }

        const formatted = Math.floor(current).toLocaleString('vi-VN');
        const suffix = element.textContent.replace(/[\d,]/g, '');
        element.textContent = formatted + suffix;
    }, 16);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);
</script>

<?php include 'includes/footer.php'; ?>
