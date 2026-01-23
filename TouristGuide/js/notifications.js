// Custom Notification System

// Create toast container if it doesn't exist
function ensureToastContainer() {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    return container;
}

// Show toast notification
function showToast(message, type = 'info', duration = 5000, title = null) {
    const container = ensureToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    const icons = {
        success: '✓',
        error: '✕',
        warning: '!',
        info: 'i'
    };
    
    const titles = {
        success: title || 'Success',
        error: title || 'Error',
        warning: title || 'Warning',
        info: title || 'Info'
    };
    
    const icon = icons[type] || icons.info;
    const toastTitle = titles[type];
    
    toast.innerHTML = `
        <div class="toast-icon">${icon}</div>
        <div class="toast-content">
            <div class="toast-title">${toastTitle}</div>
            <div class="toast-message">${message}</div>
        </div>
        <button class="toast-close" onclick="closeToast(this)">&times;</button>
        <div class="toast-progress" style="animation-duration: ${duration}ms;"></div>
    `;
    
    container.appendChild(toast);
    
    // Auto remove after duration
    setTimeout(() => {
        removeToast(toast);
    }, duration);
    
    return toast;
}

// Close toast
function closeToast(button) {
    const toast = button.closest('.toast');
    removeToast(toast);
}

// Remove toast with animation
function removeToast(toast) {
    toast.classList.add('removing');
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 300);
}

// Success notification
function showSuccess(message, title = null, duration = 5000) {
    return showToast(message, 'success', duration, title);
}

// Error notification
function showError(message, title = null, duration = 6000) {
    return showToast(message, 'error', duration, title);
}

// Warning notification
function showWarning(message, title = null, duration = 5000) {
    return showToast(message, 'warning', duration, title);
}

// Info notification
function showInfo(message, title = null, duration = 5000) {
    return showToast(message, 'info', duration, title);
}

// Custom confirm dialog
function showConfirm(options) {
    return new Promise((resolve) => {
        const {
            title = 'Confirm Action',
            message = 'Are you sure?',
            confirmText = 'Confirm',
            cancelText = 'Cancel',
            type = 'warning', // warning, danger, info
            confirmClass = 'primary' // primary, danger
        } = options;
        
        const icons = {
            warning: '⚠',
            danger: '!',
            info: 'i'
        };
        
        const overlay = document.createElement('div');
        overlay.className = 'confirm-dialog-overlay';
        overlay.innerHTML = `
            <div class="confirm-dialog">
                <div class="confirm-dialog-icon ${type}">${icons[type] || icons.warning}</div>
                <div class="confirm-dialog-title">${title}</div>
                <div class="confirm-dialog-message">${message}</div>
                <div class="confirm-dialog-actions">
                    <button class="confirm-dialog-btn secondary" data-action="cancel">${cancelText}</button>
                    <button class="confirm-dialog-btn ${confirmClass}" data-action="confirm">${confirmText}</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(overlay);
        
        // Handle button clicks
        overlay.addEventListener('click', (e) => {
            if (e.target.classList.contains('confirm-dialog-overlay')) {
                closeDialog(overlay, false, resolve);
            } else if (e.target.dataset.action) {
                const confirmed = e.target.dataset.action === 'confirm';
                closeDialog(overlay, confirmed, resolve);
            }
        });
        
        // Focus confirm button
        setTimeout(() => {
            const confirmBtn = overlay.querySelector('[data-action="confirm"]');
            if (confirmBtn) confirmBtn.focus();
        }, 100);
    });
}

// Close confirm dialog
function closeDialog(overlay, result, resolve) {
    overlay.style.animation = 'fadeOut 0.2s ease-out';
    setTimeout(() => {
        if (overlay.parentNode) {
            overlay.parentNode.removeChild(overlay);
        }
        resolve(result);
    }, 200);
}

// Add fade out animation
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeOut {
        to { opacity: 0; }
    }
`;
document.head.appendChild(style);
