document.addEventListener("DOMContentLoaded", () => {
    // Include dashboard.js functionality
    const dashboardScript = document.createElement("script")
    dashboardScript.src = "js/dashboard.js"
    document.head.appendChild(dashboardScript)
    
    // Initialize deliveries functionality
    initializeDeliveries();
})

// Initialize deliveries functionality
function initializeDeliveries() {
    // Add price formatting
    formatPrices();
    
    // Add table enhancements
    enhanceTables();
    
    // Add delivery status indicators
    addStatusIndicators();
    
    // Add total calculations
    calculateTotals();
}

// Format price displays
function formatPrices() {
    const priceElements = document.querySelectorAll('.price-display, .total-price-display');
    priceElements.forEach(element => {
        const price = parseFloat(element.textContent.replace('₱', '').replace(',', ''));
        if (!isNaN(price)) {
            element.textContent = '₱' + price.toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    });
}

// Enhance tables with better styling
function enhanceTables() {
    const tables = document.querySelectorAll('.table');
    tables.forEach(table => {
        // Add hover effects
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.backgroundColor = '#f8f9fa';
                this.style.transition = 'background-color 0.2s ease';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });
        
        // Add click effects for action buttons
        const actionButtons = table.querySelectorAll('.btn');
        actionButtons.forEach(button => {
            button.addEventListener('click', function() {
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });
    });
}

// Add status indicators
function addStatusIndicators() {
    const ongoingRows = document.querySelectorAll('.table-warning');
    const receivedRows = document.querySelectorAll('.table-success');
    
    ongoingRows.forEach(row => {
        const statusCell = row.querySelector('td:last-child');
        if (statusCell) {
            const indicator = document.createElement('span');
            indicator.className = 'badge bg-warning text-dark ms-2';
            indicator.innerHTML = '<i class="bi bi-clock"></i> Ongoing';
            statusCell.appendChild(indicator);
        }
    });
    
    receivedRows.forEach(row => {
        const receivedCell = row.querySelector('td:nth-last-child(2)');
        if (receivedCell) {
            const indicator = document.createElement('span');
            indicator.className = 'badge bg-success ms-2';
            indicator.innerHTML = '<i class="bi bi-check-circle"></i> Received';
            receivedCell.appendChild(indicator);
        }
    });
}

// Calculate totals for each section
function calculateTotals() {
    // This function is completely disabled to prevent adding totals to headers
    // No totals will be displayed anywhere
}

// Add total to section header
function addTotalToHeader(sectionName, total) {
    // This function is completely disabled to prevent adding any totals to headers
    // No totals will be displayed anywhere
}

// Add confirmation for mark as received
function confirmMarkReceived(button) {
    const form = button.closest('form');
    const deliveryId = form.querySelector('input[name="delivery_id"]').value;
    
    if (confirm(`Are you sure you want to mark delivery #${deliveryId} as received?`)) {
        // Add loading state
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
        
        // Submit form
        form.submit();
    }
}

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + R to refresh
    if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
        e.preventDefault();
        window.location.reload();
    }
    
    // Escape to close any open modals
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

// Add search functionality
function addSearchFunctionality() {
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.className = 'form-control';
    searchInput.placeholder = 'Search deliveries...';
    searchInput.style.marginBottom = '10px';
    
    // Add search input to filter section
    const filterCard = document.querySelector('.card-header');
    if (filterCard) {
        filterCard.appendChild(searchInput);
    }
    
    // Add search functionality
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
}

// Export functions for global use
window.Deliveries = {
    formatPrices,
    enhanceTables,
    addStatusIndicators,
    calculateTotals,
    confirmMarkReceived,
    addSearchFunctionality
};

