// Supplier Messages JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all functionality
    initializeMessageSelection();
    initializeReplyFunctionality();
    initializeFormValidation();
    initializeDeliveryForm();
    initializeModalEnhancements();
    initializeEnhancedAnimations();
    
    // Include dashboard.js functionality
    const dashboardScript = document.createElement("script");
    dashboardScript.src = "js/dashboard.js";
    document.head.appendChild(dashboardScript);
});

// Initialize Message Selection
function initializeMessageSelection() {
    let selectionMode = false;

    window.toggleMessageSelection = function() {
        selectionMode = !selectionMode;
        const checkboxes = document.querySelectorAll('.message-checkbox');
        const selectBtn = document.getElementById('selectMessagesBtn');
        const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
        
        if (selectionMode) {
            checkboxes.forEach(checkbox => checkbox.style.display = 'block');
            selectBtn.innerHTML = '<i class="bi bi-x-square"></i> Cancel Selection';
            selectBtn.className = 'btn btn-secondary btn-sm';
        } else {
            checkboxes.forEach(checkbox => {
                checkbox.style.display = 'none';
                const input = checkbox.querySelector('input');
                if (input) input.checked = false;
            });
            selectBtn.innerHTML = '<i class="bi bi-check-square"></i> Select Messages';
            selectBtn.className = 'btn btn-warning btn-sm';
            deleteSelectedBtn.style.display = 'none';
        }
        updateDeleteButton();
    };

    function updateDeleteButton() {
        const checkedBoxes = document.querySelectorAll('.message-checkbox-input:checked');
        const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
        const selectedCount = document.getElementById('selectedCount');
        
        if (checkedBoxes.length > 0) {
            deleteSelectedBtn.style.display = 'inline-block';
            if (selectedCount) selectedCount.textContent = checkedBoxes.length;
        } else {
            deleteSelectedBtn.style.display = 'none';
        }
    }

    // Add event listeners to checkboxes
    document.querySelectorAll('.message-checkbox-input').forEach(checkbox => {
        checkbox.addEventListener('change', updateDeleteButton);
    });

    // Update delete selected modal when opened
    const deleteSelectedModal = document.getElementById('deleteSelectedModal');
    if (deleteSelectedModal) {
        deleteSelectedModal.addEventListener('show.bs.modal', function () {
            const checkedBoxes = document.querySelectorAll('.message-checkbox-input:checked');
            const selectedCount = document.getElementById('selectedCount');
            const selectedMessagesInputs = document.getElementById('selectedMessagesInputs');
            
            if (selectedCount) selectedCount.textContent = checkedBoxes.length;
            
            // Clear previous inputs
            if (selectedMessagesInputs) {
                selectedMessagesInputs.innerHTML = '';
                
                // Add hidden inputs for selected messages
                checkedBoxes.forEach(checkbox => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'selected_messages[]';
                    input.value = checkbox.value;
                    selectedMessagesInputs.appendChild(input);
                });
            }
        });
    }
}

// Initialize Reply Functionality
function initializeReplyFunctionality() {
    const replyButtons = document.querySelectorAll('.reply-btn');
    const receiverSelect = document.getElementById('receiver_id');
    const messageTextarea = document.getElementById('message');

    replyButtons.forEach(button => {
        button.addEventListener('click', function () {
            const senderId = this.getAttribute('data-sender-id');

            // Set the receiver in the compose form
            if (receiverSelect) receiverSelect.value = senderId;

            // Focus on the message textarea
            if (messageTextarea) {
                messageTextarea.focus();
                messageTextarea.value = '';
            }
        });
    });
}

// Initialize Form Validation
function initializeFormValidation() {
    // Character count for message textarea
    const messageTextarea = document.getElementById('message');
    const charCount = document.getElementById('charCount');
    
    if (messageTextarea && charCount) {
        messageTextarea.addEventListener('input', function() {
            const currentLength = this.value.length;
            charCount.textContent = currentLength;
            
            // Change color based on character count
            if (currentLength > 180) {
                charCount.style.color = '#e74a3b';
            } else if (currentLength > 150) {
                charCount.style.color = '#f6c23e';
            } else {
                charCount.style.color = '#1cc88a';
            }
        });
    }

    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    });
}

