class BogoriorComponents {
    constructor() {
        this.userData = null;
        this.componentsLoaded = false;
        this.eventListeners = {};
        this.basePath = this.detectBasePath();
        this.footerManager = null;
        this.headerManager = null;
        this.mobileToggle = null;
        this.currentOverlay = null;
        this.activeDropdown = null;
        this.isMobile = window.innerWidth <= 1024;

        this.init();
    }
    
    on(event, callback) {
        if (!this.eventListeners[event]) {
            this.eventListeners[event] = [];
        }
        this.eventListeners[event].push(callback);
    }
    
    trigger(event, data = null) {
        if (this.eventListeners[event]) {
            this.eventListeners[event].forEach(callback => {
                try {
                    callback(data);
                } catch (error) {
                    console.error(`Error in ${event} callback:`, error);
                }
            });
        }
    }
    
    async init() {
        try {
            await this.loadUserData();
            await this.loadComponents();
            
            this.setupLayout();
            this.setupComponents();
            
            this.componentsLoaded = true;
            this.trigger('components:loaded');
        } catch (error) {
            console.error('❌ Init Error:', error);
            this.showFallbackComponents();
        }
    }
    
    detectBasePath() {
        const currentPath = window.location.pathname;
        if (currentPath.includes('/admin/')) {
            return '../';
        }
        return './';
    }
    
    setupLayout() {
        // Tambahkan class untuk layout
        document.body.classList.add('app-loaded');
        
        // Setup mobile detection
        this.checkMobile();
        window.addEventListener('resize', () => {
            this.checkMobile();
        });
    }
    
    checkMobile() {
        this.isMobile = window.innerWidth <= 1024;
        if (this.isMobile) {
            document.body.classList.add('mobile-view');
            document.body.classList.remove('sidebar-collapsed');
        } else {
            document.body.classList.remove('mobile-view');
        }
    }
    
    async loadUserData() {
        try {
            const token = localStorage.getItem('admin_token');
            const userData = localStorage.getItem('admin_user');
            
            if (!token || !userData) {
                this.redirectToLogin();
                return;
            }
            
            this.userData = JSON.parse(userData);
        } catch (error) {
            console.error('Error loading user data:', error);
            this.redirectToLogin();
        }
    }
    
    redirectToLogin() {
        if (!window.location.pathname.includes('index.html') && 
            !window.location.pathname.includes('register.html')) {
            setTimeout(() => {
                window.location.href = `${this.basePath}index.html`;
            }, 1000);
        }
    }
    
    async loadComponents() {
        try {
            await this.loadComponent('sidebar-container', 'components/sidebar.html');
            await this.loadComponent('header-container', 'components/header.html');
            await this.loadComponent('footer-container', 'components/footer.html');
        } catch (error) {
            console.error('❌ Error loading components:', error);
            throw error;
        }
    }
    
    async loadComponent(containerId, componentPath) {
        const container = document.getElementById(containerId);
        if (!container) {
            throw new Error(`Container ${containerId} not found`);
        }
        
        const url = `${this.basePath}${componentPath}`;
        const response = await fetch(url);
        if (!response.ok) {
            throw new Error(`Failed to load ${componentPath} (${response.status})`);
        }
        
        const html = await response.text();
        container.innerHTML = html;
    }
    
    setupComponents() {
        this.setupSidebar();
        this.setupHeader();
        this.setupTheme();
        this.updateUserInfo();
        this.fixNavigationLinks();
        this.highlightActiveMenu();
        this.setupEventListeners();
        this.initializeResponsiveLayout();
        
        // Initialize managers
        if (typeof FooterManager !== 'undefined') {
            this.footerManager = new FooterManager();
        }
        
        if (typeof HeaderManager !== 'undefined') {
            this.headerManager = new HeaderManager();
        }
    }
    
