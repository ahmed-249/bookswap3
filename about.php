<?php
/**
 * About Page for BookSwap
 * 
 * Provides information about the platform, its mission, team, and a contact form.
 */
// Start session at the very top
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

ensure_session_started();
?>

<!-- ================= HERO SECTION ================= -->
<section class="about-hero enhanced-hero py-5 bg-light position-relative overflow-hidden">
    <div class="animated-bg"></div>
            <div class="container position-relative container-z2">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h1 class="display-4 fw-bold mb-3">عن BookSwap</h1>
                <p class="lead mb-2">منصة تبادل الكتب الأولى في السودان التي تجمع محبي القراءة في مجتمع واحد</p>
                <p class="hero-tagline text-muted mb-4">شارك شغفك بالقراءة، واكتشف عالماً جديداً من الكتب والأصدقاء.</p>
                <div class="d-flex gap-3 mt-4 flex-wrap">
                    <a href="books.php" class="btn btn-primary btn-lg px-5 shadow-lg hero-cta">
                        <i class="fas fa-book-open me-2"></i> تصفح الكتب
                    </a>
                    <?php if (!is_logged_in()): ?>
                    <a href="register.php" class="btn btn-outline-light btn-lg px-5 shadow-lg hero-cta hero-cta-outline">
                        <i class="fas fa-user-plus me-2"></i> انضم إلينا
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 position-relative">
                <div class="scroll-text-container">
                    <div class="scroll-text-content">
                        <div class="scroll-text-item">
                            <i class="fas fa-book-open text-primary mb-3"></i>
                            <h3>منصة تبادل الكتب الأولى في السودان</h3>
                            <p>انضم إلى مجتمع القراء وابدأ رحلتك في عالم المعرفة</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-users text-success mb-3"></i>
                            <h3>مجتمع نشط من محبي القراءة</h3>
                            <p>تواصل مع آلاف القراء وشارك شغفك بالكتب</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-shield-alt text-info mb-3"></i>
                            <h3>تبادل آمن وموثوق</h3>
                            <p>نظام تقييم متطور لضمان تجربة آمنة للجميع</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-gift text-warning mb-3"></i>
                            <h3>مجاني بالكامل</h3>
                            <p>لا توجد رسوم اشتراك أو عمولات على التبادل</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-globe text-danger mb-3"></i>
                            <h3>في جميع أنحاء السودان</h3>
                            <p>خدمة متاحة في جميع المدن والمناطق</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-search text-primary mb-3"></i>
                            <h3>بحث متقدم عن الكتب</h3>
                            <p>ابحث عن الكتب حسب التصنيف والمؤلف والمدينة</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-mobile-alt text-success mb-3"></i>
                            <h3>واجهة سهلة الاستخدام</h3>
                            <p>تصميم متجاوب يعمل على جميع الأجهزة</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-comments text-info mb-3"></i>
                            <h3>تواصل مباشر</h3>
                            <p>تواصل مع مالكي الكتب مباشرة عبر المنصة</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-star text-warning mb-3"></i>
                            <h3>نظام تقييم متطور</h3>
                            <p>قيّم الأعضاء واقرأ تجارب الآخرين</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-clock text-danger mb-3"></i>
                            <h3>متاح على مدار الساعة</h3>
                            <p>تصفح وتبادل الكتب في أي وقت تريده</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-heart text-primary mb-3"></i>
                            <h3>حافظ على البيئة</h3>
                            <p>ساعد في تقليل استهلاك الورق وإعادة تدوير الكتب</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-graduation-cap text-success mb-3"></i>
                            <h3>تعلم من الآخرين</h3>
                            <p>اكتشف كتب جديدة وتوصيات من القراء</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-handshake text-info mb-3"></i>
                            <h3>بناء الصداقات</h3>
                            <p>تعرف على أشخاص جدد يشاركونك نفس الاهتمامات</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-lightbulb text-warning mb-3"></i>
                            <h3>أفكار مبتكرة</h3>
                            <p>اكتشف طرق جديدة لتنظيم وتصنيف مكتبتك</p>
                        </div>
                        <div class="scroll-text-item">
                            <i class="fas fa-trophy text-danger mb-3"></i>
                            <h3>انضم للفائزين</h3>
                            <p>احصل على شهادات وجوائز للمستخدمين النشطين</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ================= ABOUT SECTION ================= -->
