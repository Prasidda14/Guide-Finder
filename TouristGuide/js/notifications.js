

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
    

    setTimeout(() => {
        removeToast(toast);
    }, duration);
    
    return toast;
}


function closeToast(button) {
    const toast = button.closest('.toast');
    removeToast(toast);
}


function removeToast(toast) {
    toast.classList.add('removing');
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 300);
}


function showSuccess(message, title = null, duration = 5000) {
    return showToast(message, 'success', duration, title);
}


function showError(message, title = null, duration = 6000) {
    return showToast(message, 'error', duration, title);
}


function showWarning(message, title = null, duration = 5000) {
    return showToast(message, 'warning', duration, title);
}


function showInfo(message, title = null, duration = 5000) {
    return showToast(message, 'info', duration, title);
}


function showConfirm(options) {
    return new Promise((resolve) => {
        const {
            title = 'Confirm Action',
            message = 'Are you sure?',
            confirmText = 'Confirm',
            cancelText = 'Cancel',
            type = 'warning',
            confirmClass = 'primary' 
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
        
        
        overlay.addEventListener('click', (e) => {
            if (e.target.classList.contains('confirm-dialog-overlay')) {
                closeDialog(overlay, false, resolve);
            } else if (e.target.dataset.action) {
                const confirmed = e.target.dataset.action === 'confirm';
                closeDialog(overlay, confirmed, resolve);
            }
        });
        
        
        setTimeout(() => {
            const confirmBtn = overlay.querySelector('[data-action="confirm"]');
            if (confirmBtn) confirmBtn.focus();
        }, 100);
    });
}


function closeDialog(overlay, result, resolve) {
    overlay.style.animation = 'fadeOut 0.2s ease-out';
    setTimeout(() => {
        if (overlay.parentNode) {
            overlay.parentNode.removeChild(overlay);
        }
        resolve(result);
    }, 200);
}


const style = document.createElement('style');
style.textContent = `
    @keyframes fadeOut {
        to { opacity: 0; }
    }
`;
document.head.appendChild(style);