    setupSidebar() {
        const sidebar = document.querySelector('.sidebar');
        if (!sidebar) return;
        
        // Setup sidebar toggle
        const sidebarToggle = document.querySelector('#sidebarToggle, .sidebar-toggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.toggleSidebar();
            });
        }
        
        // Set initial state
        const savedState = localStorage.getItem('sidebar_collapsed');
        if (savedState === 'true' && !this.isMobile) {
            this.collapseSidebar(true);
        }
        
        this.setupMobileSidebar();
    }
    
    toggleSidebar() {
        if (this.isMobile) {
            this.toggleMobileSidebar();
        } else {
            const isCollapsed = document.body.classList.contains('sidebar-collapsed');
            if (isCollapsed) {
                this.expandSidebar();
            } else {
                this.collapseSidebar();
            }
        }
    }
    
    collapseSidebar(initialLoad = false) {
        if (this.isMobile) return;
        
        document.body.classList.add('sidebar-collapsed');
        if (!initialLoad) {
            localStorage.setItem('sidebar_collapsed', 'true');
        }
    }
    
    expandSidebar(initialLoad = false) {
        if (this.isMobile) return;
        
        document.body.classList.remove('sidebar-collapsed');
        if (!initialLoad) {
            localStorage.setItem('sidebar_collapsed', 'false');
        }
    }
    
    setupMobileSidebar() {
        // Create mobile toggle button
        const existingToggle = document.querySelector('.mobile-sidebar-toggle');
        if (existingToggle) {
            existingToggle.remove();
        }
        
        const mobileToggle = document.createElement('div');
        mobileToggle.className = 'mobile-sidebar-toggle';
        mobileToggle.innerHTML = `
            <button type="button" class="toggle-btn">
                <i class="fas fa-bars"></i>
            </button>
        `;
        
        document.body.appendChild(mobileToggle);
        this.mobileToggle = mobileToggle;
        
        const toggleBtn = mobileToggle.querySelector('.toggle-btn');
        toggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.toggleMobileSidebar();
        });
        
        // Setup responsive behavior
        this.setupResponsiveSidebar();
        
        // Close sidebar on escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && document.body.classList.contains('mobile-sidebar-open')) {
                this.closeMobileSidebar();
            }
        });
    }
    
    setupResponsiveSidebar() {
        const checkResponsive = () => {
            this.checkMobile();
            
            if (this.isMobile) {
                if (this.mobileToggle) {
                    this.mobileToggle.style.display = 'flex';
                }
                document.body.classList.remove('sidebar-collapsed');
                document.body.classList.remove('mobile-sidebar-open');
                this.removeOverlay();
            } else {
                if (this.mobileToggle) {
                    this.mobileToggle.style.display = 'none';
                }
                document.body.classList.remove('mobile-sidebar-open');
                this.removeOverlay();
                
                // Restore saved state
                const savedState = localStorage.getItem('sidebar_collapsed');
                if (savedState === 'true') {
                    this.collapseSidebar(true);
                }
            }
        };
        
        checkResponsive();
        
        let resizeTimeout;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(() => {
                checkResponsive();
                this.trigger('window:resize');
            }, 250);
        });
    }
    
    openMobileSidebar() {
        document.body.classList.add('mobile-sidebar-open');
        
        const toggleBtn = this.mobileToggle?.querySelector('.toggle-btn');
        if (toggleBtn) {
            toggleBtn.classList.add('active');
            toggleBtn.innerHTML = '<i class="fas fa-times"></i>';
        }
        
        this.createOverlay();
    }
    
    closeMobileSidebar() {
        document.body.classList.remove('mobile-sidebar-open');
        
        const toggleBtn = this.mobileToggle?.querySelector('.toggle-btn');
        if (toggleBtn) {
            toggleBtn.classList.remove('active');
            toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
        }
        
        this.removeOverlay();
    }
    
    toggleMobileSidebar() {
        if (document.body.classList.contains('mobile-sidebar-open')) {
            this.closeMobileSidebar();
        } else {
            this.openMobileSidebar();
        }
    }
    
    createOverlay() {
        this.removeOverlay();
        
        const overlay = document.createElement('div');
        overlay.id = 'mobile-sidebar-overlay';
        overlay.className = 'sidebar-overlay';
        
        overlay.addEventListener('click', () => {
            this.closeMobileSidebar();
        });
        
        document.body.appendChild(overlay);
        this.currentOverlay = overlay;
        
        // Animate in
        setTimeout(() => {
            overlay.classList.add('show');
        }, 10);
    }
    
    removeOverlay() {
        if (this.currentOverlay && this.currentOverlay.parentNode) {
            this.currentOverlay.parentNode.removeChild(this.currentOverlay);
            this.currentOverlay = null;
        }
    }
    
    setupHeader() {
        // Setup user dropdown
        const userBtn = document.getElementById('userDropdownBtn');
        const userDropdown = document.getElementById('userDropdown');
        
        if (userBtn && userDropdown) {
            userBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggleDropdown(userDropdown);
            });
        }
        
        // Update current time
        this.updateCurrentTime();
        
        // Setup search
        const searchInput = document.querySelector('.search-input');
        if (searchInput) {
            searchInput.addEventListener('focus', () => {
                searchInput.parentElement.classList.add('focused');
            });
            searchInput.addEventListener('blur', () => {
                searchInput.parentElement.classList.remove('focused');
            });
        }
    }
    
    setupDropdown(triggerId, dropdownId) {
        const trigger = document.getElementById(triggerId);
        const dropdown = document.getElementById(dropdownId);
        
        if (!trigger || !dropdown) return;
        
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            this.toggleDropdown(dropdown);
        });
    }
    
    toggleDropdown(dropdown) {
        if (this.activeDropdown && this.activeDropdown !== dropdown) {
            this.activeDropdown.classList.remove('show');
        }
        
        dropdown.classList.toggle('show');
        
        if (dropdown.classList.contains('show')) {
            this.activeDropdown = dropdown;
        } else {
            this.activeDropdown = null;
        }
    }
    
    setupTheme() {
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        
        if (!themeToggle || !themeIcon) return;
        
        const savedTheme = localStorage.getItem('theme') || 'light';
        this.setTheme(savedTheme);
        
        themeToggle.addEventListener('click', () => {
            const currentTheme = this.getCurrentTheme();
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            this.setTheme(newTheme);
        });
    }
    
    setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        
        const themeIcon = document.getElementById('themeIcon');
        if (themeIcon) {
            themeIcon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }
        
        this.trigger('theme:changed', theme);
    }
    
    getCurrentTheme() {
        return document.documentElement.getAttribute('data-theme') || 'light';
    }
    
    updateUserInfo() {
        if (!this.userData) return;
        
        const name = this.userData.nama_lengkap || this.userData.username;
        const role = this.formatRole(this.userData.role) || 'Admin';
        const email = this.userData.email || '';
        
        // Update elements
        const updateElement = (id, value) => {
            const element = document.getElementById(id);
            if (element) element.textContent = value;
        };
        
        updateElement('userName', name);
        updateElement('userRole', role);
        updateElement('headerUserName', name);
        updateElement('headerUserRole', role);
        updateElement('dropdownUserName', name);
        updateElement('dropdownUserEmail', email);
        
        this.updateAvatars();
    }
    
    formatRole(role) {
        const roles = {
            'super_admin': 'Super Admin',
            'admin': 'Admin',
            'desainer': 'Desainer',
            'marketing': 'Marketing',
            'cs': 'Customer Service'
        };
        return roles[role] || role;
    }
    
    updateAvatars() {
        if (!this.userData) return;
        
        const name = this.userData.nama_lengkap || this.userData.username || 'User';
        const uiAvatarUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=059669&color=fff&size=128`;
        
        // Update all avatar images
        const avatarSelectors = [
            '#userAvatar',
            '#headerAvatar',
            '#dropdownAvatar',
            '.user-avatar img',
            '.user-avatar-small img',
            '.dropdown-avatar img'
        ];
        
        avatarSelectors.forEach(selector => {
            const elements = document.querySelectorAll(selector);
            elements.forEach(element => {
                if (!element.src || element.src.includes('ui-avatars')) {
                    element.src = uiAvatarUrl;
                    element.alt = name;
                }
            });
        });
    }
    
    updateCurrentTime() {
        const timeElement = document.getElementById('currentTime');
        if (!timeElement) return;
        
        const updateTime = () => {
            const now = new Date();
            timeElement.textContent = now.toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            });
        };
        
        updateTime();
        setInterval(updateTime, 60000);
    }
    
    fixNavigationLinks() {
        const navLinks = document.querySelectorAll('.nav-link[href], .dropdown-item[href]');
        
        navLinks.forEach(link => {
            const href = link.getAttribute('href');
            if (!href || href === '#' || href.startsWith('http') || href.startsWith('javascript:')) return;
            
            // Fix relative paths
            if (this.basePath === '../' && !href.startsWith('../') && !href.startsWith('/')) {
                link.setAttribute('href', '../' + href);
            } else if (this.basePath === './' && href.startsWith('../')) {
                link.setAttribute('href', href.replace('../', ''));
            }
            
            // Add click handler for mobile
            link.addEventListener('click', () => {
                if (this.isMobile && document.body.classList.contains('mobile-sidebar-open')) {
                    this.closeMobileSidebar();
                }
            });
        });
    }
    
    highlightActiveMenu() {
        const currentPath = window.location.pathname;
        const currentFile = currentPath.split('/').pop();
        
        // Remove all active classes
        document.querySelectorAll('.nav-link').forEach(link => {
            link.classList.remove('active');
            const navItem = link.closest('.nav-item');
            if (navItem) navItem.classList.remove('active');
        });
        
        // Find and activate current link
        document.querySelectorAll('.nav-link[href]').forEach(link => {
            const href = link.getAttribute('href');
            if (!href || href === '#') return;
            
            const hrefFile = href.split('/').pop();
            if (currentFile === hrefFile || 
                (currentFile === '' && hrefFile === 'dashboard.html') ||
                (currentPath.includes(hrefFile.replace('.html', '')))) {
                link.classList.add('active');
                const navItem = link.closest('.nav-item');
                if (navItem) navItem.classList.add('active');
            }
        });
    }
    
    initializeResponsiveLayout() {
        // Add mobile sidebar styles
        if (!document.getElementById('mobile-sidebar-styles')) {
            this.addMobileSidebarStyles();
        }
        
        // Setup click outside for dropdowns
        document.addEventListener('click', (e) => {
            // Close dropdowns
            if (this.activeDropdown && !this.activeDropdown.contains(e.target)) {
                this.activeDropdown.classList.remove('show');
                this.activeDropdown = null;
            }
            
            // Close mobile sidebar when clicking outside
            if (this.isMobile && 
                document.body.classList.contains('mobile-sidebar-open') &&
                !e.target.closest('.sidebar') &&
                !e.target.closest('.mobile-sidebar-toggle')) {
                this.closeMobileSidebar();
            }
        });
    }
    
    addMobileSidebarStyles() {
        const style = document.createElement('style');
        style.id = 'mobile-sidebar-styles';
        style.textContent = `
            .mobile-sidebar-toggle {
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 300;
                display: none;
            }
            
            .mobile-sidebar-toggle .toggle-btn {
                background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
                color: white;
                border: none;
                width: 48px;
                height: 48px;
                border-radius: var(--radius-lg);
                cursor: pointer;
                font-size: 1.3rem;
                box-shadow: var(--shadow-md);
                transition: all var(--transition-normal);
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-sidebar-toggle .toggle-btn:hover {
                transform: scale(1.08);
                box-shadow: var(--shadow-lg);
            }
            
            .mobile-sidebar-toggle .toggle-btn.active {
                background: linear-gradient(135deg, var(--color-danger) 0%, #b91c1c 100%);
            }
            
            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                backdrop-filter: blur(3px);
                z-index: 299;
                opacity: 0;
                visibility: hidden;
                transition: all var(--transition-normal);
            }
            
            .sidebar-overlay.show {
                opacity: 1;
                visibility: visible;
            }
            
            @media (max-width: 1024px) {
                .mobile-sidebar-toggle {
                    display: flex !important;
                }
                
                .app-container {
                    grid-template-columns: 1fr;
                }
                
                #sidebar-container {
                    position: fixed;
                    top: 0;
                    left: -280px;
                    height: 100vh;
                    z-index: 300;
                    width: 280px !important;
                    transition: left var(--transition-normal);
                    box-shadow: var(--shadow-xl);
                }
                
                .mobile-sidebar-open #sidebar-container {
                    left: 0;
                }
                
                .main-content {
                    border-radius: 0;
                }
            }
            
            @media (max-width: 480px) {
                .mobile-sidebar-toggle {
                    top: 10px;
                    left: 10px;
                }
                
                .mobile-sidebar-toggle .toggle-btn {
                    width: 44px;
                    height: 44px;
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    setupEventListeners() {
        this.setupLogout();
        this.setupSearch();
    }
    
    setupLogout() {
        const logoutButtons = document.querySelectorAll('#logoutBtn, #quickLogout, [data-action="logout"]');
        
        logoutButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                this.showLogoutConfirmation();
            });
        });
    }
    
    setupSearch() {
        const searchInput = document.querySelector('.search-input');
        const searchBtn = document.querySelector('.search-btn');
        
        if (searchInput) {
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.performSearch(searchInput.value);
                }
            });
        }
        
        if (searchBtn) {
            searchBtn.addEventListener('click', () => {
                const searchInput = document.querySelector('.search-input');
                if (searchInput) {
                    this.performSearch(searchInput.value);
                }
            });
        }
    }
    
    performSearch(query) {
        if (!query.trim()) return;
        
        console.log('Searching for:', query);
        // Implement search logic here
        this.showNotification('Pencarian', `Mencari: ${query}`, 'info');
    }
    
    showLogoutConfirmation() {
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-overlay"></div>
            <div class="modal-content modal-sm">
                <div class="modal-header">
                    <h3 class="modal-title">
                        <i class="fas fa-sign-out-alt"></i>
                        Konfirmasi Logout
                    </h3>
                    <button class="modal-close" id="closeLogoutModal">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="text-center py-4">
                        <i class="fas fa-question-circle text-4xl text-warning mb-4"></i>
                        <h4 class="text-xl font-semibold mb-2">Anda yakin ingin logout?</h4>
                        <p class="text-gray-600">Anda akan keluar dari sistem admin Bogorior.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline" id="cancelLogoutBtn">
                        <i class="fas fa-times"></i>
                        <span>Batal</span>
                    </button>
                    <button class="btn btn-danger" id="confirmLogoutBtn">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Ya, Logout</span>
                    </button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        document.body.style.overflow = 'hidden';
        
        // Show modal
        setTimeout(() => {
            modal.classList.add('show');
        }, 10);
        
        this.setupLogoutModalEvents(modal);
    }
    
    setupLogoutModalEvents(modal) {
        const closeModal = () => {
            modal.classList.remove('show');
            setTimeout(() => {
                if (modal.parentNode) {
                    modal.remove();
                    document.body.style.overflow = '';
                }
            }, 300);
        };
        
        const closeBtn = document.getElementById('closeLogoutModal');
        const cancelBtn = document.getElementById('cancelLogoutBtn');
        const confirmBtn = document.getElementById('confirmLogoutBtn');
        
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
        if (confirmBtn) confirmBtn.addEventListener('click', () => {
            this.handleLogout();
        });
        
        const overlay = modal.querySelector('.modal-overlay');
        if (overlay) {
            overlay.addEventListener('click', closeModal);
        }
        
        const handleEscape = (e) => {
            if (e.key === 'Escape' && modal.parentNode) {
                closeModal();
                document.removeEventListener('keydown', handleEscape);
            }
        };
        document.addEventListener('keydown', handleEscape);
    }
    
    async handleLogout() {
        try {
            const confirmBtn = document.getElementById('confirmLogoutBtn');
            if (confirmBtn) {
                confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Memproses...</span>';
                confirmBtn.disabled = true;
            }
            
            const token = localStorage.getItem('admin_token');
            
            // Try API logout
            if (token) {
                try {
                    await fetch(`${this.basePath}api/auth.php`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=logout&token=${token}`
                    });
                } catch (apiError) {
                    console.warn('Logout API error:', apiError);
                }
            }
            
            // Clear all storage
            const itemsToClear = [
                'admin_token',
                'admin_user', 
                'remembered_admin',
                'sidebar_collapsed',
                'active_tabs',
                'tabs_expiry',
                'bogorior_tab_id',
                'theme'
            ];
            
            itemsToClear.forEach(item => {
                localStorage.removeItem(item);
            });
            
            sessionStorage.clear();
            
            this.showNotification('Berhasil', 'Logout berhasil', 'success');
            
            setTimeout(() => {
                window.location.href = `${this.basePath}index.html`;
            }, 1500);
            
        } catch (error) {
            console.error('Logout Error:', error);
            this.showNotification('Error', 'Gagal logout', 'error');
            
            const confirmBtn = document.getElementById('confirmLogoutBtn');
            if (confirmBtn) {
                confirmBtn.innerHTML = '<i class="fas fa-sign-out-alt"></i><span>Ya, Logout</span>';
                confirmBtn.disabled = false;
            }
        }
    }
    
    showNotification(title, message, type = 'info') {
        const existing = document.querySelectorAll('.global-notification');
        existing.forEach(n => n.remove());
        
        const notification = document.createElement('div');
        notification.className = `global-notification ${type}`;
        
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle'
        };
        
        notification.innerHTML = `
            <div class="notification-icon">
                <i class="${icons[type] || 'fas fa-info-circle'}"></i>
            </div>
            <div class="notification-content">
                <div class="notification-title">${title}</div>
                <div class="notification-message">${message}</div>
            </div>
            <button class="notification-close">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        document.body.appendChild(notification);
        
        // Add styles if not exist
        if (!document.getElementById('notification-styles')) {
            this.addNotificationStyles();
        }
        
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.addEventListener('click', () => {
            this.closeNotification(notification);
        });
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                this.closeNotification(notification);
            }
        }, 5000);
    }
    
    addNotificationStyles() {
        const style = document.createElement('style');
        style.id = 'notification-styles';
        style.textContent = `
            .global-notification {
                position: fixed;
                top: 20px;
                right: 20px;
                background: var(--color-light);
                border-radius: var(--radius-lg);
                box-shadow: var(--shadow-xl);
                padding: var(--space-4);
                min-width: 300px;
                max-width: 400px;
                z-index: var(--z-toast);
                display: flex;
                align-items: flex-start;
                gap: var(--space-3);
                animation: slideInRight 0.3s ease-out;
                border-left: 4px solid var(--color-info);
            }
            .global-notification.success { border-left-color: var(--color-success); }
            .global-notification.error { border-left-color: var(--color-danger); }
            .global-notification.warning { border-left-color: var(--color-warning); }
            .global-notification.info { border-left-color: var(--color-info); }
            .notification-icon {
                font-size: 1.5rem;
                margin-top: 2px;
            }
            .global-notification.success .notification-icon { color: var(--color-success); }
            .global-notification.error .notification-icon { color: var(--color-danger); }
            .global-notification.warning .notification-icon { color: var(--color-warning); }
            .global-notification.info .notification-icon { color: var(--color-info); }
            .notification-content {
                flex: 1;
                min-width: 0;
            }
            .notification-title {
                font-size: var(--text-sm);
                font-weight: var(--font-semibold);
                color: var(--color-dark);
                margin-bottom: 4px;
            }
            .notification-message {
                font-size: var(--text-sm);
                color: var(--color-gray-600);
                line-height: 1.4;
            }
            .notification-close {
                background: none;
                border: none;
                color: var(--color-gray-500);
                cursor: pointer;
                font-size: var(--text-sm);
                padding: 0;
                margin-top: 2px;
                transition: color var(--transition-fast);
            }
            .notification-close:hover {
                color: var(--color-gray-700);
            }
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }
    
    closeNotification(notification) {
        notification.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 300);
    }
    
    showFallbackComponents() {
        const sidebarContainer = document.getElementById('sidebar-container');
        if (sidebarContainer) {
            sidebarContainer.innerHTML = `
                <div class="p-4 bg-gray-200 h-full">
                    <h3 class="text-gray-600 mb-2">⚠️ Sidebar Error</h3>
                    <p class="text-gray-500 mb-4">Komponen gagal dimuat</p>
                    <button onclick="location.reload()" class="btn btn-info">
                        <i class="fas fa-redo"></i> Reload Page
                    </button>
                </div>
            `;
        }
        
        const headerContainer = document.getElementById('header-container');
        if (headerContainer) {
            headerContainer.innerHTML = `
                <div class="header">
                    <div class="header-left">
                        <span class="text-gray-600">Bogorior Admin</span>
                    </div>
                    <div class="header-right">
                        <button onclick="location.reload()" class="btn btn-sm btn-info">
                            <i class="fas fa-redo"></i> Reload
                        </button>
                    </div>
                </div>
            `;
        }
    }
    
    isComponentsLoaded() {
        return this.componentsLoaded;
    }
    
    updateBadge(badgeId, count) {
        const badge = document.getElementById(badgeId);
        if (!badge) return;
        
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = 'flex';
            badge.classList.add('pulse');
        } else {
            badge.style.display = 'none';
            badge.classList.remove('pulse');
        }
    }
    
    destroy() {
        // Cleanup event listeners
        this.eventListeners = {};
        
        // Remove mobile toggle
        if (this.mobileToggle) {
            this.mobileToggle.remove();
            this.mobileToggle = null;
        }
        
        // Remove overlay
        this.removeOverlay();
        
        // Remove styles
        const styles = ['mobile-sidebar-styles', 'notification-styles'];
        styles.forEach(id => {
            const style = document.getElementById(id);
            if (style) style.remove();
        });
        
        // Destroy managers
        if (this.footerManager) {
            this.footerManager.destroy();
            this.footerManager = null;
        }
        
        if (this.headerManager) {
            this.headerManager.destroy();
            this.headerManager = null;
        }
        
        console.log('✅ BogoriorComponents destroyed');
    }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.BogoriorComponents = new BogoriorComponents();
    });
} else {
    window.BogoriorComponents = new BogoriorComponents();
}

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { BogoriorComponents };
}