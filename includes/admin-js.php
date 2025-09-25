<?php
/**
 * Admin JavaScript Functions
 * Refactored and optimized for security and maintainability
 * 
 * This file contains all JavaScript functionality for the admin panel.
 * It includes Bootstrap initialization, utility functions, and security measures.
 * 
 * @package BookSwap
 * @version 1.0
 * @author Admin
 */

// Prevent direct access to this file
if (!defined('IN_ADMIN') && basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header('HTTP/1.0 403 Forbidden');
    exit('Access Denied');
}
?>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" 
        integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" 
        crossorigin="anonymous"></script>

<!-- Admin JavaScript Functions -->
<script>
/**
 * Admin JavaScript Module
 * Contains all admin panel functionality
 */
(function() {
    'use strict';
    
    // ========================================
    // CONSTANTS AND CONFIGURATION
    // ========================================
    const CONFIG = {
        ALERT_TIMEOUT: 5000,
        ANIMATION_DURATION: 300,
        API_TIMEOUT: 10000,
        MAX_FILE_SIZE: 5 * 1024 * 1024, // 5MB
        ALLOWED_IMAGE_TYPES: ['image/jpeg', 'image/png', 'image/gif', 'image/webp']
    };
    
    // ========================================
    // UTILITY FUNCTIONS
    // ========================================
    
    /**
     * Escape HTML to prevent XSS attacks
     * @param {string} text - Text to escape
     * @returns {string} Escaped text
     */
    function escapeHtml(text) {
        if (typeof text !== 'string') return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    /**
     * Validate email format
     * @param {string} email - Email to validate
     * @returns {boolean} True if valid
     */
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    /**
     * Validate phone number format (Sudanese format)
     * @param {string} phone - Phone number to validate
     * @returns {boolean} True if valid
     */
    function isValidPhone(phone) {
        const phoneRegex = /^0[1-9][0-9]{8}$/;
        return phoneRegex.test(phone);
    }
    
    /**
     * Show alert message with auto-dismiss
     * @param {string} message - Message to display
     * @param {string} type - Alert type (success, danger, warning, info)
     * @param {number} timeout - Auto-dismiss timeout in milliseconds
     */
    function showAlert(message, type = 'info', timeout = CONFIG.ALERT_TIMEOUT) {
        if (!message) return;
        
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.setAttribute('role', 'alert');
        alertDiv.innerHTML = `
            ${escapeHtml(message)}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        
        // Insert at the top of the container
        const container = document.querySelector('.container') || document.body;
        container.insertBefore(alertDiv, container.firstChild);
        
        // Auto remove after timeout
        if (timeout > 0) {
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    const bsAlert = new bootstrap.Alert(alertDiv);
                    bsAlert.close();
                }
            }, timeout);
        }
        
        // Scroll to top if needed
        alertDiv.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    
    /**
     * Confirm action with custom message
     * @param {string} message - Confirmation message
     * @param {string} title - Modal title
     * @returns {Promise<boolean>} True if confirmed
     */
    function confirmAction(message, title = 'تأكيد الإجراء') {
        return new Promise((resolve) => {
            const modalId = 'confirmModal';
            let modal = document.getElementById(modalId);
            
            // Create modal if it doesn't exist
            if (!modal) {
                modal = document.createElement('div');
                modal.className = 'modal fade';
                modal.id = modalId;
                modal.innerHTML = `
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">${escapeHtml(title)}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p>${escapeHtml(message)}</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                <button type="button" class="btn btn-primary" id="confirmBtn">تأكيد</button>
                            </div>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
            } else {
                // Update existing modal content
                modal.querySelector('.modal-title').textContent = title;
                modal.querySelector('.modal-body p').textContent = message;
            }
            
            const bootstrapModal = new bootstrap.Modal(modal);
            
            // Handle confirm button click
            const confirmBtn = modal.querySelector('#confirmBtn');
            const handleConfirm = () => {
                bootstrapModal.hide();
                resolve(true);
            };
            
            // Handle modal hidden event
            const handleHidden = () => {
                confirmBtn.removeEventListener('click', handleConfirm);
                modal.removeEventListener('hidden.bs.modal', handleHidden);
                resolve(false);
            };
            
            confirmBtn.addEventListener('click', handleConfirm);
            modal.addEventListener('hidden.bs.modal', handleHidden);
            
            bootstrapModal.show();
        });
    }
    
    /**
     * Validate file upload
     * @param {File} file - File to validate
     * @param {Array} allowedTypes - Allowed MIME types
     * @param {number} maxSize - Maximum file size in bytes
     * @returns {Object} Validation result
     */
    function validateFile(file, allowedTypes = CONFIG.ALLOWED_IMAGE_TYPES, maxSize = CONFIG.MAX_FILE_SIZE) {
        const result = { valid: true, message: '' };
        
        if (!file) {
            result.valid = false;
            result.message = 'يرجى اختيار ملف';
            return result;
        }
        
        if (!allowedTypes.includes(file.type)) {
            result.valid = false;
            result.message = 'نوع الملف غير مسموح به';
            return result;
        }
        
        if (file.size > maxSize) {
            result.valid = false;
            result.message = `حجم الملف يجب أن يكون أقل من ${Math.round(maxSize / 1024 / 1024)}MB`;
            return result;
        }
        
        return result;
    }
    
    /**
     * Make AJAX request with error handling
     * @param {string} url - Request URL
     * @param {Object} options - Request options
     * @returns {Promise} Response promise
     */
    function makeRequest(url, options = {}) {
        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            timeout: CONFIG.API_TIMEOUT
        };
        
        const requestOptions = { ...defaultOptions, ...options };
        
        // Add CSRF token if available
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (csrfToken) {
            requestOptions.headers['X-CSRF-Token'] = csrfToken;
        }
        
        return fetch(url, requestOptions)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .catch(error => {
                console.error('Request failed:', error);
                throw error;
            });
    }
    
    // ========================================
    // ADMIN-SPECIFIC FUNCTIONS
    // ========================================
    
    /**
     * Confirm deletion of any item
     * @param {number} itemId - Item ID to delete
     * @param {string} itemName - Item name for confirmation
     * @param {string} itemType - Type of item (user, book, testimonial, etc.)
     * @param {string} deleteUrl - URL to send delete request to
     */
    function confirmDelete(itemId, itemName, itemType, deleteUrl = null) {
        const messages = {
            user: `هل أنت متأكد من حذف المستخدم "${itemName}"؟ سيتم حذف جميع بياناته المرتبطة.`,
            book: `هل أنت متأكد من حذف الكتاب "${itemName}"؟`,
            testimonial: `هل أنت متأكد من حذف الرأي المقدم من "${itemName}"؟`,
            contact_message: `هل أنت متأكد من حذف الرسالة المرسلة من "${itemName}"؟`
        };
        
        const message = messages[itemType] || `هل أنت متأكد من حذف "${itemName}"؟`;
        
        confirmAction(message, 'تأكيد الحذف').then(confirmed => {
            if (confirmed) {
                if (deleteUrl) {
                    // Use AJAX for deletion
                    makeRequest(deleteUrl, {
                        method: 'POST',
                        body: JSON.stringify({ id: itemId, type: itemType })
                    })
                    .then(response => {
                        if (response.success) {
                            showAlert('تم الحذف بنجاح', 'success');
                            // Reload page or remove element
                            setTimeout(() => window.location.reload(), 1000);
                        } else {
                            showAlert(response.message || 'حدث خطأ أثناء الحذف', 'danger');
                        }
                    })
                    .catch(error => {
                        showAlert('حدث خطأ أثناء الحذف', 'danger');
                    });
                } else {
                    // Use form submission
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="id" value="${itemId}">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="item_type" value="${itemType}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            }
        });
    }
    
    /**
     * Confirm rejection of testimonials or contact messages
     * @param {number} itemId - Item ID to reject
     * @param {string} itemName - Item name for confirmation
     * @param {string} itemType - Type of item
     */
    function confirmReject(itemId, itemName, itemType) {
        const messages = {
            testimonial: `هل أنت متأكد من رفض الرأي المقدم من "${itemName}"؟`,
            contact_message: `هل أنت متأكد من رفض الرسالة المرسلة من "${itemName}"؟`
        };
        
        const message = messages[itemType] || `هل أنت متأكد من رفض "${itemName}"؟`;
        
        confirmAction(message, 'تأكيد الرفض').then(confirmed => {
            if (confirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="id" value="${itemId}">
                    <input type="hidden" name="action" value="rejected">
                    <input type="hidden" name="item_type" value="${itemType}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
    
    /**
     * Reset settings to default values
     */
    function resetToDefaults() {
        const defaults = {
            'site_name': 'BookSwap',
            'site_email': 'admin@bookswap.com',
            'items_per_page': '15',
            'enable_registration': '1',
            'enable_testimonials': '1',
            'maintenance_mode': '0',
            'maintenance_message': 'الموقع قيد الصيانة. يرجى المحاولة مرة أخرى لاحقاً.'
        };
        
        confirmAction('هل أنت متأكد من إعادة تعيين جميع الإعدادات للقيم الافتراضية؟', 'إعادة تعيين الإعدادات')
            .then(confirmed => {
                if (confirmed) {
                    // Set default values in form
                    Object.keys(defaults).forEach(key => {
                        const element = document.querySelector(`[name="settings[${key}]"]`);
                        if (element) {
                            element.value = defaults[key];
                        }
                    });
                    
                    showAlert('تم إعادة تعيين الإعدادات للقيم الافتراضية', 'info');
                }
            });
    }
    
    /**
     * Preview settings in a modal
     */
    function previewSettings() {
        const formData = new FormData(document.getElementById('settingsForm'));
        const settings = {};
        
        for (let [key, value] of formData.entries()) {
            if (key.startsWith('settings[')) {
                const settingKey = key.replace('settings[', '').replace(']', '');
                settings[settingKey] = value;
            }
        }
        
        const modalContent = `
            <div class="row">
                <div class="col-md-6">
                    <h6>الإعدادات العامة</h6>
                    <p><strong>اسم الموقع:</strong> ${escapeHtml(settings.site_name || 'غير محدد')}</p>
                    <p><strong>البريد الإلكتروني:</strong> ${escapeHtml(settings.site_email || 'غير محدد')}</p>
                    <p><strong>العناصر في الصفحة:</strong> ${escapeHtml(settings.items_per_page || '15')}</p>
                </div>
                <div class="col-md-6">
                    <h6>ميزات الموقع</h6>
                    <p><strong>التسجيل:</strong> ${settings.enable_registration == '1' ? 'مفعل' : 'معطل'}</p>
                    <p><strong>الآراء:</strong> ${settings.enable_testimonials == '1' ? 'مفعل' : 'معطل'}</p>
                    <p><strong>وضع الصيانة:</strong> ${settings.maintenance_mode == '1' ? 'مفعل' : 'متوقف'}</p>
                </div>
            </div>
            ${settings.maintenance_mode == '1' ? `
            <div class="mt-3">
                <h6>رسالة الصيانة</h6>
                <div class="alert alert-warning">
                    ${escapeHtml(settings.maintenance_message || 'الموقع قيد الصيانة')}
                </div>
            </div>
            ` : ''}
        `;
        
        // Create and show modal
        const modal = document.createElement('div');
        modal.className = 'modal fade';
        modal.id = 'previewModal';
        modal.innerHTML = `
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-eye me-2"></i>معاينة الإعدادات
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        ${modalContent}
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        const bootstrapModal = new bootstrap.Modal(modal);
        bootstrapModal.show();
        
        // Clean up modal after hidden
        modal.addEventListener('hidden.bs.modal', () => {
            modal.remove();
        });
    }
    
    /**
     * Update current time display
     */
    function updateCurrentTime() {
        const timeElement = document.getElementById('current-time');
        if (timeElement) {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            };
            timeElement.textContent = now.toLocaleDateString('ar-EG', options);
        }
    }
    
    // ========================================
    // FORM VALIDATION FUNCTIONS
    // ========================================
    
    /**
     * Validate settings form
     * @param {HTMLFormElement} form - Form to validate
     * @returns {boolean} True if valid
     */
    function validateSettingsForm(form) {
        const siteName = form.querySelector('[name="settings[site_name]"]')?.value.trim();
        const siteEmail = form.querySelector('[name="settings[site_email]"]')?.value.trim();
        const itemsPerPage = parseInt(form.querySelector('[name="settings[items_per_page]"]')?.value);
        
        if (!siteName || siteName.length < 2) {
            showAlert('اسم الموقع يجب أن يكون على الأقل حرفين', 'danger');
            return false;
        }
        
        if (!siteEmail || !isValidEmail(siteEmail)) {
            showAlert('يرجى إدخال بريد إلكتروني صحيح', 'danger');
            return false;
        }
        
        if (isNaN(itemsPerPage) || itemsPerPage < 5 || itemsPerPage > 100) {
            showAlert('عدد العناصر في الصفحة يجب أن يكون بين 5 و 100', 'danger');
            return false;
        }
        
        return true;
    }
    
    /**
     * Validate user form
     * @param {HTMLFormElement} form - Form to validate
     * @returns {boolean} True if valid
     */
    function validateUserForm(form) {
        const username = form.querySelector('[name="username"]')?.value.trim();
        const email = form.querySelector('[name="email"]')?.value.trim();
        const phone = form.querySelector('[name="phone"]')?.value.trim();
        
        if (!username || username.length < 3) {
            showAlert('اسم المستخدم يجب أن يكون على الأقل 3 أحرف', 'danger');
            return false;
        }
        
        if (!email || !isValidEmail(email)) {
            showAlert('يرجى إدخال بريد إلكتروني صحيح', 'danger');
            return false;
        }
        
        if (phone && !isValidPhone(phone)) {
            showAlert('يرجى إدخال رقم هاتف صحيح (10 أرقام)', 'danger');
            return false;
        }
        
        return true;
    }
    
    // ========================================
    // INITIALIZATION
    // ========================================
    
    /**
     * Main initialization function
     */
    function initializeAdmin() {
        // Initialize Bootstrap components
        initializeBootstrapComponents();
        
        // Initialize utility functions
        initializeUtilityFunctions();
        
        // Initialize form validations
        initializeFormValidations();
        
        // Initialize interactive elements
        initializeInteractiveElements();
        
        // Initialize time display
        initializeTimeDisplay();
        
        // Initialize auto-hide alerts
        initializeAutoHideAlerts();
        
        // Initialize modal cleanup and management
        initializeModalManagement();
    }
    
    /**
     * Initialize Bootstrap components
     */
    function initializeBootstrapComponents() {
        // Initialize dropdowns
        const dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
        dropdownElementList.forEach(dropdownToggleEl => {
            new bootstrap.Dropdown(dropdownToggleEl);
        });
        
        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(tooltipTriggerEl => {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Initialize popovers
        const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
        popoverTriggerList.forEach(popoverTriggerEl => {
            new bootstrap.Popover(popoverTriggerEl);
        });
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            const isClickInside = event.target.closest('.dropdown');
            if (!isClickInside) {
                const dropdowns = document.querySelectorAll('.dropdown-menu.show');
                dropdowns.forEach(dropdown => {
                    dropdown.classList.remove('show');
                });
            }
        });
    }
    
    /**
     * Initialize utility functions
     */
    function initializeUtilityFunctions() {
        // Add hover effects to stat cards
        const statCards = document.querySelectorAll('.card[class*="bg-"]');
        statCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
                this.style.transition = 'transform 0.3s ease';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
        
        // Handle edit book button clicks
        document.querySelectorAll('.edit-book-btn').forEach(button => {
            button.addEventListener('click', function() {
                const bookId = this.getAttribute('data-book-id');
                const bookTitle = this.getAttribute('data-book-title');
                const bookAuthor = this.getAttribute('data-book-author');
                const bookStatus = this.getAttribute('data-book-status');
                const bookCondition = this.getAttribute('data-book-condition');
                
                // Set values in the form
                const editBookId = document.getElementById('editBookId');
                const editTitle = document.getElementById('editTitle');
                const editAuthor = document.getElementById('editAuthor');
                const editStatus = document.getElementById('editStatus');
                const editCondition = document.getElementById('editCondition');
                
                if (editBookId) editBookId.value = bookId;
                if (editTitle) editTitle.value = bookTitle;
                if (editAuthor) editAuthor.value = bookAuthor;
                if (editStatus) editStatus.value = bookStatus;
                if (editCondition) editCondition.value = bookCondition;
                
                // Show the modal
                const modal = new bootstrap.Modal(document.getElementById('editBookModal'));
                modal.show();
            });
        });
    }
    
    /**
     * Initialize form validations
     */
    function initializeFormValidations() {
        // Settings form validation
        const settingsForm = document.getElementById('settingsForm');
        if (settingsForm) {
            settingsForm.addEventListener('submit', function(e) {
                if (!validateSettingsForm(this)) {
                    e.preventDefault();
                }
            });
        }
        
        // User form validation
        const userForm = document.querySelector('form[name="toggleRoleForm"]');
        if (userForm) {
            userForm.addEventListener('submit', function(e) {
                const button = this.querySelector('button[name="toggle_role"]');
                const isAdmin = button.classList.contains('btn-success');
                const action = isAdmin ? 'إلغاء صلاحيات المدير' : 'منح صلاحيات المدير';
                
                if (!confirm(`هل أنت متأكد من ${action} لهذا المستخدم؟`)) {
                    e.preventDefault();
                }
            });
        }
    }
    
    /**
     * Initialize interactive elements
     */
    function initializeInteractiveElements() {
        // This function can be used for additional interactive elements
        // that are not covered by other initialization functions
    }
    
    /**
     * Initialize time display
     */
    function initializeTimeDisplay() {
        updateCurrentTime();
        setInterval(updateCurrentTime, 1000);
    }
    
    /**
     * Initialize auto-hide alerts
     */
    function initializeAutoHideAlerts() {
        window.setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, CONFIG.ALERT_TIMEOUT);
    }
    
    /**
     * Initialize modal cleanup and management
     */
    function initializeModalManagement() {
        // Global modal cleanup function
        window.cleanupModal = function(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                const bootstrapModal = bootstrap.Modal.getInstance(modal);
                if (bootstrapModal) {
                    bootstrapModal.hide();
                }
                
                // Remove modal backdrop
                const backdrop = document.querySelector('.modal-backdrop');
                if (backdrop) {
                    backdrop.remove();
                }
                
                // Remove modal-open class from body
                document.body.classList.remove('modal-open');
                document.body.style.paddingRight = '';
                
                // Reset form if exists
                const form = modal.querySelector('form');
                if (form) {
                    form.reset();
                    
                    // Clear validation states
                    const inputs = form.querySelectorAll('.is-invalid');
                    inputs.forEach(input => input.classList.remove('is-invalid'));
                }
            }
        };
        
        // Handle all modal hidden events
        document.addEventListener('hidden.bs.modal', function(event) {
            const modal = event.target;
            
            // Remove modal backdrop
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.remove();
            }
            
            // Remove modal-open class from body
            document.body.classList.remove('modal-open');
            document.body.style.paddingRight = '';
            
            // Reset form if exists
            const form = modal.querySelector('form');
            if (form) {
                form.reset();
                
                // Clear validation states
                const inputs = form.querySelectorAll('.is-invalid');
                inputs.forEach(input => input.classList.remove('is-invalid'));
            }
        });
        
        // Handle escape key for all modals
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const openModals = document.querySelectorAll('.modal.show');
                openModals.forEach(modal => {
                    const bootstrapModal = bootstrap.Modal.getInstance(modal);
                    if (bootstrapModal) {
                        bootstrapModal.hide();
                    }
                });
            }
        });
        
        // Handle backdrop clicks for all modals
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                const bootstrapModal = bootstrap.Modal.getInstance(e.target);
                if (bootstrapModal) {
                    bootstrapModal.hide();
                }
            }
        });
    }
    
    // ========================================
    // EXPOSE FUNCTIONS TO GLOBAL SCOPE
    // ========================================
    
    // Expose functions that need to be called from HTML
    window.confirmDelete = confirmDelete;
    window.confirmReject = confirmReject;
    window.resetToDefaults = resetToDefaults;
    window.previewSettings = previewSettings;
    window.showAlert = showAlert;
    window.validateFile = validateFile;
    window.cleanupModal = window.cleanupModal || function(modalId) {
        // Fallback cleanup function
        const modal = document.getElementById(modalId);
        if (modal) {
            const bootstrapModal = bootstrap.Modal.getInstance(modal);
            if (bootstrapModal) {
                bootstrapModal.hide();
            }
        }
        
        // Remove modal backdrop
        const backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) {
            backdrop.remove();
        }
        
        // Remove modal-open class from body
        document.body.classList.remove('modal-open');
        document.body.style.paddingRight = '';
    };
    
    // ========================================
    // START INITIALIZATION
    // ========================================
    
    // Initialize when DOM is loaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeAdmin);
    } else {
        initializeAdmin();
    }
    
})();
</script>

 