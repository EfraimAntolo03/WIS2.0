<div class="supplier-header">
    <div class="header-container">
        <div class="header-center">
            <div class="header-title">
                <i class="bi bi-speedometer2"></i>
                <span>Supplier Portal</span>
            </div>
    </div>
        
    <div class="header-right">
            <div class="user-dropdown">
                <a href="#" class="user-btn dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="user-avatar">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    <div class="user-info">
                        <div class="user-name"><?php echo isLoggedIn() ? htmlspecialchars($_SESSION['username']) : 'Guest'; ?></div>
                        <div class="user-role">Supplier</div>
                    </div>
                </a>
                
                <ul class="dropdown-menu  user-dropdown-menu" aria-labelledby="userDropdown">
                    <li>
                        <a class="dropdown-item logout-item" href="supplier_logout.php">
                            <i class="bi bi-box-arrow-left"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
/* Enhanced Supplier Header Design */
.supplier-header {
    background: linear-gradient(135deg, #16213e 0%, #1a1a2e 100%);
    border-bottom: 1px solid #2c3e50;
    position: sticky;
    top: 0;
    z-index: 1000;
}

.header-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 2rem;
    max-width: 100%;
    margin: 0 auto;
}

/* Header Center - Title */
.header-center {
    flex: 1;
    display: flex;
    justify-content: center;
}

.header-title {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #e8f4fd;
    font-size: 1.5rem;
    font-weight: 700;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.header-title i {
    color: #17a2b8;
    font-size: 1.8rem;
    text-shadow: 0 0 20px rgba(23, 162, 184, 0.5);
}

/* Header Right - User Dropdown */
.header-right {
    flex: 0 0 auto;
}

.user-dropdown {
    position: relative;
}

.user-btn {
    display: flex;
    align-items: center;
    gap: 1rem;
    background: linear-gradient(135deg, #1a1a2e, #16213e);
    border: 1px solid #2c3e50;
    border-radius: 15px;
    padding: 0.75rem 1.25rem;
    color: #e8f4fd;
    text-decoration: none;
    cursor: pointer;
}

.user-avatar {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #17a2b8, #138496);
    border-radius: 50%;
    color: #ffffff;
    font-size: 1.5rem;
}

.user-info {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.user-name {
    color: #e8f4fd;
    font-weight: 600;
    font-size: 1rem;
    line-height: 1.2;
}

.user-role {
    color: #b8c5d1;
    font-size: 0.8rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}


/* Dropdown Menu */
.user-dropdown-menu {
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
    border: 1px solid #2c3e50;
    border-radius: 15px;
    padding: 0.5rem 0;
    margin-top: 0.5rem;
    min-width: 250px;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1.25rem;
    color: #e8f4fd;
    text-decoration: none;
    font-weight: 500;
}

.logout-item {
    color: #ff6b6b !important;
}

.logout-item i {
    font-size: 1rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .header-container {
        padding: 0.75rem 1rem;
    }
    
    .header-title {
        font-size: 1.2rem;
    }
    
    .header-title i {
        font-size: 1.4rem;
    }
    
    .user-btn {
        padding: 0.5rem 1rem;
        gap: 0.75rem;
    }
    
    .user-avatar {
        width: 35px;
        height: 35px;
        font-size: 1.3rem;
    }
    
    .user-name {
        font-size: 0.9rem;
    }
    
    .user-role {
        font-size: 0.75rem;
    }
    
    .user-dropdown-menu {
        min-width: 200px;
    }
}

@media (max-width: 480px) {
    .header-container {
        padding: 0.5rem 0.75rem;
    }
    
    .header-title span {
        display: none;
    }
    
    .user-info {
        display: none;
    }
    
    .user-btn {
        padding: 0.5rem;
        border-radius: 50%;
        width: 45px;
        height: 45px;
        justify-content: center;
    }
    
    .user-dropdown-menu {
        min-width: 180px;
    }
}
</style>


