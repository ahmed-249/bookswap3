<?php
/**
 * Safety Disclaimer Modal Component
 * 
 * This modal appears after user login to show important safety guidelines
 * for meeting other users in person.
 * 
 * @package BookSwap
 * @version 1.0
 */

// Only show if the session flag is set
if (!isset($_SESSION['show_safety_disclaimer']) || !$_SESSION['show_safety_disclaimer']) {
    return;
}

// Clear the flag so it doesn't show again
unset($_SESSION['show_safety_disclaimer']);
?>

<!-- Safety Disclaimer Modal -->
<div class="modal fade" id="safetyDisclaimerModal" tabindex="-1" aria-labelledby="safetyDisclaimerModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0 bg-warning text-dark">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-10 text-dark rounded-circle d-flex align-items-center justify-content-center me-3 img-40x40">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h5 class="modal-title mb-0" id="safetyDisclaimerModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>تنبيه مهم للأمان
                    </h5>
                </div>
            </div>
            <div class="modal-body py-4">
                <div class="row">
                    <div class="col-12">
                        <!-- Main Disclaimer -->
                        <div class="alert alert-warning border-0 mb-4">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-exclamation-triangle text-warning mt-1 me-2"></i>
                                <div>
                                    <h6 class="alert-heading mb-2">⚠️ تنبيه:</h6>
                                    <p class="mb-0">تطبيق BookSwap لا يتحمل مسؤولية اللقاءات الشخصية بين المستخدمين. برجاء التأكد من أن اللقاء يتم في مكان عام وآمن، ويفضل اصطحاب شخص آخر معك.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Safety Guidelines -->
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="card-title text-primary mb-3">
                                    <i class="fas fa-lock me-2"></i>🔐 أهم الإرشادات:
                                </h6>
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <i class="fas fa-times-circle text-danger me-2"></i>
                                        لا تلتقي في أماكن مغلقة أو خالية.
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        اختار أماكن عامة زي مقهى، مكتبة، مول.
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-users text-info me-2"></i>
                                        لو كنتِ فتاة، يُفضل تكوني بصحبة صديقة أو أحد من العائلة.
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-ban text-warning me-2"></i>
                                        لا تشارك بياناتك الشخصية (رقم البيت، عنوان العمل، الخ).
                                </ul>
                            </div>
                        </div>

                        <!-- Additional Tips -->
                        <div class="mt-4 p-3 border rounded bg-primary-light">
                            <h6 class="text-primary mb-2">
                                <i class="fas fa-lightbulb me-2"></i>نصائح إضافية:
                            </h6>
                            <ul class="list-unstyled mb-0 small">
                                <li class="mb-1">
                                    <i class="fas fa-clock text-muted me-2"></i>
                                    اختر أوقات النهار للقاءات.
                                </li>
                                <li class="mb-1">
                                    <i class="fas fa-phone text-muted me-2"></i>
                                    أخبر صديق أو عائلة عن موعد ومكان اللقاء.
                                </li>
                                <li class="mb-0">
                                    <i class="fas fa-heart text-muted me-2"></i>
                                    ثق بحدسك - إذا شعرت بعدم الراحة، لا تتردد في إلغاء اللقاء.
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <div class="d-grid w-100">
                    <button type="button" id="understandSafetyBtn" class="btn btn-primary btn-lg">
                        <i class="fas fa-check me-2"></i>أفهم، أوافق على هذه الإرشادات
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const safetyModal = new bootstrap.Modal(document.getElementById('safetyDisclaimerModal'));
    safetyModal.show();

    document.getElementById('understandSafetyBtn').addEventListener('click', function(e) {
        e.preventDefault();
        safetyModal.hide();
        fetch('acknowledge_safety_disclaimer.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'acknowledged=1'
        })
        .then(response => response.json())
        .then(data => console.log('Server response:', data))
        .catch(error => {
            console.log('Fetch error:', error);
        });
    });

    document.getElementById('safetyDisclaimerModal').addEventListener('hide.bs.modal', function (event) {
        if (!event.target.querySelector('#understandSafetyBtn').matches(':focus')) {
            event.preventDefault();
        }
    });
});
</script> 