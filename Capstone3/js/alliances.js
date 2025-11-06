// Cache busting - Updated to remove Last Updated field
document.addEventListener("DOMContentLoaded", () => {
  // Include dashboard.js functionality
  const dashboardScript = document.createElement("script")
  dashboardScript.src = "js/dashboard.js"
  document.head.appendChild(dashboardScript)

  // Get items data from hidden div
  const itemsData = JSON.parse(document.getElementById('itemsData').textContent)
  
  // DOM elements
  const searchInput = document.getElementById('searchInput')
  const searchBtn = document.getElementById('searchBtn')
  const categoryFilter = document.getElementById('categoryFilter')
  const clearFilters = document.getElementById('clearFilters')
  const itemDetailsModal = new bootstrap.Modal(document.getElementById('itemDetailsModal'))
  
  // Debounce timer for search input
  let searchTimeout

  // Handle search functionality
  function performSearch() {
    const searchTerm = searchInput.value.trim()
    const selectedCategory = categoryFilter.value
    
    // Build URL with search parameters
    const params = new URLSearchParams()
    if (searchTerm) params.append('search', searchTerm)
    if (selectedCategory) params.append('category', selectedCategory)
    
    // Redirect to search results using the page path as base so clearing filters goes to the base page
    const base = window.location.pathname
    const url = params.toString() ? `${base}?${params.toString()}` : base
    window.location.href = url
  }

  // Handle category filter
  function handleCategoryFilter() {
    const selectedCategory = categoryFilter.value
    const searchTerm = searchInput.value.trim()
    
    // Build URL with parameters
    const params = new URLSearchParams()
    if (searchTerm) params.append('search', searchTerm)
    if (selectedCategory) params.append('category', selectedCategory)
    
    // Redirect to filtered results using the page path as base so selecting 'All Categories' removes filters
    const base = window.location.pathname
    const url = params.toString() ? `${base}?${params.toString()}` : base
    window.location.href = url
  }

  // Show item details in modal
  window.showItemDetails = function(itemId) {
    const item = itemsData.find(i => i.id === itemId)
    if (!item) return
    
    const photoHtml = item.photo ? 
      `<img src="${item.photo}" class="img-fluid rounded mb-3 item-photo" alt="${item.name}" style="max-height: 300px;">` :
      `<div class="text-center mb-3 no-image-placeholder">
        <i class="bi bi-image" style="font-size: 4rem; color: #dee2e6;"></i>
        <p class="text-muted">No image available</p>
      </div>`
    
    // Check if item is sold
    const isSold = item.quantity === 0
    const soldBadge = isSold ? '<span class="badge bg-danger ms-2"><i class="bi bi-x-circle"></i> SOLD</span>' : ''
    
    // Action buttons based on item status
    let actionButtons = ''
    if (isSold) {
      actionButtons = `
        <div class="alert alert-danger">
          <i class="bi bi-exclamation-triangle"></i> This item has been sold
        </div>
      `
    } else {
      actionButtons = `
        <div class="d-flex gap-2 mt-3">
          <button class="btn btn-warning btn-sm" onclick="openReduceQuantityModal(${item.id}, ${item.quantity})">
            <i class="bi bi-dash-circle"></i> Reduce Quantity
          </button>
          <button class="btn btn-danger btn-sm" onclick="openMarkSoldModal(${item.id})">
            <i class="bi bi-x-circle"></i> Mark as Sold
          </button>
        </div>
      `
    }
    
    document.getElementById('itemDetailsModalLabel').innerHTML = item.name + soldBadge
    document.getElementById('itemDetailsContent').innerHTML = `
      <div class="row">
        <div class="col-md-4">
          ${photoHtml}
        </div>
        <div class="col-md-8">
          <h4>${item.name}${soldBadge}</h4>
          <hr>
          <div class="row">
            <div class="col-sm-6">
              <p><strong>SKU:</strong> ${item.sku}</p>
              <p><strong>Category:</strong> ${item.category}</p>
              <p><strong>Brand:</strong> ${item.brand || 'N/A'}</p>
            </div>
            <div class="col-sm-6">
              <p><strong>Quantity:</strong> <span class="badge ${item.quantity > 10 ? 'bg-success' : item.quantity > 0 ? 'bg-warning' : 'bg-danger'}">${item.quantity}</span></p>
              <p><strong>Price:</strong> <span class="price-display">₱${parseFloat(item.price || 0).toFixed(2)}</span></p>
              <p><strong>Item Location:</strong> ${item.location}</p>
            </div>
          </div>
          ${actionButtons}
        </div>
      </div>
    `
    
    itemDetailsModal.show()
  }

  // Open reduce quantity modal
  window.openReduceQuantityModal = function(itemId, currentQuantity) {
    const item = itemsData.find(i => i.id === itemId)
    if (!item) return
    
    document.getElementById('reduce_item_id').value = itemId
    document.getElementById('reduce_amount').value = 1
    document.getElementById('reduce_amount').max = currentQuantity
    document.getElementById('current_quantity_display').textContent = currentQuantity
    
    // Add price calculation
    const price = parseFloat(item.price || 0)
    const reduceAmountInput = document.getElementById('reduce_amount')
    const totalPriceDisplay = document.getElementById('total_price_display')
    
    // Update total price calculation
    function updateTotalPrice() {
      const amount = parseInt(reduceAmountInput.value) || 0
      const total = price * amount
      if (totalPriceDisplay) {
        totalPriceDisplay.innerHTML = `<strong>Total Value: <span class="price-display">₱${total.toFixed(2)}</span></strong>`
      }
    }
    
    // Initial calculation
    updateTotalPrice()
    
    // Update on input change
    reduceAmountInput.addEventListener('input', updateTotalPrice)
    
    const reduceModal = new bootstrap.Modal(document.getElementById('reduceQuantityModal'))
    reduceModal.show()
  }

  // Open mark as sold modal
  window.openMarkSoldModal = function(itemId) {
    document.getElementById('sold_item_id').value = itemId
    
    const soldModal = new bootstrap.Modal(document.getElementById('markSoldModal'))
    soldModal.show()
  }

  // Event listeners
  searchBtn.addEventListener('click', performSearch)
  
  // Real-time search with debounce
  searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(performSearch, 500) // 500ms delay for search
  })
  
  searchInput.addEventListener('keyup', function(e) {
    if (e.key === 'Enter') {
      clearTimeout(searchTimeout)
      performSearch()
    }
  })
  
  categoryFilter.addEventListener('change', handleCategoryFilter)
  
  if (clearFilters) {
    clearFilters.addEventListener('click', function() {
      searchInput.value = ''
      categoryFilter.value = ''
      window.location.href = window.location.pathname
    })
  }

  // Refresh data if there are success messages (after form submissions)
  if (window.location.search.includes('success=')) {
    // Reload the page to get updated data
    setTimeout(() => {
      window.location.href = window.location.pathname
    }, 2000)
  }
})

