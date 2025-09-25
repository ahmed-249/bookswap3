<?php
// =============================
// Edit Book Page
// =============================
// Allows a user to edit their book's details
// =============================

// -----------------------------
// Includes & Auth
// -----------------------------
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'models/Book.php';
require_once 'models/Category.php';
require_once 'models/City.php';

// Redirect to login if not logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

// -----------------------------
// DB Connection & Models
// -----------------------------
$db = get_database_connection();
$book = new Book($db);
$category = new Category($db);
$city = new City($db);

// -----------------------------
// Book ID & Ownership Check
// -----------------------------
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: my_books.php');
    exit();
}
$book_id = $_GET['id'];
if (!$book->getById($book_id)) {
    $_SESSION['error'] = "الكتاب غير موجود.";
    header('Location: my_books.php');
    exit();
}
if ($book->user_id != get_user_id()) {
    $_SESSION['error'] = "ليس لديك صلاحية لتعديل هذا الكتاب.";
    header('Location: my_books.php');
    exit();
}

// -----------------------------
// Dropdown Data
// -----------------------------
$categories = $category->read();
$book_categories = explode(',', $book->category_ids);
$cities = $city->read();
$current_city_id = $book->city_id ?? null;

// -----------------------------
// Form Variables
// -----------------------------
$title = $book->title;
$author = $book->author;
$pages = $book->pages;
$description = $book->description;
$condition = $book->condition;
$status = $book->status;
$current_image = $book->image_path;

// -----------------------------
// Handle Form Submission
// -----------------------------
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
    // Handle image upload if a new image is provided
    if (isset($_FILES["image"]) && $_FILES["image"]["error"] == 0) {
        $allowed = [
            "jpg" => "image/jpg", 
            "jpeg" => "image/jpeg", 
            "gif" => "image/gif", 
            "png" => "image/png",
            "jfif" => "image/jfif",
            "webp" => "image/webp"
        ];
        $filename = $_FILES["image"]["name"];
        $filetype = $_FILES["image"]["type"];
        $filesize = $_FILES["image"]["size"];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if (!array_key_exists(strtolower($ext), $allowed)) {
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
                $image_path = $upload_path;
                if (!empty($current_image) && $current_image != 'assets/default/defualt_profile.jpg' && file_exists($current_image)) {
                    unlink($current_image);
                }
            } else {
                $image_err = "حدث خطأ أثناء رفع الصورة.";
            }
        }
    } else {
        $image_path = $current_image;
    }
    // Check input errors before updating in database
    if (empty($title_err) && empty($author_err) && empty($description_err) && 
        empty($condition_err) && empty($pages_err) && empty($image_err) && empty($category_err)) {
        $book->title = $title;
        $book->author = $author;
        $book->description = $description;
        $book->condition = $condition;
        $book->pages = $pages;
        $book->status = $_POST["status"] ?? 'available';
        $book->image_path = $image_path;
        if ($book->update()) {
            $book->deleteAllCategories($book_id);
            $book->addCategories($book_id, $category_ids);
            if (isset($_POST['city_id']) && is_numeric($_POST['city_id'])) {
                $user_id = get_user_id();
                $city_id = (int)$_POST['city_id'];
                $update_user = $db->prepare("UPDATE users SET city_id = :city_id, updated_at = NOW() WHERE id = :user_id");
                $update_user->bindParam(':city_id', $city_id, PDO::PARAM_INT);
                $update_user->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $update_user->execute();
            }
            $_SESSION['success'] = "تم تحديث بيانات الكتاب بنجاح.";
            header("Location: my_books.php");
            exit();
        } else {
            $update_err = "حدث خطأ أثناء تحديث الكتاب. يرجى المحاولة مرة أخرى لاحقاً.";
        }
    }
}

// -----------------------------
// Page Title & Header
// -----------------------------
$page_title = "تعديل كتاب";
include 'includes/header.php';
?>



