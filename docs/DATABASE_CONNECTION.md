# نظام إدارة اتصالات قاعدة البيانات في BookSwap

## جدول المحتويات
1. [نظرة عامة](#نظرة-عامة)
2. [هيكل اتصال قاعدة البيانات](#هيكل-اتصال-قاعدة-البيانات)
3. [كيفية إنشاء الاتصال](#كيفية-إنشاء-الاتصال)
4. [استدعاء الاتصال في الصفحات](#استدعاء-الاتصال-في-الصفحات)
5. [مزايا التصميم الحالي](#مزايا-التصميم-الحالي)
6. [معالجة الأخطاء](#معالجة-الأخطاء)
7. [أفضل الممارسات المتبعة](#أفضل-الممارسات-المتبعة)

## نظرة عامة

يستخدم مشروع BookSwap نمط Singleton لإدارة اتصالات قاعدة البيانات، مما يضمن وجود اتصال واحد فقط بقاعدة البيانات طوال مدة تنفيذ الطلب. يتم ذلك باستخدام كائن PDO (PHP Data Objects) الذي يوفر طبقة تجريد للوصول إلى قواعد البيانات.

## هيكل اتصال قاعدة البيانات

يوجد ملف التكوين الرئيسي في المسار:
```
/config/database.php
```

يحتوي هذا الملف على الكلاس `Database` الذي يتولى مهمة إنشاء وإدارة اتصالات قاعدة البيانات.

## كيفية إنشاء الاتصال

### 1. إعدادات الاتصال

يتم تعريف إعدادات الاتصال الأساسية كخصائص خاصة في الكلاس:

```php
private $host = "localhost";
private $db_name = "bookswap";
private $username = "root";
private $password = "";
public $conn;
private $error;
```

### 2. البناء (Constructor)

يقوم المُنشئ بتحميل الإعدادات البيئية إذا كانت متاحة:

```php
public function __construct() {
    if (defined('DB_HOST')) $this->host = DB_HOST;
    if (defined('DB_NAME')) $this->db_name = DB_NAME;
    if (defined('DB_USER')) $this->username = DB_USER;
    if (defined('DB_PASS')) $this->password = DB_PASS;
}
```

### 3. إنشاء الاتصال

يتم إنشاء الاتصال الفعلي من خلال دالة `getConnection()`:

```php
public function getConnection() {
    $this->conn = null;
    $this->error = null;

    try {
        $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATITR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];
        
        $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        
    } catch(PDOException $e) {
        $this->error = $e->getMessage();
        error_log("Database Connection Error: " . $this->error);
        
        if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
            die("Database Connection Error: " . $this->error);
        } else {
            die("حدث خطأ في الاتصال بقاعدة البيانات. يرجى المحاولة مرة أخرى لاحقًا.");
        }
    }

    return $this->conn;
}
```

### 4. إنشاء نسخة عامة من الاتصال

في نهاية الملف، يتم إنشاء نسخة عامة من كائن قاعدة البيانات:

```php
// Create global database connection instance
$database = new Database();
$db = $database->getConnection();
```

## استدعاء الاتصال في الصفحات

### 1. تضمين ملف الاتصال

يتم تضمين ملف الاتصال في بداية كل صفحة تحتاج للوصول إلى قاعدة البيانات:

```php
require_once 'config/database.php';
```

### 2. استخدام كائن الاتصال

بعد التضمين، يصبح متغير `$db` متاحاً للاستخدام في الصفحة:

```php
try {
    $query = "SELECT * FROM books WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    $book = $stmt->fetch();
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
```

### 3. في النماذج (Models)

في النماذج، يتم تمرير كائن الاتصال إلى المُنشئ:

```php
class Book {
    private $conn;
    private $table_name = "books";

    public function __construct($db) {
        $this->conn = $db;
    }
    
    // طرق أخرى...
}
```

## مزايا التصميم الحالي

1. **كفاءة الأداء**: استخدام نمط Singleton يقلل من عدد الاتصالات بقاعدة البيانات.
2. **الأمان**: استخدام PDO مع الاستعلامات المعدة مسبقاً يمنع هجمات SQL Injection.
3. **المرونة**: يمكن تغيير إعدادات الاتصال بسهولة من خلال الثوابت البيئية.
4. **سهولة الصيانة**: يتم إدارة جميع إعدادات الاتصال في مكان واحد.
5. **توافقية مع UTF-8**: يدعم اللغة العربية وجميع الرموز الخاصة.

## معالجة الأخطاء

1. **تسجيل الأخطاء**: يتم تسجيل جميع أخطاء الاتصال في سجل الأخطاء.
2. **رسائل الخطأ**: تختلف رسائل الخطأ بين بيئة التطوير والإنتاج.
3. **المعالجة الآمنة**: استخدام try-catch للتعامل مع الاستثناءات.

## أفضل الممارسات المتبعة

1. **استخدام الاستعلامات المعدة مسبقاً** للوقاية من هجمات SQL Injection.
2. **إغلاق الاتصالات** تلقائياً عند انتهاء السكربت.
3. **استخدام UTF-8** لدعم اللغة العربية وجميع الرموز الخاصة.
4. **تسجيل الأخطاء** للمساعدة في تشخيص المشكلات.
5. **فصل إعدادات الاتصال** عن منطق التطبيق.

## مثال كامل

```php
<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config/database.php';

// تضمين نموذج الكتاب
require_once 'models/Book.php';

// إنشاء كائن الكتاب
$book = new Book($db);

// جلب تفاصيل كتاب
$book_id = isset($_GET['id']) ? $_GET['id'] : die('معرف الكتاب غير محدد');
$book_details = $book->read($book_id);

// عرض النتائج
if($book_details) {
    echo json_encode($book_details);
} else {
    echo json_encode(['message' => 'الكتاب غير موجود']);
}
?>
```

هذا الهيكل يوفر أساساً متيناً وآمناً للتعامل مع قاعدة البيانات في تطبيق BookSwap، مع مراعاة الأداء والأمان وسهولة الصيانة.
