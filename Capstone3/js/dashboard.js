document.addEventListener("DOMContentLoaded", () => {
  // Live Clock Functionality
  function updateLiveClock() {
    try {
      const now = new Date()
      
      // Format time (HH:MM:SS)
      const timeString = now.toLocaleTimeString('en-US', {
        hour12: false,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
      })
      
      // Format date (Day, Month DD, YYYY)
      const dateString = now.toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric'
      })
      
      // Update the clock elements
      const timeElement = document.getElementById('liveTime')
      const dateElement = document.getElementById('liveDate')
      
      if (timeElement) {
        timeElement.textContent = timeString
      } else {
        console.log('Time element not found')
      }
      
      if (dateElement) {
        dateElement.textContent = dateString
      } else {
        console.log('Date element not found')
      }
    } catch (error) {
      console.error('Clock update error:', error)
    }
  }
  
  // Wait a bit for DOM to be fully ready, then update clock
  setTimeout(() => {
    updateLiveClock()
    setInterval(updateLiveClock, 1000)
  }, 100)

  // Sidebar Toggle
  const sidebarToggle = document.getElementById("sidebarToggle")
  const sidebar = document.querySelector(".sidebar")
  const mainContent = document.querySelector(".main-content")

  if (sidebarToggle) {
    sidebarToggle.addEventListener("click", () => {
      sidebar.classList.toggle("active")
      mainContent.classList.toggle("active")
    })
  }

  // Enhanced User Dropdown
  const userDropdownBtn = document.getElementById("userDropdown")
  const userDropdownMenu = document.querySelector(".user-dropdown-menu")

  // Notification Dropdown
  const notificationBtn = document.getElementById("notificationBtn")
  const notificationDropdown = document.getElementById("notificationDropdown")

  if (notificationBtn && notificationDropdown) {
    notificationBtn.addEventListener("click", (e) => {
      e.stopPropagation()
      notificationDropdown.style.display = notificationDropdown.style.display === "block" ? "none" : "block"
      // Close user dropdown if open
      const userDropdownInstance = bootstrap.Dropdown.getInstance(userDropdownBtn)
      if (userDropdownInstance) {
        userDropdownInstance.hide()
      }
    })
  }

  if (userDropdownBtn && userDropdownMenu) {
    // Initialize Bootstrap dropdown
    const userDropdown = new bootstrap.Dropdown(userDropdownBtn, {
      autoClose: true,
      boundary: 'viewport'
    })

    // Enhanced click handling
    userDropdownBtn.addEventListener("click", (e) => {
      e.stopPropagation()
      // Close notification dropdown if open
      if (notificationDropdown) {
        notificationDropdown.style.display = "none"
      }
    })

    // Handle dropdown item clicks
    const dropdownItems = userDropdownMenu.querySelectorAll('.dropdown-item')
    dropdownItems.forEach(item => {
      item.addEventListener('click', (e) => {
        // Add loading state for logout
        if (item.href.includes('logout.php')) {
          e.preventDefault()
          item.innerHTML = '<i class="bi bi-arrow-clockwise spin me-2"></i>Logging out...'
          setTimeout(() => {
            window.location.href = 'logout.php'
          }, 1000)
        }
      })
    })
  }

  // Close dropdowns when clicking outside
  document.addEventListener("click", (e) => {
    // Close notification dropdown
    if (notificationDropdown && !e.target.closest('.notification-dropdown')) {
      notificationDropdown.style.display = "none"
    }
    
    // Close user dropdown if clicking outside
    if (userDropdownMenu && !e.target.closest('.dropdown')) {
      const userDropdown = bootstrap.Dropdown.getInstance(userDropdownBtn)
      if (userDropdown) {
        userDropdown.hide()
      }
    }
  })

  // Handle escape key to close dropdowns
  document.addEventListener("keydown", (e) => {
    if (e.key === 'Escape') {
      // Close notification dropdown
      if (notificationDropdown) {
        notificationDropdown.style.display = "none"
      }
      
      // Close user dropdown
      if (userDropdownBtn) {
        const userDropdown = bootstrap.Dropdown.getInstance(userDropdownBtn)
        if (userDropdown) {
          userDropdown.hide()
        }
      }
    }
  })

  // Mark all notifications as read
  const markAllRead = document.getElementById("markAllRead")

  if (markAllRead) {
    markAllRead.addEventListener("click", (e) => {
      e.preventDefault()

      fetch("ajax/mark_notifications_read.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
      })
        .then((response) => response.json())
        .then((data) => {
          if (data.success) {
            const unreadNotifications = document.querySelectorAll(".notification-item.unread")
            unreadNotifications.forEach((notification) => {
              notification.classList.remove("unread")
            })

            const notificationBadge = document.querySelector(".notification-badge")
            if (notificationBadge) {
              notificationBadge.style.display = "none"
            }
          }
        })
        .catch((error) => {
          console.error("Error:", error)
        })
    })
  }

  // Animate stats cards on load
  const statsCards = document.querySelectorAll('.stats-card')
  statsCards.forEach((card, index) => {
    card.style.opacity = '0'
    card.style.transform = 'translateY(20px)'
    
    setTimeout(() => {
      card.style.transition = 'all 0.6s ease'
      card.style.opacity = '1'
      card.style.transform = 'translateY(0)'
    }, index * 100)
  })

  // Animate delivery stats cards
  const deliveryCards = document.querySelectorAll('.delivery-stat-card')
  deliveryCards.forEach((card, index) => {
    card.style.opacity = '0'
    card.style.transform = 'translateX(-20px)'
    
    setTimeout(() => {
      card.style.transition = 'all 0.5s ease'
      card.style.opacity = '1'
      card.style.transform = 'translateX(0)'
    }, 500 + (index * 150))
  })


  // Add hover effects to table rows
  const tableRows = document.querySelectorAll('.table tbody tr')
  tableRows.forEach(row => {
    row.addEventListener('mouseenter', () => {
      row.style.transform = 'translateX(5px)'
      row.style.transition = 'transform 0.2s ease'
    })
    
    row.addEventListener('mouseleave', () => {
      row.style.transform = 'translateX(0)'
    })
  })

})

