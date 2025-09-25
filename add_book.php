<?php
/**
 * Add Book Page for BookSwap
 *
 * Allows logged-in users to add a new book to the platform.
 * Handles form validation, file upload, and database insertion.
 */
// Start session at the very top for session variable usage
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';
require_once 'models/Book.php';
require_once 'models/Category.php';
require_once 'models/City.php';
ensure_session_started();

// Redirect to login if not logged in
require_login();

// Initialize database connection and objects
$db = get_database_connection();
$book = new Book($db);
$category = new Category($db);
$city = new City($db);

// Get categories and cities for dropdowns
$categories = $category->read();
$cities = $city->read();

// Define variables and initialize with empty values
$title = $author = $description = $condition = $pages = $image = $language = '';
$category_ids = [];
$title_err = $author_err = $description_err = $condition_err = $pages_err = $image_err = $category_err = $language_err = '';

// ================= FORM PROCESSING =================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate title
    if (empty(trim($_POST["title"]))) {
        $title_err = "الرجاء إدخال عنوان الكتاب.";
    } else {
        $title = trim($_POST["title"]);
    }
    // Validate author
    if (empty(trim($_POST["author"]))) {
        $author_err = "الرجاء إدخال اسم المؤلف.";
    } else {
        $author = trim($_POST["author"]);
    }
    // Validate description
    if (empty(trim($_POST["description"]))) {
        $description_err = "الرجاء إدخال وصف للكتاب.";
    } else {
        $description = trim($_POST["description"]);
    }
    // Validate condition
    if (empty($_POST["condition"])) {
        $condition_err = "الرجاء اختيار حالة الكتاب.";
    } else {
        $condition = trim($_POST["condition"]);
    }
    // Validate pages
    if (empty(trim($_POST["pages"]))) {
        $pages_err = "الرجاء إدخال عدد الصفحات.";
    } elseif (!is_numeric(trim($_POST["pages"]))) {
        $pages_err = "يجب أن يكون عدد الصفحات رقماً.";
    } else {
        $pages = (int)trim($_POST["pages"]);
        if ($pages <= 0) {
            $pages_err = "يجب أن يكون عدد الصفحات أكبر من صفر.";
        }
    }
    // Validate language
    if (empty(trim($_POST["language"]))) {
        $language_err = "الرجاء إدخال لغة الكتاب.";
    } else {
        $language = trim($_POST["language"]);
    }
    // Validate categories
    if (empty($_POST["categories"])) {
        $category_err = "الرجاء اختيار تصنيف واحد على الأقل.";
    } else {
        $category_ids = $_POST["categories"];
        foreach ($category_ids as $cat_id) {
            if (!is_numeric($cat_id)) {
                $category_err = "تصنيف غير صالح.";
                break;
            }
        }
    }
    // Handle image upload
    if (isset($_FILES["image"]) && $_FILES["image"]["error"] == 0) {
        $filename = $_FILES["image"]["name"];
        $filetype = $_FILES["image"]["type"];
        $filesize = $_FILES["image"]["size"];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'jfif', 'webp'];
        $allowed_mimes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/jfif', 'image/webp'
        ];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $_FILES["image"]["tmp_name"]);
        finfo_close($finfo);
        // Double extension check
        if (preg_match('/\.(php|exe|sh|bat|js|pl|py|rb|asp|aspx|jsp|cgi)$/i', $filename)) {
            $image_err = "ملف غير مسموح. الرجاء اختيار صورة فقط.";
        } elseif (!in_array($ext, $allowed_exts) || !in_array($mime_type, $allowed_mimes)) {
            $image_err = "الرجاء اختيار صورة بصيغة صحيحة (JPG, JPEG, PNG, GIF, JFIF, WebP).";
        } elseif ($filesize > 2 * 1024 * 1024) {
            $image_err = "حجم الصورة كبير جداً، الحد الأقصى 2 ميجابايت.";
        } else {
            $new_filename = 'book_' . uniqid() . '.' . $ext;
            $upload_dir = 'assets/books/';
            $upload_path = $upload_dir . $new_filename;
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $upload_path)) {
                // Optimize image after upload
                if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                    optimize_image($upload_path, $upload_path, 80, 800);
                }
                $image = $upload_path;
            } else {
                $image_err = "حدث خطأ أثناء رفع الصورة.";
            }
        }
    } else {
        $image_err = "الرجاء رفع صورة للكتاب.";
    }
    // Check input errors before inserting in database
    if (empty($title_err) && empty($author_err) && empty($description_err) && 
        empty($condition_err) && empty($image_err) && empty($category_err) && 
        empty($language_err)) {
        $book->title = $title;
        $book->author = $author;
        $book->description = $description;
        $book->condition = $condition;
        $book->pages = $pages;
        $book->language = $language;
        $book->image_path = $image;
        $book->user_id = get_user_id();
        $book->status = 'available';
        if ($book_id = $book->create()) {
            $book->addCategories($book_id, $category_ids);
            $_SESSION['success'] = "تمت إضافة الكتاب بنجاح.";
            header("location: my_books.php");
            exit();
        } else {
            $add_err = "حدث خطأ أثناء إضافة الكتاب. يرجى المحاولة مرة أخرى لاحقاً.";
        }
    }
}