// Validate Form
function validateForm(form) {
    let isValid = true;
    const requiredFields = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    requiredFields.forEach(field => {
        if (!validateField(field)) {
            isValid = false;
        }
    });
    
    return isValid;
}

// Validate Individual Field
function validateField(field) {
    const fieldName = field.getAttribute('name');
    let isValid = true;
    let errorMessage = '';
    
    // Get value based on field type
    let value = '';
    if (field.tagName === 'SELECT') {
        value = field.value;
    } else {
        value = field.value.trim();
    }
    
    // Required field validation
    if (field.hasAttribute('required') && (!value || value === '' || value === '0')) {
        errorMessage = `${getFieldLabel(fieldName)} is required`;
        isValid = false;
    }
    
    // Specific field validations
    if (value && fieldName === 'message' && value.length > 200) {
        errorMessage = 'Message cannot exceed 200 characters';
        isValid = false;
    }
    
    if (value && (fieldName === 'quantity' || fieldName === 'price')) {
        const numValue = parseFloat(value);
        if (isNaN(numValue) || numValue < 0) {
            errorMessage = `${getFieldLabel(fieldName)} must be a positive number`;
            isValid = false;
        } else if (fieldName === 'quantity' && numValue > 300) {
            errorMessage = 'Quantity cannot exceed 300';
            isValid = false;
        }
    }
    
    // Show/hide error
    if (!isValid) {
        showFieldError(field, errorMessage);
    } else {
        clearFieldError(field);
    }
    
    return isValid;
}

// Get Field Label
function getFieldLabel(fieldName) {
    const labels = {
        'receiver_id': 'Receiver',
        'message': 'Message',
        'item_name': 'Item Name',
        'brand': 'Brand',
        'sku': 'SKU',
        'quantity': 'Quantity',
        'price': 'Price',
        'delivery_date': 'Delivery Date'
    };
    return labels[fieldName] || fieldName;
}

// Show Field Error
function showFieldError(field, message) {
    clearFieldError(field);
    
    field.classList.add('is-invalid');
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'invalid-feedback';
    errorDiv.textContent = message;
    
    field.parentNode.appendChild(errorDiv);
}

// Clear Field Error
function clearFieldError(field) {
    field.classList.remove('is-invalid');
    
    const errorDiv = field.parentNode.querySelector('.invalid-feedback');
    if (errorDiv) {
        errorDiv.remove();
    }
}

// Initialize Delivery Form
function initializeDeliveryForm() {
    // This function will be called from the main page's JavaScript
    // to set up the delivery form functionality
    console.log('Delivery form functionality initialized');
}

// Initialize Modal Enhancements
function initializeModalEnhancements() {
    // Add modal animations
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('show.bs.modal', function() {
            this.classList.add('modal-showing');
        });
        
        modal.addEventListener('shown.bs.modal', function() {
            this.classList.remove('modal-showing');
            this.classList.add('modal-shown');
            
            // Focus first input
            const firstInput = this.querySelector('input[type="text"], input[type="number"], select');
            if (firstInput) {
                firstInput.focus();
            }
        });
        
        modal.addEventListener('hide.bs.modal', function() {
            this.classList.remove('modal-shown');
        });
    });
    
    // Clear form data when modal is hidden
    const modalsWithForms = document.querySelectorAll('.modal');
    modalsWithForms.forEach(modal => {
        modal.addEventListener('hidden.bs.modal', function() {
            const form = this.querySelector('form');
            if (form) {
                form.reset();
                // Clear any validation errors
                const errorFields = form.querySelectorAll('.is-invalid');
                errorFields.forEach(field => clearFieldError(field));
            }
        });
    });
}

// Utility Functions
function showNotification(message, type = 'success') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Add loading state to buttons
function setButtonLoading(button, loading = true) {
    if (loading) {
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Loading...';
    } else {
        button.disabled = false;
        // Restore original text (you might need to store this)
    }
}

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP'
    }).format(amount);
}

// Format number
function formatNumber(number) {
    return new Intl.NumberFormat('en-PH').format(number);
}

// Debounce function for search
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

// Add keyboard shortcuts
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
});

