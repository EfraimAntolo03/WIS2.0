document.addEventListener("DOMContentLoaded", () => {
  // Character counter for message textarea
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

  // Enhanced form animations - don't disable buttons, just show feedback
  const forms = document.querySelectorAll('form');
  forms.forEach(form => {
    form.addEventListener('submit', function(e) {
      // Don't disable button - let form submit naturally
      // Just show visual feedback
      const submitBtn = this.querySelector('button[type="submit"]');
      if (submitBtn && !submitBtn.disabled) {
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';
        // Don't disable - allow form to submit normally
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

  // Enhanced delivery message interactions
  const deliveryMessages = document.querySelectorAll('.delivery-message');
  deliveryMessages.forEach(message => {
    message.addEventListener('mouseenter', function() {
      this.style.background = 'linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%)';
      this.style.borderLeft = '6px solid #f6c23e';
    });

    message.addEventListener('mouseleave', function() {
      this.style.background = '';
      this.style.borderLeft = '';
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
      this.style.boxShadow = '0 0 0 0.3rem rgba(28, 200, 138, 0.3)';
    });

    control.addEventListener('blur', function() {
      this.style.transform = 'scale(1)';
      this.style.boxShadow = '0 0 0 0.2rem rgba(28, 200, 138, 0.25)';
    });
  });

  // Enhanced modal animations
  const modals = document.querySelectorAll('.modal');
  modals.forEach(modal => {
    modal.addEventListener('show.bs.modal', function() {
      this.style.opacity = '0';
      this.style.transform = 'scale(0.8)';
      
      setTimeout(() => {
        this.style.transition = 'all 0.3s ease';
        this.style.opacity = '1';
        this.style.transform = 'scale(1)';
      }, 10);
    });
  });

  // Enhanced delivery action buttons
  const deliveryActions = document.querySelectorAll('.delivery-actions');
  deliveryActions.forEach(action => {
    action.addEventListener('mouseenter', function() {
      this.style.background = 'rgba(255, 255, 255, 0.95)';
      this.style.transform = 'translateY(-2px)';
      this.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.15)';
    });

    action.addEventListener('mouseleave', function() {
      this.style.background = 'rgba(255, 255, 255, 0.8)';
      this.style.transform = 'translateY(0)';
      this.style.boxShadow = 'none';
    });
  });

  // Enhanced accept/reject buttons - don't disable, just show feedback
  const acceptButtons = document.querySelectorAll('button[name="accept_delivery"]');
  acceptButtons.forEach(button => {
    button.addEventListener('click', function() {
      // Don't disable button - let form submit
      if (!this.disabled) {
        this.innerHTML = '<i class="bi bi-hourglass-split"></i> Accepting...';
      }
    });
  });

  const rejectButtons = document.querySelectorAll('.reject-btn');
  rejectButtons.forEach(button => {
    button.addEventListener('click', function() {
      // Add visual feedback
      this.style.transform = 'scale(0.95)';
      setTimeout(() => {
        this.style.transform = 'scale(1)';
      }, 150);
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

  // Enhanced delivery summary interactions
  const deliverySummaries = document.querySelectorAll('.delivery-summary');
  deliverySummaries.forEach(summary => {
    summary.addEventListener('mouseenter', function() {
      this.style.background = 'rgba(28, 200, 138, 0.05)';
      this.style.borderRadius = '8px';
      this.style.padding = '8px';
    });

    summary.addEventListener('mouseleave', function() {
      this.style.background = '';
      this.style.borderRadius = '';
      this.style.padding = '';
    });
  });

  // Enhanced avatar interactions
  const avatars = document.querySelectorAll('.avatar');
  avatars.forEach(avatar => {
    avatar.addEventListener('mouseenter', function() {
      this.style.transform = 'scale(1.1) rotate(5deg)';
      this.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.2)';
    });

    avatar.addEventListener('mouseleave', function() {
      this.style.transform = 'scale(1) rotate(0deg)';
      this.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.15)';
    });
  });

  // Enhanced badge interactions
  const badges = document.querySelectorAll('.badge');
  badges.forEach(badge => {
    badge.addEventListener('mouseenter', function() {
      this.style.transform = 'scale(1.1)';
      this.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.15)';
    });

    badge.addEventListener('mouseleave', function() {
      this.style.transform = 'scale(1)';
      this.style.boxShadow = 'none';
    });
  });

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
    
    .delivery-actions {
      transition: all 0.3s ease;
    }
    
    .delivery-summary {
      transition: all 0.3s ease;
    }
    
    .avatar {
      transition: all 0.3s ease;
    }
    
    .badge {
      transition: all 0.3s ease;
    }
    
    .delivery-message {
      transition: all 0.3s ease;
    }
  `;
  document.head.appendChild(style);
});

