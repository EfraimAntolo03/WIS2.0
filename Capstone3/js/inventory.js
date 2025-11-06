document.addEventListener("DOMContentLoaded", () => {
  // Enhanced animations for the new compact layout
  const inventoryRows = document.querySelectorAll(".inventory-row");
  const actionButtons = document.querySelectorAll(".action-buttons .btn");
  const quantityButtons = document.querySelectorAll(".quantity-btn");
  const statusBadges = document.querySelectorAll(".status-badge");
  const searchInput = document.querySelector('input[name="search"]');
  const categorySelect = document.querySelector('select[name="category"]');
  const paginationButtons = document.querySelectorAll(".pagination-prev, .pagination-next");

  // Animate inventory rows on load
  inventoryRows.forEach((row, index) => {
    row.style.opacity = "0";
    row.style.transform = "translateY(20px)";
    
    setTimeout(() => {
      row.style.transition = "all 0.5s ease";
      row.style.opacity = "1";
      row.style.transform = "translateY(0)";
    }, index * 100);
  });

  // Enhanced hover effects for action buttons
  actionButtons.forEach(button => {
    button.addEventListener("mouseenter", function() {
      this.style.transform = "translateY(-2px) scale(1.05)";
      this.style.boxShadow = "0 6px 20px rgba(0, 0, 0, 0.2)";
    });
    
    button.addEventListener("mouseleave", function() {
      this.style.transform = "translateY(0) scale(1)";
      this.style.boxShadow = "0 4px 12px rgba(0, 0, 0, 0.15)";
    });
  });

  // Enhanced quantity button interactions
  quantityButtons.forEach(button => {
    button.addEventListener("mouseenter", function() {
      this.style.transform = "translateY(-1px) scale(1.05)";
      this.style.boxShadow = "0 6px 20px rgba(246, 194, 62, 0.5)";
    });
    
    button.addEventListener("mouseleave", function() {
      this.style.transform = "translateY(0) scale(1)";
      this.style.boxShadow = "0 4px 12px rgba(246, 194, 62, 0.4)";
    });
  });

  // Status badge pulse animation
  statusBadges.forEach(badge => {
    if (badge.classList.contains("status-danger")) {
      badge.style.animation = "pulse 2s infinite";
    }
  });

  // Enhanced search input focus effects
  if (searchInput) {
    searchInput.addEventListener("focus", function() {
      this.style.transform = "scale(1.02)";
      this.style.boxShadow = "0 0 0 0.3rem rgba(78, 115, 223, 0.3)";
    });
    
    searchInput.addEventListener("blur", function() {
      this.style.transform = "scale(1)";
      this.style.boxShadow = "0 0 0 0.2rem rgba(78, 115, 223, 0.25)";
    });
  }

  // Category select enhancement
  if (categorySelect) {
    categorySelect.addEventListener("change", function() {
      this.style.transform = "scale(1.02)";
      setTimeout(() => {
        this.style.transform = "scale(1)";
      }, 200);
    });
  }

  // Pagination button enhancements
  paginationButtons.forEach(button => {
    if (!button.disabled) {
      button.addEventListener("mouseenter", function() {
        this.style.transform = "translateY(-3px)";
        this.style.boxShadow = "0 8px 25px rgba(0, 0, 0, 0.2)";
      });
      
      button.addEventListener("mouseleave", function() {
        this.style.transform = "translateY(0)";
        this.style.boxShadow = "0 4px 12px rgba(0, 0, 0, 0.15)";
      });
    }
  });

  // Photo hover effects
  const itemPhotos = document.querySelectorAll(".item-photo");
  itemPhotos.forEach(photo => {
    photo.addEventListener("mouseenter", function() {
      this.style.transform = "scale(1.1) rotate(2deg)";
      this.style.boxShadow = "0 8px 25px rgba(0, 0, 0, 0.2)";
    });
    
    photo.addEventListener("mouseleave", function() {
      this.style.transform = "scale(1) rotate(0deg)";
      this.style.boxShadow = "0 4px 15px rgba(0, 0, 0, 0.15)";
    });
  });

  // Info item hover effects
  const infoItems = document.querySelectorAll(".info-item");
  infoItems.forEach(item => {
    item.addEventListener("mouseenter", function() {
      this.style.transform = "translateY(-2px) scale(1.02)";
      this.style.background = "#e3e6f0";
    });
    
    item.addEventListener("mouseleave", function() {
      this.style.transform = "translateY(0) scale(1)";
      this.style.background = "#f8f9fc";
    });
  });

  // Add loading animation for form submissions
  const forms = document.querySelectorAll("form");
  forms.forEach(form => {
    form.addEventListener("submit", function() {
      const submitBtn = this.querySelector('button[type="submit"]');
      if (submitBtn) {
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';
        submitBtn.disabled = true;
        
        // Re-enable after 3 seconds (fallback)
        setTimeout(() => {
          submitBtn.innerHTML = originalText;
          submitBtn.disabled = false;
        }, 3000);
      }
    });
  });

  // Enhanced modal animations
  const modals = document.querySelectorAll(".modal");
  modals.forEach(modal => {
    modal.addEventListener("show.bs.modal", function() {
      this.style.opacity = "0";
      this.style.transform = "scale(0.8)";
      
      setTimeout(() => {
        this.style.transition = "all 0.3s ease";
        this.style.opacity = "1";
        this.style.transform = "scale(1)";
      }, 10);
    });
  });

  // Add smooth scrolling for pagination
  const paginationLinks = document.querySelectorAll(".pagination-prev, .pagination-next");
  paginationLinks.forEach(link => {
    link.addEventListener("click", function(e) {
      e.preventDefault();
      const href = this.getAttribute("href");
      
      // Add loading state
      this.style.opacity = "0.6";
      this.style.pointerEvents = "none";
      
      // Smooth scroll to top
      window.scrollTo({
        top: 0,
        behavior: "smooth"
      });
      
      // Navigate after scroll
      setTimeout(() => {
        window.location.href = href;
      }, 500);
    });
  });

  // Enhanced table row click effects
  inventoryRows.forEach(row => {
    row.addEventListener("click", function(e) {
      // Don't trigger if clicking on buttons or interactive elements
      if (e.target.closest("button") || e.target.closest("a")) {
        return;
      }
      
      // Add subtle highlight effect
      this.style.background = "linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%)";
      this.style.transform = "translateY(-2px)";
      
      setTimeout(() => {
        this.style.background = "";
        this.style.transform = "";
      }, 1000);
    });
  });

  // Add CSS for pulse animation
  const style = document.createElement("style");
  style.textContent = `
    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
    
    .inventory-row {
      transition: all 0.3s ease;
    }
    
    .action-buttons .btn {
      transition: all 0.3s ease;
    }
    
    .quantity-btn {
      transition: all 0.3s ease;
    }
    
    .item-photo {
      transition: all 0.3s ease;
    }
    
    .info-item {
      transition: all 0.3s ease;
    }
    
    .pagination-prev,
    .pagination-next {
      transition: all 0.3s ease;
    }
    
    .form-control,
    .form-select {
      transition: all 0.3s ease;
    }
  `;
  document.head.appendChild(style);
});