// Initialize Enhanced Animations
function initializeEnhancedAnimations() {
    // Enhanced form animations - only show loading state, don't prevent submission
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            // Don't disable button or prevent submission
            // Just show visual feedback
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';
                // Don't disable - let form submit naturally
            }
        });
    });

    // Enhanced tab switching with animations
    const tabButtons = document.querySelectorAll('[data-bs-toggle="tab"]');
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Add loading animation to tab content
            const targetTab = document.querySelector(this.getAttribute('data-bs-target'));
            if (targetTab) {
                targetTab.style.opacity = '0.5';
                targetTab.style.transform = 'translateY(10px)';
                
                setTimeout(() => {
                    targetTab.style.transition = 'all 0.3s ease';
                    targetTab.style.opacity = '1';
                    targetTab.style.transform = 'translateY(0)';
                }, 150);
            }
        });
    });

    // Enhanced message item interactions
    const messageItems = document.querySelectorAll('.message-item');
    messageItems.forEach((item, index) => {
        // Staggered animation on load
        item.style.opacity = '0';
        item.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            item.style.transition = 'all 0.5s ease';
            item.style.opacity = '1';
            item.style.transform = 'translateY(0)';
        }, index * 100);

        // Hover effects
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(8px)';
            this.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.15)';
        });

        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0)';
            this.style.boxShadow = 'none';
        });
    });

    // Enhanced button interactions
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });

        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });

        button.addEventListener('mousedown', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Enhanced form field interactions
    const formControls = document.querySelectorAll('.form-control, .form-select');
    formControls.forEach(control => {
        control.addEventListener('focus', function() {
            this.style.transform = 'scale(1.02)';
            this.style.boxShadow = '0 0 0 0.3rem rgba(78, 115, 223, 0.3)';
        });

        control.addEventListener('blur', function() {
            this.style.transform = 'scale(1)';
            this.style.boxShadow = '0 0 0 0.2rem rgba(78, 115, 223, 0.25)';
        });
    });

    // Enhanced reply button functionality
    const replyButtons = document.querySelectorAll('.reply-btn');
    replyButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Add visual feedback
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);

            // Scroll to compose form
            const composeForm = document.querySelector('.compose-form');
            if (composeForm) {
                composeForm.scrollIntoView({ 
                    behavior: 'smooth',
                    block: 'center'
                });
            }
        });
    });

    // Enhanced message selection
    const checkboxes = document.querySelectorAll('.message-checkbox-input');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const messageItem = this.closest('.message-item');
            if (this.checked) {
                messageItem.style.background = 'linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%)';
                messageItem.style.border = '2px solid #f6c23e';
                messageItem.style.transform = 'scale(1.02)';
            } else {
                messageItem.style.background = '';
                messageItem.style.border = '';
                messageItem.style.transform = '';
            }
        });
    });

    // Enhanced empty state animation
    const emptyState = document.querySelector('.empty-state');
    if (emptyState) {
        emptyState.style.opacity = '0';
        setTimeout(() => {
            emptyState.style.transition = 'opacity 0.5s ease';
            emptyState.style.opacity = '1';
        }, 500);
    }

    // Add CSS for enhanced animations
    const style = document.createElement('style');
    style.textContent = `
        .message-item {
            transition: all 0.3s ease;
        }
        
        .btn {
            transition: all 0.3s ease;
        }
        
        .form-control,
        .form-select {
            transition: all 0.3s ease;
        }
        
        .modal {
            transition: all 0.3s ease;
        }
        
        .nav-link {
            transition: all 0.3s ease;
        }
        
        .tab-pane {
            transition: all 0.3s ease;
        }
        
        .empty-state {
            transition: opacity 0.5s ease;
        }
        
        .message-checkbox-input {
            transition: all 0.3s ease;
        }
        
        .compose-card {
            transition: all 0.3s ease;
        }
        
        .messages-card {
            transition: all 0.3s ease;
        }
    `;
    document.head.appendChild(style);
}

// Export functions for global use
window.SupplierMessages = {
    showNotification,
    setButtonLoading,
    formatCurrency,
    formatNumber,
    debounce,
    validateForm,
    validateField
};

