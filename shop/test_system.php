<?php
/**
 * System Test Script for CONVOI Shop
 * Tests all major functionality
 */

session_start();
require_once '../includes/config.php';

$test_results = [];

echo "<h1>🧪 CONVOI Shop System Test</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; }
    .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .test-item { margin: 10px 0; padding: 8px; background: #f9f9f9; }
</style>";

// Test 1: Database Connection
echo "<div class='test-section'>";
echo "<h2>🔌 Database Connection Test</h2>";
try {
    $stmt = $pdo->query("SELECT 1");
    echo "<div class='test-item success'>✅ Database connection successful</div>";
    $test_results['db_connection'] = true;
} catch (PDOException $e) {
    echo "<div class='test-item error'>❌ Database connection failed: " . htmlspecialchars($e->getMessage()) . "</div>";
    $test_results['db_connection'] = false;
}
echo "</div>";

// Test 2: Table Structure
echo "<div class='test-section'>";
echo "<h2>📊 Table Structure Test</h2>";

$required_tables = ['categories', 'products', 'orders', 'order_items', 'events', 'donations'];
$tables_exist = true;

foreach ($required_tables as $table) {
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        echo "<div class='test-item success'>✅ Table '$table' exists</div>";
    } catch (PDOException $e) {
        echo "<div class='test-item error'>❌ Table '$table' missing</div>";
        $tables_exist = false;
    }
}

// Check specific columns
$column_checks = [
    'products' => ['stock_quantity', 'stock', 'image'],
    'orders' => ['admin_notes', 'momo_trans_id', 'vnpay_response'],
    'events' => ['image_url', 'goal_amount']
];

foreach ($column_checks as $table => $columns) {
    foreach ($columns as $column) {
        try {
            $stmt = $pdo->query("DESCRIBE $table $column");
            echo "<div class='test-item success'>✅ Column '$table.$column' exists</div>";
        } catch (PDOException $e) {
            echo "<div class='test-item error'>❌ Column '$table.$column' missing</div>";
        }
    }
}

$test_results['table_structure'] = $tables_exist;
echo "</div>";

// Test 3: Sample Data
echo "<div class='test-section'>";
echo "<h2>📦 Sample Data Test</h2>";

$data_checks = [
    'categories' => 'SELECT COUNT(*) FROM categories',
    'products' => 'SELECT COUNT(*) FROM products', 
    'orders' => 'SELECT COUNT(*) FROM orders',
    'events' => 'SELECT COUNT(*) FROM events'
];

foreach ($data_checks as $table => $query) {
    try {
        $stmt = $pdo->query($query);
        $count = $stmt->fetchColumn();
        if ($count > 0) {
            echo "<div class='test-item success'>✅ Table '$table' has $count records</div>";
        } else {
            echo "<div class='test-item info'>ℹ️ Table '$table' is empty</div>";
        }
    } catch (PDOException $e) {
        echo "<div class='test-item error'>❌ Error checking '$table': " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
echo "</div>";

// Test 4: Shop Files
echo "<div class='test-section'>";
echo "<h2>📁 Shop Files Test</h2>";

$required_files = [
    'index.php' => 'Shop homepage',
    'checkout.php' => 'Checkout page',
    'process_order.php' => 'Order processing',
    'admin.php' => 'Admin panel',
    'get_order_details.php' => 'Order details API',
    'momo_callback.php' => 'MoMo payment callback',
    'vnpay_callback.php' => 'VNPay payment callback',
    'cart.php' => 'Shopping cart'
];

$all_files_exist = true;
foreach ($required_files as $file => $description) {
    $filepath = __DIR__ . '/' . $file;
    if (file_exists($filepath)) {
        echo "<div class='test-item success'>✅ $description ($file) exists</div>";
    } else {
        echo "<div class='test-item error'>❌ $description ($file) missing</div>";
        $all_files_exist = false;
    }
}

$test_results['shop_files'] = $all_files_exist;
echo "</div>";

// Test 5: Payment Configuration
echo "<div class='test-section'>";
echo "<h2>💳 Payment Configuration Test</h2>";

// Check if process_order.php contains payment configs
$process_order_content = file_get_contents(__DIR__ . '/process_order.php');

if (strpos($process_order_content, 'MOMOBKUN20180529') !== false) {
    echo "<div class='test-item success'>✅ MoMo sandbox configuration detected</div>";
} else {
    echo "<div class='test-item error'>❌ MoMo configuration missing</div>";
}

if (strpos($process_order_content, 'vnpayment.vn') !== false) {
    echo "<div class='test-item success'>✅ VNPay configuration detected</div>";
} else {
    echo "<div class='test-item error'>❌ VNPay configuration missing</div>";
}

echo "</div>";

// Test 6: Session & Admin Access
echo "<div class='test-section'>";
echo "<h2>🔐 Admin Access Test</h2>";

if (isset($_GET['test_admin'])) {
    $_SESSION['shop_admin_logged_in'] = true;
    echo "<div class='test-item success'>✅ Admin session set for testing</div>";
    echo "<div class='test-item info'><a href='admin.php' target='_blank'>🔗 Test Admin Panel</a></div>";
} else {
    echo "<div class='test-item info'><a href='?test_admin=1'>🔗 Set Admin Session for Testing</a></div>";
}

echo "</div>";

// Summary
echo "<div class='test-section'>";
echo "<h2>📋 Test Summary</h2>";

$passed_tests = array_sum($test_results);
$total_tests = count($test_results);

if ($passed_tests == $total_tests) {
    echo "<div class='test-item success'>🎉 All major tests passed! ($passed_tests/$total_tests)</div>";
    echo "<div class='test-item info'>";
    echo "<h3>🚀 Ready to use! Try these:</h3>";
    echo "<ul>";
    echo "<li><a href='index.php' target='_blank'>🛍️ Shop Homepage</a></li>";
    echo "<li><a href='product_list.php' target='_blank'>📦 Product List</a></li>";
    echo "<li><a href='admin.php' target='_blank'>⚙️ Admin Panel</a> (password: shopAdmin123)</li>";
    echo "<li><a href='../charity/index.php' target='_blank'>❤️ Charity Section</a></li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div class='test-item error'>⚠️ Some tests failed ($passed_tests/$total_tests passed)</div>";
    echo "<div class='test-item info'>Run the migration script: <a href='migrate_database.php' target='_blank'>🔧 Database Migration</a></div>";
}

echo "</div>";

// Quick Actions
echo "<div class='test-section'>";
echo "<h2>⚡ Quick Actions</h2>";
echo "<div class='test-item'>";
echo "<a href='migrate_database.php' target='_blank' style='margin-right: 10px;'>🔧 Run Database Migration</a>";
echo "<a href='index.php' target='_blank' style='margin-right: 10px;'>🛍️ Visit Shop</a>";
echo "<a href='admin.php' target='_blank' style='margin-right: 10px;'>⚙️ Admin Panel</a>";
echo "<a href='../charity/index.php' target='_blank'>❤️ Charity Section</a>";
echo "</div>";
echo "</div>";

echo "<hr>";
echo "<p class='info'>📅 Test completed on " . date('Y-m-d H:i:s') . "</p>";
?>
