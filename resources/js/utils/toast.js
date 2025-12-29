// resources/js/utils/toast.js
/**
 * Global Toast Notification Utility
 * Shows toast messages using Toastify
 */
export function showToast(message, type = 'info') {
    const backgroundColors = {
        success: '#10b981',
        error: '#ef4444',
        warning: '#f59e0b',
        info: '#3b82f6'
    };

    Toastify({
        text: message,
        duration: type === 'error' ? 5000 : 3000,
        close: true,
        gravity: 'top',
        position: 'right',
        style: {
            background: backgroundColors[type] || backgroundColors.info,
        },
        stopOnFocus: true,
    }).showToast();
}

/**
 * Generic AJAX Delete Handler with Toast Notifications
 * @param {string} selector - CSS selector for delete forms
 * @param {string} confirmMessage - Custom confirmation message
 */
export function initDeleteHandlers(selector = '.delete-form', confirmMessage = 'Are you sure you want to delete this item?') {
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll(selector);

        forms.forEach(function(form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();

                const confirmMsg = this.dataset.confirm || confirmMessage;
                if (!confirm(confirmMsg)) return;

                const submitBtn = this.querySelector('button[type="submit"]');
                const originalIcon = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin text-sm"></i>';
                submitBtn.disabled = true;

                const formData = new FormData(this);

                fetch(this.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    }
                })
                .then(response => {
                    if (response.ok) {
                        return response.json();
                    } else {
                        return response.text().then(text => {
                            try {
                                const data = JSON.parse(text);
                                throw new Error(data.message || 'Delete failed');
                            } catch (parseError) {
                                const errorMsg = text.includes('Exception')
                                    ? 'Delete failed due to a server exception. Check logs for details.'
                                    : 'Delete failed: Unknown server error';
                                throw new Error(errorMsg);
                            }
                        });
                    }
                })
                .then(data => {
                    showToast(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                })
                .catch(error => {
                    showToast(error.message || 'Delete failed', 'error');
                })
                .finally(() => {
                    submitBtn.innerHTML = originalIcon;
                    submitBtn.disabled = false;
                });
            });
        });
    });
}

/**
 * Generic AJAX Form Handler with Toast Notifications
 * @param {string} formSelector - CSS selector for the form
 * @param {Function} onSuccess - Callback function on success
 * @param {Function} onError - Callback function on error
 */
export function handleAjaxForm(formSelector, onSuccess = null, onError = null) {
    const form = document.querySelector(formSelector);
    if (!form) return;

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const formData = new FormData(this);

        try {
            const response = await fetch(this.action, {
                method: this.method || 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (response.ok) {
                try {
                    const data = await response.json();
                    if (data.success) {
                        showToast(data.message || 'Operation successful!', 'success');
                        if (onSuccess) {
                            onSuccess(data);
                        } else {
                            setTimeout(() => location.reload(), 1500);
                        }
                        return;
                    } else if (data.errors) {
                        // Handle validation errors
                        if (onError) {
                            onError(data.errors);
                        } else {
                            Object.values(data.errors).flat().forEach(error => {
                                showToast(error, 'error');
                            });
                        }
                        return;
                    } else {
                        showToast(data.message || 'An error occurred.', 'error');
                        return;
                    }
                } catch (jsonError) {
                    // If JSON parse fails on success response, treat as error
                    throw new Error('Invalid response format from server.');
                }
            } else {
                // Handle non-OK responses
                const text = await response.text();
                let errorMsg = 'An error occurred. Please try again.';
                try {
                    const data = JSON.parse(text);
                    if (data.message) {
                        errorMsg = data.message;
                    } else if (data.errors) {
                        Object.values(data.errors).flat().forEach(error => {
                            showToast(error, 'error');
                        });
                        return;
                    }
                } catch (parseError) {
                    // If not JSON, check for common issues
                    if (text.includes('<!DOCTYPE html') || text.includes('<!-- FILE')) {
                        errorMsg = 'Server returned an unexpected page. Check if the URL is correct or server is running.';
                    } else if (text.includes('Exception')) {
                        errorMsg = 'Server error occurred. Check logs for details.';
                    }
                }
                showToast(errorMsg, 'error');
            }
        } catch (err) {
            console.error('Form submission error:', err);
            showToast(err.message || 'An error occurred. Please try again.', 'error');
        }
    });
}

// Expose to global window object
window.showToast = showToast;
window.initDeleteHandlers = initDeleteHandlers;
window.handleAjaxForm = handleAjaxForm;
