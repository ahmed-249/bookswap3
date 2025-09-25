<?php
/**
 * Universal Delete Confirmation Modal
 * Supports books, users, categories, testimonials, etc.
 * Usage: Set $item_id, $item_name, $delete_url, $item_type before including this file.
 */

if (!isset($item_id) || !is_numeric($item_id)) $item_id = 0;
if (!isset($item_name) || empty(trim($item_name))) $item_name = '';
if (!isset($delete_url) || empty(trim($delete_url))) $delete_url = '#';
if (!isset($item_type) || empty(trim($item_type))) $item_type = 'عنصر';

$sanitized_item_id = (int)$item_id;
$sanitized_item_name = htmlspecialchars(trim($item_name), ENT_QUOTES, 'UTF-8');
$sanitized_delete_url = htmlspecialchars(trim($delete_url), ENT_QUOTES, 'UTF-8');
$sanitized_item_type = htmlspecialchars(trim($item_type), ENT_QUOTES, 'UTF-8');
$modal_id = 'deleteModal';
?>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="<?= $modal_id ?>" tabindex="-1" aria-labelledby="<?= $modal_id ?>Label" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-0 pb-0 bg-danger text-white">
        <div class="d-flex align-items-center">
          <div class="bg-white bg-opacity-10 text-white rounded-circle d-flex align-items-center justify-content-center me-3 img-40x40">
            <i class="fas fa-exclamation-triangle"></i>
          </div>
          <h5 class="modal-title mb-0" id="<?= $modal_id ?>Label">
            <i class="fas fa-exclamation-triangle me-2"></i>تأكيد الحذف
          </h5>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body py-4">
        <div class="d-flex align-items-start">
          <i class="fas fa-info-circle text-warning mt-1 me-2"></i>
          <div>
            <p class="mb-0">هل أنت متأكد من رغبتك في حذف هذا <?= $sanitized_item_type ?>؟</p>
            <p class="text-muted small mt-2 mb-0">
              <i class="fas fa-exclamation-circle me-1"></i>
              سيتم حذف <?= $sanitized_item_type ?> نهائياً ولا يمكن استرجاعه لاحقاً.
            </p>
          </div>
        </div>
        <div class="mt-3 p-3 border rounded bg-light">
          <h6 class="mb-0 text-primary item-name"><?= $sanitized_item_name ?></h6>
          <small class="text-muted item-details"></small>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">
          <i class="fas fa-times me-1"></i> إلغاء
        </button>
        <button type="button" id="confirmDeleteBtn" class="btn btn-danger px-4">
          <i class="fas fa-trash-alt me-1"></i> نعم، احذف
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Hidden form for delete submission -->
<form id="deleteForm" method="POST" action="<?= $sanitized_delete_url ?>" class="contact-fields-hidden">
  <input type="hidden" name="item_id" value="<?= $sanitized_item_id ?>">
  <input type="hidden" name="item_type" value="<?= $sanitized_item_type ?>">
  <input type="hidden" name="csrf_token" value="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
  <!-- Additional hidden fields will be added dynamically -->
</form>

<script>
(function() {
  'use strict';
  document.addEventListener('DOMContentLoaded', function() {
    const modalId = '<?= $modal_id ?>';
    const deleteModal = document.getElementById(modalId);
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const deleteForm = document.getElementById('deleteForm');
    if (!deleteModal || !confirmDeleteBtn || !deleteForm) return;
    let isProcessing = false;
    deleteModal.addEventListener('show.bs.modal', function (event) {
      const button = event.relatedTarget;
      // Update item name
      if (button && button.hasAttribute('data-item-name')) {
        const itemName = button.getAttribute('data-item-name');
        const nameElement = deleteModal.querySelector('.item-name');
        if (itemName && nameElement) nameElement.textContent = itemName;
      }
      // Update item ID
      if (button && button.hasAttribute('data-item-id')) {
        const itemId = button.getAttribute('data-item-id');
        const itemIdInput = deleteForm.querySelector('input[name="item_id"]');
        if (itemId && itemIdInput) itemIdInput.value = itemId;
      }
      // Update form action
      if (button && button.hasAttribute('data-delete-url')) {
        const deleteUrl = button.getAttribute('data-delete-url');
        if (deleteUrl) deleteForm.action = deleteUrl;
      }
      // Add extra hidden fields from data-form-* attributes
      if (button) {
        deleteForm.querySelectorAll('input[data-dynamic]').forEach(input => input.remove());
        // Add new fields based on data-form-* attributes (using raw attribute names for reliability)
        if (button) {
            Array.from(button.attributes).forEach(attr => {
                if (attr.name.startsWith('data-form-')) {
                    let fieldName = attr.name.replace('data-form-', '').replace(/-/g, '_').toLowerCase();
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = fieldName;
                    input.value = attr.value;
                    input.setAttribute('data-dynamic', 'true');
                    deleteForm.appendChild(input);
                    console.log(`[Delete Modal] Added hidden field: ${fieldName} = ${attr.value}`);
                }
            });
        }
      }
    });
    deleteModal.addEventListener('hidden.bs.modal', function () {
      isProcessing = false;
    });
    confirmDeleteBtn.addEventListener('click', function() {
      if (isProcessing) return;
      confirmDeleteBtn.disabled = true;
      confirmDeleteBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> جاري الحذف...';
      isProcessing = true;
      deleteForm.submit();
    });
  });
})();
</script> 