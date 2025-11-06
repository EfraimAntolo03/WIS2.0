// Supplier Deliveries JavaScript
document.addEventListener('DOMContentLoaded', function() {
    const statusModal = document.getElementById('statusModal');
    const statusUpdateForm = document.getElementById('statusUpdateForm');
    const newStatusSelect = document.getElementById('newStatus');
    
    // Status labels mapping
    const statusLabels = {
        'order_placed': 'Order Placed',
        'preparing': 'Preparing', 
        'out_for_delivery': 'Out for Delivery',
        'delivered': 'Delivered',
        'received': 'Received'
    };
    
    // Status badge classes mapping
    const statusBadgeClasses = {
        'order_placed': 'bg-info',
        'preparing': 'bg-warning',
        'out_for_delivery': 'bg-primary',
        'delivered': 'bg-primary',
        'received': 'bg-success'
    };
    
    // Handle modal show event
    statusModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const deliveryId = button.getAttribute('data-delivery-id');
        const currentStatus = button.getAttribute('data-current-status');
        const itemName = button.getAttribute('data-item-name');
        const itemSku = button.getAttribute('data-sku');
        
        // Update modal content
        document.getElementById('modalDeliveryId').value = deliveryId;
        document.getElementById('modalItemName').textContent = itemName;
        document.getElementById('modalItemSku').textContent = itemSku;
        
        // Update current status badge
        const currentStatusBadge = document.getElementById('modalCurrentStatus');
        currentStatusBadge.textContent = statusLabels[currentStatus] || currentStatus;
        currentStatusBadge.className = `badge ${statusBadgeClasses[currentStatus] || 'bg-secondary'}`;
        
        // Set current status as selected in dropdown
        newStatusSelect.value = currentStatus;
        
        // Update timeline active states
        updateTimeline(currentStatus);
        
        // Reset form validation
        statusUpdateForm.classList.remove('was-validated');
    });
    
    // Handle status selection change
    newStatusSelect.addEventListener('change', function() {
        const selectedStatus = this.value;
        if (selectedStatus) {
            updateTimeline(selectedStatus);
        }
    });
    
    // Update timeline active states
    function updateTimeline(activeStatus) {
        const timelineItems = document.querySelectorAll('.timeline-item');
        
        timelineItems.forEach(item => {
            const itemStatus = item.getAttribute('data-status');
            item.classList.remove('active');
            
            // Mark as active if it's the current or selected status
            if (itemStatus === activeStatus) {
                item.classList.add('active');
            }
        });
    }
    
    // Handle form submission
    statusUpdateForm.addEventListener('submit', function(e) {
        const selectedStatus = newStatusSelect.value;
        const currentStatus = document.getElementById('modalCurrentStatus').textContent.trim();
        
        // Check if status is actually changing
        if (selectedStatus === currentStatus.toLowerCase().replace(/\s+/g, '_')) {
            e.preventDefault();
            alert('Please select a different status to update.');
            return false;
        }
        
        // Show loading state
        const submitBtn = document.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Updating...';
        submitBtn.disabled = true;
        
        // Re-enable button after a short delay (in case of errors)
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 3000);
    });
    
    // Add smooth scrolling for timeline
    function scrollToActiveTimelineItem() {
        const activeItem = document.querySelector('.timeline-item.active');
        if (activeItem) {
            activeItem.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'center' 
            });
        }
    }
    
    // Auto-scroll to active timeline item when modal opens
    statusModal.addEventListener('shown.bs.modal', function() {
        setTimeout(scrollToActiveTimelineItem, 100);
    });
    
    // Add keyboard navigation for timeline
    document.addEventListener('keydown', function(e) {
        if (statusModal.classList.contains('show')) {
            if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                e.preventDefault();
                const timelineItems = Array.from(document.querySelectorAll('.timeline-item'));
                const currentIndex = timelineItems.findIndex(item => item.classList.contains('active'));
                
                let newIndex;
                if (e.key === 'ArrowUp') {
                    newIndex = Math.max(0, currentIndex - 1);
                } else {
                    newIndex = Math.min(timelineItems.length - 1, currentIndex + 1);
                }
                
                if (newIndex !== currentIndex && timelineItems[newIndex]) {
                    const newStatus = timelineItems[newIndex].getAttribute('data-status');
                    newStatusSelect.value = newStatus;
                    updateTimeline(newStatus);
                }
            }
        }
    });
    
    // Add tooltips for better UX
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Add confirmation for status changes
    function confirmStatusChange(currentStatus, newStatus) {
        const currentLabel = statusLabels[currentStatus] || currentStatus;
        const newLabel = statusLabels[newStatus] || newStatus;
        
        return confirm(`Are you sure you want to change the status from "${currentLabel}" to "${newLabel}"?`);
    }
    
    // Enhanced form validation
    newStatusSelect.addEventListener('change', function() {
        const selectedStatus = this.value;
        const currentStatus = document.getElementById('modalCurrentStatus').textContent.trim().toLowerCase().replace(/\s+/g, '_');
        
        if (selectedStatus && selectedStatus === currentStatus) {
            this.setCustomValidity('Please select a different status to update.');
        } else {
            this.setCustomValidity('');
        }
    });
    
    // Add status change animation
    function animateStatusChange() {
        const modalContent = document.querySelector('.modal-content');
        modalContent.style.transform = 'scale(0.95)';
        modalContent.style.transition = 'transform 0.2s ease';
        
        setTimeout(() => {
            modalContent.style.transform = 'scale(1)';
        }, 100);
    }
    
    // Trigger animation on status change
    newStatusSelect.addEventListener('change', animateStatusChange);
});

