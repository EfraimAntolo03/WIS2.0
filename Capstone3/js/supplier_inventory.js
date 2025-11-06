// Supplier Inventory JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all functionality
    initializeEditButtons();
    initializeDeleteButtons();
    initializeFormValidation();
    initializeSearchFunctionality();
    initializeModalEnhancements();
});

// Initialize Edit Buttons
function initializeEditButtons() {
    const editButtons = document.querySelectorAll('.edit-btn');
    const editModal = new bootstrap.Modal(document.getElementById('editItemModal'));
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const itemId = this.getAttribute('data-id');
            const itemName = this.getAttribute('data-item-name');
            const brand = this.getAttribute('data-brand');
            const category = this.getAttribute('data-category');
            const sku = this.getAttribute('data-sku');
            const quantity = this.getAttribute('data-quantity');
            const price = this.getAttribute('data-price');
            
            // Populate edit form
            document.getElementById('edit_id').value = itemId;
            document.getElementById('edit_item_name').value = itemName;
            document.getElementById('edit_brand').value = brand;
            document.getElementById('edit_category').value = category;
            document.getElementById('edit_sku').value = sku;
            document.getElementById('edit_quantity').value = quantity;
            document.getElementById('edit_price').value = price;
            
            // Show modal
            editModal.show();
        });
    });
}

// Initialize Delete Buttons
function initializeDeleteButtons() {
    const deleteButtons = document.querySelectorAll('.delete-btn');
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteItemModal'));
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const itemId = this.getAttribute('data-id');
            const itemName = this.getAttribute('data-item-name');
            
            // Populate delete form
            document.getElementById('delete_id').value = itemId;
            document.getElementById('delete_item_name').textContent = itemName;
            
            // Show modal
            deleteModal.show();
        });
    });
}

// Initialize Form Validation
function initializeFormValidation() {
    // Add item form validation
    const addForm = document.querySelector('form[action=""]');
    if (addForm) {
        addForm.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    }
    
    // Edit form validation
    const editForm = document.getElementById('editItemForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    }
    
    // Real-time validation for input fields
    const inputFields = document.querySelectorAll('input[type="text"], input[type="number"]');
    inputFields.forEach(field => {
        field.addEventListener('blur', function() {
            validateField(this);
        });
        
        field.addEventListener('input', function() {
            clearFieldError(this);
        });
    });
}

// Validate Form
function validateForm(form) {
    let isValid = true;
    const requiredFields = form.querySelectorAll('input[required]');
    
    requiredFields.forEach(field => {
        if (!validateField(field)) {
            isValid = false;
        }
    });
    
    return isValid;
}

// Validate Individual Field
function validateField(field) {
    const value = field.value.trim();
    const fieldName = field.getAttribute('name');
    let isValid = true;
    let errorMessage = '';
    
    // Required field validation
    if (field.hasAttribute('required') && !value) {
        errorMessage = `${getFieldLabel(fieldName)} is required`;
        isValid = false;
    }
    
    // Specific field validations
    if (value && fieldName === 'item_name' && value.length > 255) {
        errorMessage = 'Item name cannot exceed 255 characters';
        isValid = false;
    }
    
    if (value && fieldName === 'brand' && value.length > 100) {
        errorMessage = 'Brand name cannot exceed 100 characters';
        isValid = false;
    }
    
    if (value && fieldName === 'category' && value.length > 100) {
        errorMessage = 'Category name cannot exceed 100 characters';
        isValid = false;
    }
    
    if (value && fieldName === 'sku' && value.length > 100) {
        errorMessage = 'SKU cannot exceed 100 characters';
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
        'item_name': 'Item Name',
        'brand': 'Brand',
        'category': 'Category',
        'sku': 'SKU',
        'quantity': 'Quantity',
        'price': 'Price'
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

// Initialize Search Functionality
function initializeSearchFunctionality() {
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput) {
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
            }, 500);
        });
    }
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
            const firstInput = this.querySelector('input[type="text"], input[type="number"]');
            if (firstInput) {
                firstInput.focus();
            }
        });
        
        modal.addEventListener('hide.bs.modal', function() {
            this.classList.remove('modal-shown');
        });
    });
    
    // Clear form data when modal is hidden
    const addModal = document.getElementById('addItemModal');
    if (addModal) {
        addModal.addEventListener('hidden.bs.modal', function() {
            const form = this.querySelector('form');
            if (form) {
                form.reset();
                // Clear any validation errors
                const errorFields = form.querySelectorAll('.is-invalid');
                errorFields.forEach(field => clearFieldError(field));
            }
        });
    }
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

// Add smooth scrolling for pagination
function smoothScrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// Initialize smooth scrolling for pagination links
document.addEventListener('DOMContentLoaded', function() {
    const paginationLinks = document.querySelectorAll('.pagination-prev, .pagination-next');
    paginationLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (!this.disabled) {
                smoothScrollToTop();
            }
        });
    });
});

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + N to add new item
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        const addButton = document.querySelector('[data-bs-target="#addItemModal"]');
        if (addButton) {
            addButton.click();
        }
    }
    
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

// Add table row click functionality (optional)
document.addEventListener('DOMContentLoaded', function() {
    const tableRows = document.querySelectorAll('.table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('click', function(e) {
            // Don't trigger if clicking on buttons or links
            if (e.target.closest('button, a')) {
                return;
            }
            
            // Add visual feedback
            this.classList.add('table-row-clicked');
            setTimeout(() => {
                this.classList.remove('table-row-clicked');
            }, 200);
        });
    });
});

// Export functions for global use
window.SupplierInventory = {
    showNotification,
    setButtonLoading,
    formatCurrency,
    formatNumber,
    debounce
};
