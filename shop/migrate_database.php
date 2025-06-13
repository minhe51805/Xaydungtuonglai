<?php
/**
 * Database Migration Script for Shop System
 * Run this file once to update existing database structure
 */

require_once '../includes/config.php';

echo "<h2>Database Migration for Shop System</h2>\n";

try {
    $pdo->beginTransaction();
    
    // 1. Add admin_notes column to orders table if it doesn't exist
    echo "<p>Checking orders table for admin_notes column...</p>\n";
    try {
        $stmt = $pdo->query("DESCRIBE orders admin_notes");
        echo "<p style='color: green;'>✓ admin_notes column already exists in orders table</p>\n";
    } catch (PDOException $e) {
        echo "<p>Adding admin_notes column to orders table...</p>\n";
        $pdo->exec("ALTER TABLE orders ADD COLUMN admin_notes TEXT AFTER delivered_date");
        echo "<p style='color: green;'>✓ Added admin_notes column to orders table</p>\n";
    }
    
    // 2. Add stock_quantity column to products table if it doesn't exist
    echo "<p>Checking products table for stock_quantity column...</p>\n";
    try {
        $stmt = $pdo->query("DESCRIBE products stock_quantity");
        echo "<p style='color: green;'>✓ stock_quantity column already exists in products table</p>\n";
    } catch (PDOException $e) {
        echo "<p>Adding stock_quantity column to products table...</p>\n";
        $pdo->exec("ALTER TABLE products ADD COLUMN stock_quantity INT NOT NULL DEFAULT 0 AFTER gallery");
        
        // Copy stock values to stock_quantity for existing records
        $pdo->exec("UPDATE products SET stock_quantity = stock WHERE stock_quantity = 0");
        echo "<p style='color: green;'>✓ Added stock_quantity column and copied stock values</p>\n";
    }
    
    // 3. Update products table image column name if needed
    echo "<p>Checking products table image column...</p>\n";
    try {
        $stmt = $pdo->query("DESCRIBE products image_url");
        echo "<p>Found image_url column, renaming to image...</p>\n";
        $pdo->exec("ALTER TABLE products CHANGE COLUMN image_url image VARCHAR(255) DEFAULT 'default-product.jpg'");
        echo "<p style='color: green;'>✓ Renamed image_url to image in products table</p>\n";
    } catch (PDOException $e) {
        try {
            $stmt = $pdo->query("DESCRIBE products image");
            echo "<p style='color: green;'>✓ image column already exists in products table</p>\n";
        } catch (PDOException $e2) {
            echo "<p style='color: red;'>✗ Neither image nor image_url column found in products table</p>\n";
        }
    }
    
    // 4. Check and update events table columns
    echo "<p>Checking events table columns...</p>\n";
    try {
        $stmt = $pdo->query("DESCRIBE events image");
        echo "<p style='color: green;'>✓ image column exists in events table</p>\n";
    } catch (PDOException $e) {
        try {
            $stmt = $pdo->query("DESCRIBE events image_url");
            echo "<p>Found image_url column, renaming to image...</p>\n";
            $pdo->exec("ALTER TABLE events CHANGE COLUMN image_url image VARCHAR(255) DEFAULT 'default-event.jpg'");
            echo "<p style='color: green;'>✓ Renamed image_url to image in events table</p>\n";
        } catch (PDOException $e2) {
            echo "<p style='color: red;'>✗ Neither image nor image_url column found in events table</p>\n";
        }
    }
    
    // 5. Ensure all sample data is present
    echo "<p>Checking sample data...</p>\n";
    
    // Check categories
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    $cat_count = $stmt->fetchColumn();
    if ($cat_count == 0) {
        echo "<p>Adding sample categories...</p>\n";
        $pdo->exec("
            INSERT INTO `categories` (`name`, `description`) VALUES
            ('Thực phẩm hữu cơ', 'Các sản phẩm thực phẩm tự nhiên, hữu cơ'),
            ('Đồ thủ công', 'Sản phẩm handmade từ các làng nghề truyền thống'),
            ('Quần áo', 'Trang phục thời trang bền vững'),
            ('Phụ kiện', 'Các phụ kiện thời trang và đồ dùng')
        ");
        echo "<p style='color: green;'>✓ Added sample categories</p>\n";
    } else {
        echo "<p style='color: green;'>✓ Categories already exist ($cat_count records)</p>\n";
    }
    
    // Check products
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $prod_count = $stmt->fetchColumn();
    if ($prod_count == 0) {
        echo "<p>Adding sample products...</p>\n";
        $pdo->exec("
            INSERT INTO `products` (`category_id`, `name`, `description`, `price`, `image`, `stock_quantity`, `stock`, `sku`) VALUES
            (1, 'Gạo hữu cơ ST25', 'Gạo hữu cơ chất lượng cao, không thuốc trừ sâu', 150000, 'product1.jpg', 100, 100, 'ST25-001'),
            (1, 'Mật ong rừng nguyên chất', 'Mật ong thu hoạch từ rừng tự nhiên, không pha trộn', 250000, 'product2.jpg', 50, 50, 'HONEY-001'),
            (2, 'Túi xách cói', 'Túi xách thủ công từ cói tự nhiên', 180000, 'product3.jpg', 75, 75, 'BAG-001'),
            (3, 'Áo len handmade', 'Áo len đan thủ công từ len tự nhiên', 350000, 'product4.jpg', 25, 25, 'SWEATER-001'),
            (4, 'Vòng tay gỗ trầm hương', 'Vòng tay gỗ trầm hương tự nhiên', 120000, 'product5.jpg', 200, 200, 'BRACELET-001')
        ");
        echo "<p style='color: green;'>✓ Added sample products</p>\n";
    } else {
        echo "<p style='color: green;'>✓ Products already exist ($prod_count records)</p>\n";
        
        // Update existing products to have stock_quantity if they don't
        $pdo->exec("UPDATE products SET stock_quantity = stock WHERE stock_quantity = 0 AND stock > 0");
        echo "<p style='color: green;'>✓ Updated stock_quantity for existing products</p>\n";
    }
    
    $pdo->commit();
    echo "<h3 style='color: green;'>✅ Database migration completed successfully!</h3>\n";
    echo "<p><strong>Next steps:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>Test the shop admin panel at <a href='admin.php'>admin.php</a> (password: shopAdmin123)</li>\n";
    echo "<li>Test the shop checkout process</li>\n";
    echo "<li>Verify payment callbacks are working</li>\n";
    echo "</ul>\n";
    
} catch (PDOException $e) {
    $pdo->rollBack();
    echo "<h3 style='color: red;'>❌ Migration failed!</h3>\n";
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
    echo "<p>Please check your database connection and permissions.</p>\n";
}
?>