<section class="about-section py-5">
    <div class="container">
        <div class="row g-4 justify-content-center">
            <!-- Vision Card -->
            <div class="col-lg-6">
                <div class="card h-100 border-0 shadow-sm hover-shadow transition-all">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center mb-4">
                            <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3 img-60x60">
                                <i class="fas fa-eye fa-2x"></i>
                            </div>
                            <h2 class="h4 fw-bold mb-0">رؤيتنا</h2>
                        </div>
                        <p class="text-muted mb-0">
                            أن نكون المنصة الرائدة في السودان لتبادل الكتب، ونشر المعرفة، وبناء مجتمع قارئ وواعٍ يساهم في تنمية الفرد والمجتمع.
                        </p>
                    </div>
                </div>
            </div>
            <!-- Mission Card -->
            <div class="col-lg-6">
                <div class="card h-100 border-0 shadow-sm hover-shadow transition-all">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center mb-4">
                            <div class="icon-box bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center me-3 img-60x60">
                                <i class="fas fa-bullseye fa-2x"></i>
                            </div>
                            <h2 class="h4 fw-bold mb-0">مهمتنا</h2>
                        </div>
                        <p class="text-muted mb-0">
                            نهدف إلى تشجيع ثقافة القراءة وتبادل الكتب بين أفراد المجتمع السوداني، وجعل الكتب في متناول الجميع بطرق مبتكرة ومستدامة.
                        </p>
                    </div>
                </div>
            </div>
            <!-- How It Works Card -->
            <div class="col-12">
                <div class="card border-0 shadow-sm hover-shadow transition-all mb-4">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-5">
                            <h2 class="h3 fw-bold mb-3">كيف يعمل BookSwap؟</h2>
                            <div class="section-divider mx-auto"></div>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="text-center p-4 h-100 bg-light rounded-3">
                                    <div class="step-icon mx-auto mb-4">
                                        <i class="fas fa-user-plus fa-2x text-primary"></i>
                                        <span class="step-number">1</span>
                                    </div>
                                    <h4 class="h5 fw-bold mb-3">انشئ حسابك</h4>
                                    <p class="text-muted mb-0">سجل في الموقع وأكمل ملفك الشخصي لتبدأ رحلتك معنا في عالم تبادل الكتب.</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center p-4 h-100 bg-light rounded-3">
                                    <div class="step-icon mx-auto mb-4">
                                        <i class="fas fa-book fa-2x text-primary"></i>
                                        <span class="step-number">2</span>
                                    </div>
                                    <h4 class="h5 fw-bold mb-3">أضف كتبك</h4>
                                    <p class="text-muted mb-0">قم برفع الكتب التي ترغب في مشاركتها مع الآخرين من خلال واجهة سهلة الاستخدام.</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center p-4 h-100 bg-light rounded-3">
                                    <div class="step-icon mx-auto mb-4">
                                        <i class="fas fa-exchange-alt fa-2x text-primary"></i>
                                        <span class="step-number">3</span>
                                    </div>
                                    <h4 class="h5 fw-bold mb-3">ابدأ التبادل</h4>
                                    <p class="text-muted mb-0">تواصل مع الأعضاء وابدأ تبادل الكتب بكل سهولة وأمان.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Why Choose Us Card -->
            <div class="col-12">
                <div class="card border-0 shadow-sm hover-shadow transition-all">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-5">
                            <h2 class="h3 fw-bold mb-3">لماذا تختار BookSwap؟</h2>
                            <div class="section-divider mx-auto"></div>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-3 col-6">
                                <div class="text-center p-4 h-100 bg-light rounded-3">
                                    <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3 img-70x70">
                                        <i class="fas fa-book-reader fa-2x"></i>
                                    </div>
                                    <h4 class="h5 fw-bold mb-2">مجاني بالكامل</h4>
                                    <p class="text-muted small mb-0">لا توجد رسوم اشتراك أو عمولات على التبادل.</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="text-center p-4 h-100 bg-light rounded-3">
                                    <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3 img-70x70">
                                        <i class="fas fa-shield-alt fa-2x"></i>
                                    </div>
                                    <h4 class="h5 fw-bold mb-2">آمن وسهل</h4>
                                    <p class="text-muted small mb-0">نظام تقييم وملاحظات لضمان تجربة آمنة للجميع.</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="text-center p-4 h-100 bg-light rounded-3">
                                    <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3 img-70x70">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                    <h4 class="h5 fw-bold mb-2">مجتمع نشط</h4>
                                    <p class="text-muted small mb-0">انضم إلى آلاف القراء المهتمين بتبادل الكتب.</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="text-center p-4 h-100 bg-light rounded-3">
                                    <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3 img-70x70">
                                        <i class="fas fa-headset fa-2x"></i>
                                    </div>
                                    <h4 class="h5 fw-bold mb-2">دعم فني</h4>
                                    <p class="text-muted small mb-0">فريق دعم فني متاح لمساعدتك في أي استفسار.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- ================= TEAM SECTION ================= -->
        <div class="card border-0 shadow-sm mb-5">
            <div class="card-body p-4 p-md-5">
                <h2 class="fw-bold mb-4 text-center">فريق العمل</h2>
                <div class="section-divider mb-5"></div>
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="team-member text-center">
                            <div class="team-img mb-3 mx-auto">
                                <img src="assets/team/team1.jpg" alt="Team Member" class="rounded-circle img-fluid">
                            </div>
                            <h4 class="h5 mb-1"><?= sanitize_output('أحمد عديل') ?></h4>
                            <p class="text-muted mb-2"><?= sanitize_output('المؤسس والمدير التنفيذي') ?></p>
                            <div class="social-links">
                                <a href="#" class="text-primary me-2"><i class="fab fa-twitter"></i></a>
                                <a href="#" class="text-primary me-2"><i class="fab fa-linkedin"></i></a>
                                <a href="#" class="text-primary"><i class="fas fa-envelope"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="team-member text-center">
                            <div class="team-img mb-3 mx-auto">
                                <img src="assets/team/team2.jpg" alt="Team Member" class="rounded-circle img-fluid">
                            </div>
                            <h4 class="h5 mb-1"><?= sanitize_output('سارة محمد') ?></h4>
                            <p class="text-muted mb-2"><?= sanitize_output('رئيسة قسم التطوير') ?></p>
                            <div class="social-links">
                                <a href="#" class="text-primary me-2"><i class="fab fa-twitter"></i></a>
                                <a href="#" class="text-primary me-2"><i class="fab fa-linkedin"></i></a>
                                <a href="#" class="text-primary"><i class="fas fa-envelope"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="team-member text-center">
                            <div class="team-img mb-3 mx-auto">
                                <img src="assets/team/team3.jpg" alt="Team Member" class="rounded-circle img-fluid">
                            </div>
                            <h4 class="h5 mb-1"><?= sanitize_output('عمر خالد') ?></h4>
                            <p class="text-muted mb-2"><?= sanitize_output('مدير العلاقات المجتمعية') ?></p>
                            <div class="social-links">
                                <a href="#" class="text-primary me-2"><i class="fab fa-twitter"></i></a>
                                <a href="#" class="text-primary me-2"><i class="fab fa-linkedin"></i></a>
                                <a href="#" class="text-primary"><i class="fas fa-envelope"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- ================= CONTACT FORM SECTION ================= -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h2 class="fw-bold mb-4 text-center">تواصل معنا</h2>
                <div class="section-divider mb-5"></div>
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <!-- Contact form is handled via AJAX (process_contact.php) -->
                        <form id="contactForm" novalidate>
                            <div id="formMessages" class="d-none"></div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="name" class="form-label">الاسم الكامل</label>
                                        <input type="text" class="form-control form-control-lg" id="name" name="name" required>
                                        <div class="invalid-feedback" id="nameError"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="email" class="form-label">البريد الإلكتروني</label>
                                        <input type="email" class="form-control form-control-lg" id="email" name="email" required>
                                        <div class="invalid-feedback" id="emailError"></div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group mb-3">
                                        <label for="subject" class="form-label">الموضوع</label>
                                        <input type="text" class="form-control form-control-lg" id="subject" name="subject" required>
                                        <div class="invalid-feedback" id="subjectError"></div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group mb-4">
                                        <label for="message" class="form-label">الرسالة</label>
                                        <textarea class="form-control form-control-lg" id="message" name="message" rows="5" required></textarea>
                                        <div class="invalid-feedback" id="messageError"></div>
                                    </div>
                                </div>
                                <div class="col-12 text-center">
                                    <button type="submit" class="btn btn-primary btn-lg px-5" id="submitBtn">
                                        <span class="spinner-border spinner-border-sm d-none" id="spinner" role="status" aria-hidden="true"></span>
                                        <span id="btnText">
                                            <i class="fas fa-paper-plane me-2"></i> إرسال الرسالة
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </form>
                        <!-- Contact form JS/AJAX logic remains unchanged -->
                        <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const form = document.getElementById('contactForm');
                            const submitBtn = document.getElementById('submitBtn');
                            const spinner = document.getElementById('spinner');
                            const btnText = document.getElementById('btnText');
                            const formMessages = document.getElementById('formMessages');
                            
                            form.addEventListener('submit', function(e) {
                                e.preventDefault();
                                
                                // Reset previous states
                                document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
                                document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
                                
                                // Show loading state
                                submitBtn.disabled = true;
                                spinner.classList.remove('d-none');
                                btnText.innerHTML = 'جاري الإرسال...';
                                
                                // Get form data
                                const formData = new FormData(form);
                                
                                // Send AJAX request
                                fetch('process_contact.php', {
                                    method: 'POST',
                                    body: formData
                                })
                                .then(response => response.json())
                                .then(data => {
                                    // Handle response
                                    if (data.success) {
                                        // Show success message
                                        formMessages.className = 'alert alert-success';
                                        formMessages.textContent = data.message;
                                        formMessages.classList.remove('d-none');
                                        
                                        // Reset form
                                        form.reset();
                                        
                                        // Hide success message after 5 seconds
                                        setTimeout(() => {
                                            formMessages.classList.add('d-none');
                                        }, 5000);
                                    } else {
                                        // Show error message
                                        formMessages.className = 'alert alert-danger';
                                        formMessages.textContent = data.message || 'حدث خطأ أثناء إرسال الرسالة';
                                        formMessages.classList.remove('d-none');
                                        
                                        // Display validation errors
                                        if (data.errors) {
                                            Object.entries(data.errors).forEach(([field, message]) => {
                                                const input = document.querySelector(`[name="${field}"]`);
                                                const errorEl = document.getElementById(`${field}Error`);
                                                
                                                if (input && errorEl) {
                                                    input.classList.add('is-invalid');
                                                    errorEl.textContent = message;
                                                }
                                            });
                                        }
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    formMessages.className = 'alert alert-danger';
                                    formMessages.textContent = 'حدث خطأ غير متوقع. يرجى المحاولة مرة أخرى لاحقاً.';
                                    formMessages.classList.remove('d-none');
                                })
                                .finally(() => {
                                    // Reset button state
                                    submitBtn.disabled = false;
                                    spinner.classList.add('d-none');
                                    btnText.innerHTML = '<i class="fas fa-paper-plane me-2"></i> إرسال الرسالة';
                                    
                                    // Scroll to messages if there are any
                                    if (!formMessages.classList.contains('d-none')) {
                                        formMessages.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                    }
                                });
                            });
                        });
                        </script>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    position: relative;
    display: inline-block;
    border-radius: 2rem;
    box-shadow: 0 8px 32px rgba(0,0,0,0.10);
    overflow: visible;
    background: #fff;
    padding: 1rem;
    margin-top: 1rem;
    max-width: 420px;
}
.hero-img-effect {
    border-radius: 1.5rem;
    box-shadow: 0 8px 32px rgba(13,110,253,0.10);
    transform: translateY(0) scale(1);
    transition: transform 0.4s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
}
.hero-img-wrapper:hover .hero-img-effect {
    transform: translateY(-8px) scale(1.03) rotate(-1deg);
    box-shadow: 0 16px 48px rgba(13,110,253,0.18);
}
.hero-quote {
    position: absolute;
    bottom: -32px;
    left: 50%;
    transform: translateX(-50%);
    background: #fff;
    color: #0d6efd;
    border-radius: 1.5rem;
    padding: 0.75rem 1.5rem;
    font-size: 1rem;
    font-weight: 500;
    box-shadow: 0 4px 16px rgba(13,110,253,0.10);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-width: 220px;
    max-width: 90%;
    z-index: 3;
    text-align: center;
}
.hero-quote i {
    color: #0d6efd;
    opacity: 0.7;
}
@media (max-width: 991.98px) {
    .enhanced-hero { padding: 3rem 0; }
    .hero-img-wrapper { max-width: 320px; }
}
@media (max-width: 767.98px) {
    .enhanced-hero { text-align: center; }
    .hero-img-wrapper { margin: 2rem auto 0; }
    .hero-quote { font-size: 0.95rem; padding: 0.5rem 1rem; }
}
</style>

<?php
// Include the footer at the very end
require_once 'includes/footer.php';
?>
