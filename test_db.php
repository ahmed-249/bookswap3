<?php
require_once __DIR__ . '/includes/db.php';

try {
    // Test database connection
    $stmt = $pdo->query("SELECT 1");
    $result = $stmt->fetch();
    
    if ($result) {
        echo "<div style='color: green; font-size: 18px; text-align: center; margin-top: 20px;'>";
        echo "✅ تم الاتصال بقاعدة البيانات بنجاح!";
        echo "</div>";
    } else {
        throw new Exception("فشل في الاتصال بقاعدة البيانات");
    }
    
    // Test if tables exist
    echo "<div style='margin: 20px auto; max-width: 800px;'>";
    echo "<h3 style='text-align: center;'>حالة الجداول:</h3>";
    
    $tables = ['users', 'books', 'categories', 'cities', 'testimonials'];
    
    echo "<table style='width: 100%; border-collapse: collapse; margin-top: 20px;'>";
    echo "<tr><th style='padding: 10px; border: 1px solid #ddd; background-color: #f5f5f5; text-align: right;'>الجدول</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd; background-color: #f5f5f5; text-align: right;'>الحالة</th></tr>";
    
    foreach ($tables as $table) {
        try {
            $result = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($result->rowCount() > 0) {
                $status = "<span style='color: green;'>موجود</span>";
            } else {
                $status = "<span style='color: orange;'>غير موجود</span>";
            }
        } catch (Exception $e) {
            $status = "<span style='color: red;'>خطأ: " . $e->getMessage() . "</span>";
        }
        
        echo "<tr><td style='padding: 10px; border: 1px solid #ddd;'>$table</td>";
        echo "<td style='padding: 10px; border: 1px solid #ddd;'>$status</td></tr>";
    }
    
    echo "</table>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; font-size: 18px; text-align: center; margin-top: 20px;'>";
    echo "❌ خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage();
    echo "</div>";
    
    // Show connection details for debugging
    if (defined('DEV_MODE') && DEV_MODE) {
        echo "<div style='margin: 20px auto; max-width: 600px; padding: 15px; background-color: #f8f9fa; border: 1px solid #ddd; border-radius: 5px;'>";
        echo "<h4 style='text-align: center;'>تفاصيل الاتصال:</h4>";
        echo "<pre style='background-color: #f1f1f1; padding: 10px; border-radius: 5px; direction: ltr; text-align: left;'>";
        echo "Host: localhost\\n";
        echo "Database: bookswap_db2\\n";
        echo "Username: root\\n";
        echo "Password: (empty)";
        echo "</pre>";
        echo "<p style='text-align: center; margin-top: 15px;'>";
        echo "تأكد من تشغيل خادم قاعدة البيانات (مثل XAMPP) وأن اسم قاعدة البيانات صحيح.";
        echo "</p>";
        echo "</div>";
    }
}
?>