// ================= PAGE CONTENT =================
$page_title = "إضافة كتاب جديد";
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">إضافة كتاب جديد</h4>
                </div>
                <div class="card-body">
                    <?php 
                    // Display error message
                    if (!empty($add_err)) {
                        echo '<div class="alert alert-danger">' . sanitize_output($add_err) . '</div>';
                    }
                    ?>
                    <form action="<?php echo sanitize_output($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3 text-center">
                                    <img src="assets/default/defualt_profile.jpg" 
                                         class="img-thumbnail mb-3" 
                                         id="bookImagePreview" 
                                         class="img-200x280"
                                         alt="صورة الغلاف">
                                    <div class="mb-3">
                                        <label for="image" class="form-label">صورة الكتاب</label>
                                        <input type="file" class="form-control <?php echo (!empty($image_err)) ? 'is-invalid' : ''; ?>" 
                                               id="image" name="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/jfif,image/webp">
                                        <?php if (!empty($image_err)) echo '<div class="invalid-feedback">' . sanitize_output($image_err) . '</div>'; ?>
                                        <div class="form-text">يُسمح بملفات الصور (JPG, JPEG, PNG, GIF, JFIF, WebP) بحد أقصى 2 ميجابايت</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="title" class="form-label">عنوان الكتاب <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?php echo (!empty($title_err)) ? 'is-invalid' : ''; ?>" 
                                           id="title" name="title" value="<?php echo safe_form_value($title); ?>">
                                    <?php if (!empty($title_err)) echo '<div class="invalid-feedback">' . safe_output($title_err) . '</div>'; ?>
                                </div>
                                <div class="mb-3">
                                    <label for="author" class="form-label">المؤلف <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?php echo (!empty($author_err)) ? 'is-invalid' : ''; ?>" 
                                           id="author" name="author" value="<?php echo safe_form_value($author); ?>">
                                    <?php if (!empty($author_err)) echo '<div class="invalid-feedback">' . safe_output($author_err) . '</div>'; ?>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="pages" class="form-label">عدد الصفحات <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control <?php echo (!empty($pages_err)) ? 'is-invalid' : ''; ?>" 
                                                   id="pages" name="pages" min="1" value="<?php echo sanitize_output($pages); ?>">
                                            <?php if (!empty($pages_err)) echo '<div class="invalid-feedback">' . sanitize_output($pages_err) . '</div>'; ?>
                                        </div>
                                        <div class="mb-3">
                                            <label for="language" class="form-label">لغة الكتاب <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control <?php echo (!empty($language_err)) ? 'is-invalid' : ''; ?>" 
                                                   id="language" name="language" value="<?php echo sanitize_output($language); ?>" 
                                                   placeholder="مثال: العربية، الإنجليزية، الفرنسية">
                                            <?php if (!empty($language_err)) echo '<div class="invalid-feedback">' . sanitize_output($language_err) . '</div>'; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="condition" class="form-label">حالة الكتاب <span class="text-danger">*</span></label>
                                            <select class="form-select <?php echo (!empty($condition_err)) ? 'is-invalid' : ''; ?>" 
                                                    id="condition" name="condition" required>
                                                <option value="">اختر حالة الكتاب</option>
                                                <option value="new" <?php echo ($condition === 'new') ? 'selected' : ''; ?>>جديد - لم يتم استخدامه</option>
                                                <option value="excellent" <?php echo ($condition === 'excellent') ? 'selected' : ''; ?>>ممتاز - بحالة جيدة جداً</option>
                                                <option value="good" <?php echo ($condition === 'good' || empty($condition)) ? 'selected' : ''; ?>>جيد - به بعض العلامات البسيطة</option>
                                                <option value="fair" <?php echo ($condition === 'fair') ? 'selected' : ''; ?>>مقبول - به علامات استخدام واضحة</option>
                                            </select>
                                            <?php if (!empty($condition_err)) echo '<div class="invalid-feedback">' . sanitize_output($condition_err) . '</div>'; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="description" class="form-label">الوصف <span class="text-danger">*</span></label>
                                    <textarea class="form-control <?php echo (!empty($description_err)) ? 'is-invalid' : ''; ?>" 
                                              id="description" name="description" rows="3"><?php echo sanitize_output($description); ?></textarea>
                                    <?php if (!empty($description_err)) echo '<div class="invalid-feedback">' . sanitize_output($description_err) . '</div>'; ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">التصنيفات <span class="text-danger">*</span></label>
                                    <div class="row">
                                        <?php 
                                        $categories->execute();
                                        if ($categories->rowCount() > 0) {
                                            $count = 0;
                                            while ($row = $categories->fetch(PDO::FETCH_ASSOC)) {
                                                $count++;
                                                $is_checked = in_array($row['id'], $category_ids) ? 'checked' : '';
                                                echo '<div class="col-md-6">';
                                                echo '  <div class="form-check">';
                                                echo '    <input class="form-check-input ' . (!empty($category_err) ? 'is-invalid' : '') . '" type="checkbox" ';
                                                echo '           name="categories[]" id="category' . $count . '" value="' . sanitize_output($row['id']) . '" ' . $is_checked . '>';
                                                echo '    <label class="form-check-label" for="category' . $count . '">' . sanitize_output($row['name']) . '</label>';
                                                echo '  </div>';
                                                echo '</div>';
                                            }
                                        } else {
                                            echo '<div class="col-12"><div class="alert alert-warning mb-0">لا توجد تصنيفات متاحة.</div></div>';
                                        }
                                        ?>
                                    </div>
                                    <?php if (!empty($category_err)) echo '<div class="invalid-feedback d-block">' . sanitize_output($category_err) . '</div>'; ?>
                                    <div class="form-text">اختر تصنيف واحد على الأقل</div>
                                </div>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                    <button type="submit" class="btn btn-primary px-4">
                                        <i class="fas fa-plus me-1"></i> إضافة الكتاب
                                    </button>
                                    <a href="dashboard.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i> إلغاء
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Preview uploaded image
function readURL(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#bookImagePreview').attr('src', e.target.result);
        }
        reader.readAsDataURL(input.files[0]);
    }
}
$("#image").change(function() {
    readURL(this);
});
</script>

<?php
// Include footer at the very end
include 'includes/footer.php';
?>
