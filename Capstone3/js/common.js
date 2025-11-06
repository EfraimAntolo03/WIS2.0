/**
 * Common JavaScript Utilities
 * Shared functions to eliminate duplication across multiple JS files
 */

// Form Validation Utilities
const FormValidation = {
    /**
     * Validate a form
     */
    validateForm: function(form) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('input[required], select[required], textarea[required]');
        
        requiredFields.forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });
        
        return isValid;
    },
    
    /**
     * Validate individual field
     */
    validateField: function(field) {
        const value = field.value.trim();
        const fieldName = field.getAttribute('name');
        let isValid = true;
        let errorMessage = '';
        
        // Required field validation
        if (field.hasAttribute('required') && !value) {
            errorMessage = `${this.getFieldLabel(fieldName)} is required`;
            isValid = false;
        }
        
        // Show/hide error
        if (!isValid) {
            this.showFieldError(field, errorMessage);
        } else {
            this.clearFieldError(field);
        }
        
        return isValid;
    },
    
    /**
     * Get field label
     */
    getFieldLabel: function(fieldName) {
        const labels = {
            'item_name': 'Item Name',
            'name': 'Name',
            'brand': 'Brand',
            'category': 'Category',
            'sku': 'SKU',
            'quantity': 'Quantity',
            'price': 'Price',
            'location': 'Location'
        };
        return labels[fieldName] || fieldName;
    },
    
    /**
     * Show field error
     */
    showFieldError: function(field, message) {
        this.clearFieldError(field);
        
        field.classList.add('is-invalid');
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        errorDiv.textContent = message;
        
        field.parentNode.appendChild(errorDiv);
    },
    
    /**
     * Clear field error
     */
    clearFieldError: function(field) {
        field.classList.remove('is-invalid');
        
        const errorDiv = field.parentNode.querySelector('.invalid-feedback');
        if (errorDiv) {
            errorDiv.remove();
        }
    }
};

// Modal Utilities
const ModalUtils = {
    /**
     * Initialize modal enhancements
     */
    initializeModalEnhancements: function() {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            modal.addEventListener('show.bs.modal', function() {
                this.classList.add('modal-showing');
            });
            
            modal.addEventListener('shown.bs.modal', function() {
                this.classList.remove('modal-showing');
                this.classList.add('modal-shown');
                
                // Focus first input
                const firstInput = this.querySelector('input[type="text"], input[type="number"], textarea');
                if (firstInput) {
                    firstInput.focus();
                }
            });
            
            modal.addEventListener('hide.bs.modal', function() {
                this.classList.remove('modal-shown');
            });
        });
    },
    
    /**
     * Clear form when modal is hidden
     */
    clearFormOnModalHide: function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.addEventListener('hidden.bs.modal', function() {
                const form = this.querySelector('form');
                if (form) {
                    form.reset();
                    // Clear any validation errors
                    const errorFields = form.querySelectorAll('.is-invalid');
                    errorFields.forEach(field => FormValidation.clearFieldError(field));
                }
            });
        }
    }
};

// Search Utilities
const SearchUtils = {
    /**
     * Initialize search functionality with debounce
     */
    initializeSearch: function(searchInput, delay = 500) {
        if (!searchInput) return;
        
        // Add search icon animation
        searchInput.addEventListener('focus', function() {
            this.parentNode.classList.add('search-focused');
        });
        
        searchInput.addEventListener('blur', function() {
            this.parentNode.classList.remove('search-focused');
        });
        
        // Auto-submit search after delay
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                if (this.value.length >= 3 || this.value.length === 0) {
                    this.form.submit();
                }
            }, delay);
        });
    }
};

// Notification Utilities
const NotificationUtils = {
    /**
     * Show notification
     */
    showNotification: function(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
};

// Button Utilities
const ButtonUtils = {
    /**
     * Set button loading state
     */
    setLoading: function(button, loading = true, originalText = null) {
        if (loading) {
            if (!originalText) {
                button.dataset.originalText = button.innerHTML;
            }
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Loading...';
        } else {
            button.disabled = false;
            button.innerHTML = button.dataset.originalText || originalText || button.innerHTML;
        }
    }
};

// Formatting Utilities
const FormatUtils = {
    /**
     * Format currency
     */
    formatCurrency: function(amount) {
        return new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP'
        }).format(amount);
    },
    
    /**
     * Format number
     */
    formatNumber: function(number) {
        return new Intl.NumberFormat('en-PH').format(number);
    }
};

// Animation Utilities
const AnimationUtils = {
    /**
     * Smooth scroll to top
     */
    smoothScrollToTop: function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    },
    
    /**
     * Initialize smooth scrolling for pagination links
     */
    initializePaginationScroll: function() {
        const paginationLinks = document.querySelectorAll('.pagination-prev, .pagination-next, .page-link');
        paginationLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (!this.disabled && !this.classList.contains('disabled')) {
                    AnimationUtils.smoothScrollToTop();
                }
            });
        });
    },
    
    /**
     * Animate elements on load
     */
    animateOnLoad: function(selector, delay = 100) {
        const elements = document.querySelectorAll(selector);
        elements.forEach((element, index) => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                element.style.transition = 'all 0.5s ease';
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
            }, index * delay);
        });
    }
};

// Keyboard Shortcuts
const KeyboardUtils = {
    /**
     * Initialize keyboard shortcuts
     */
    initialize: function(shortcuts) {
        document.addEventListener('keydown', function(e) {
            // Escape to close modals
            if (e.key === 'Escape') {
                const openModal = document.querySelector('.modal.show');
                if (openModal) {
                    const modal = bootstrap.Modal.getInstance(openModal);
                    if (modal) {
                        modal.hide();
                    }
                }
            }
            
            // Custom shortcuts
            if (shortcuts) {
                Object.keys(shortcuts).forEach(key => {
                    const shortcut = shortcuts[key];
                    if ((e.ctrlKey || e.metaKey) && e.key === key) {
                        e.preventDefault();
                        if (typeof shortcut === 'function') {
                            shortcut();
                        } else if (typeof shortcut === 'string') {
                            const element = document.querySelector(shortcut);
                            if (element) element.click();
                        }
                    }
                });
            }
        });
    }
};

// Debounce utility
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Export for global use
window.CommonUtils = {
    FormValidation,
    ModalUtils,
    SearchUtils,
    NotificationUtils,
    ButtonUtils,
    FormatUtils,
    AnimationUtils,
    KeyboardUtils,
    debounce
};