<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="edit-book-card card shadow">
                <div class="card-header">
                    <span class="edit-book-section-title"><i class="fas fa-edit me-2"></i>تعديل كتاب</span>
                </div>
                <div class="card-body">
                    <?php 
                    // Display error message
                    if (!empty($update_err)) {
                        echo '<div class="alert alert-danger">' . $update_err . '</div>';
                    }
                    ?>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $book_id; ?>" method="post" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3 text-center">
                                    <img src="<?php echo !empty($current_image) ? htmlspecialchars($current_image) : 'assets/default/defualt_profile.jpg'; ?>" 
                                         class="img-thumbnail mb-3" 
                                         id="bookImagePreview" 
                                         class="img-200x280"
                                         alt="صورة الغلاف">
                                    <div class="mb-3">
                                        <label for="image" class="form-label">صورة الكتاب</label>
                                        <input type="file" class="form-control <?php echo (!empty($image_err)) ? 'is-invalid' : ''; ?>" 
                                               id="image" name="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/jfif,image/webp">
                                        <?php if (!empty($image_err)) echo '<div class="invalid-feedback">' . $image_err . '</div>'; ?>
                                        <div class="form-text">اترك الحال فارغاً للحفاظ على الصورة الحالية</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="title" class="form-label">عنوان الكتاب <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?php echo (!empty($title_err)) ? 'is-invalid' : ''; ?>" 
                                           id="title" name="title" value="<?php echo htmlspecialchars($title); ?>">
                                    <?php if (!empty($title_err)) echo '<div class="invalid-feedback">' . $title_err . '</div>'; ?>
                                </div>
                                <div class="mb-3">
                                    <label for="author" class="form-label">المؤلف <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?php echo (!empty($author_err)) ? 'is-invalid' : ''; ?>" 
                                           id="author" name="author" value="<?php echo htmlspecialchars($author); ?>">
                                    <?php if (!empty($author_err)) echo '<div class="invalid-feedback">' . $author_err . '</div>'; ?>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="pages" class="form-label">عدد الصفحات <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control <?php echo (!empty($pages_err)) ? 'is-invalid' : ''; ?>" 
                                                   id="pages" name="pages" min="1" required
                                                   value="<?php echo isset($pages) ? htmlspecialchars($pages) : ''; ?>">
                                            <?php if (!empty($pages_err)) echo '<div class="invalid-feedback">' . $pages_err . '</div>'; ?>
                                            <div class="form-text">عدد الصفحات الحالي: <?php echo isset($pages) ? htmlspecialchars($pages) : 'غير محدد'; ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="condition" class="form-label">حالة الكتاب <span class="text-danger">*</span></label>
                                            <select class="form-select <?php echo (!empty($condition_err)) ? 'is-invalid' : ''; ?>" 
                                                    id="condition" name="condition">
                                                <option value="">اختر حالة الكتاب</option>
                                                <option value="new" <?php echo ($condition == 'new') ? 'selected' : ''; ?>>جديد</option>
                                                <option value="excellent" <?php echo ($condition == 'excellent') ? 'selected' : ''; ?>>ممتاز</option>
                                                <option value="good" <?php echo ($condition == 'good' || empty($condition)) ? 'selected' : ''; ?>>جيد</option>
                                                <option value="fair" <?php echo ($condition == 'fair') ? 'selected' : ''; ?>>متوسط</option>
                                            </select>
                                            <?php if (!empty($condition_err)) echo '<div class="invalid-feedback">' . $condition_err . '</div>'; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="status" class="form-label">حالة التوفر <span class="text-danger">*</span></label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="available" <?php echo ($status == 'available' || empty($status)) ? 'selected' : ''; ?>>متاح للتبادل</option>
                                        <option value="exchanged" <?php echo ($status == 'exchanged') ? 'selected' : ''; ?>>تم التبادل</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="city_id" class="form-label">المدينة</label>
                                    <select class="form-select" id="city_id" name="city_id">
                                        <option value="">اختر المدينة</option>
                                        <?php if ($cities->rowCount() > 0): ?>
                                            <?php while ($row = $cities->fetch(PDO::FETCH_ASSOC)): ?>
                                                <option value="<?php echo $row['id']; ?>" <?php echo ($current_city_id == $row['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($row['name']); ?></option>
                                            <?php endwhile; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="description" class="form-label">الوصف <span class="text-danger">*</span></label>
                                    <textarea class="form-control <?php echo (!empty($description_err)) ? 'is-invalid' : ''; ?>" 
                                              id="description" name="description" rows="5"><?php echo htmlspecialchars($description); ?></textarea>
                                    <?php if (!empty($description_err)) echo '<div class="invalid-feedback">' . $description_err . '</div>'; ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">التصنيفات <span class="text-danger">*</span></label>
                                    <div class="row">
                                        <?php 
                                        $categories->execute();
                                        if ($categories->rowCount() > 0) {
                                            $count = 0;
                                            $book_categories_str = array_map('strval', $book_categories);
                                            while ($row = $categories->fetch(PDO::FETCH_ASSOC)):
                                                $is_checked = in_array((string)$row['id'], $book_categories_str, true) ? 'checked' : '';
                                        ?>
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" 
                                                           name="categories[]" 
                                                           value="<?php echo $row['id']; ?>" 
                                                           id="category_<?php echo $row['id']; ?>"
                                                           <?php echo $is_checked; ?>>
                                                    <label class="form-check-label" for="category_<?php echo $row['id']; ?>">
                                                        <?php echo htmlspecialchars($row['name']); ?>
                                                    </label>
                                                </div>
                                            </div>
                                        <?php 
                                            endwhile;
                                        } else {
                                            echo '<div class="col-12"><div class="alert alert-warning mb-0">لا توجد تصنيفات متاحة.</div></div>';
                                        }
                                        ?>
                                    </div>
                                    <?php if (!empty($category_err)) echo '<div class="invalid-feedback d-block">' . $category_err . '</div>'; ?>
                                    <div class="form-text">اختر تصنيف واحد على الأقل</div>
                                </div>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                    <button type="submit" class="btn btn-primary px-4">
                                        <i class="fas fa-save me-1"></i> حفظ التغييرات
                                    </button>
                                    <a href="my_books.php" class="btn btn-outline-secondary">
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
// Show image preview when a new image is selected
$("#image").change(function() {
    readURL(this);
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
