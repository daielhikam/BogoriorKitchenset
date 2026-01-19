// js/header-manager.js - Manages header behavior and real-time updates
class HeaderManager {
    constructor() {
        this.apiBaseUrl = window.location.hostname.includes('localhost') 
            ? 'http://localhost/bogorior-admin/api' 
            : 'api';
        this.refreshInterval = 60000; // 60 seconds
        this.refreshTimer = null;
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.startAutoRefresh();
        this.loadInitialData();
    }
    
    setupEventListeners() {
        // User dropdown
        const userBtn = document.getElementById('userDropdownBtn');
        const userDropdown = document.getElementById('userDropdown');
        
        if (userBtn && userDropdown) {
            userBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggleDropdown(userDropdown);
            });
        }
        
        // Notification dropdown
        this.setupDropdown('notificationBtn', 'notificationDropdown');
        
        // Message dropdown
        this.setupDropdown('messageBtn', 'messageDropdown');
        
        // Theme toggle
        const themeToggle = document.getElementById('themeToggle');
        if (themeToggle) {
            themeToggle.addEventListener('click', () => {
                this.toggleTheme();
            });
        }
        
        // Search input
        const searchInput = document.querySelector('.search-input');
        if (searchInput) {
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.performSearch(searchInput.value);
                }
            });
        }
        
        // Mark all as read buttons
        const markAllReadBtns = document.querySelectorAll('.mark-all-read');
        markAllReadBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.markAllAsRead(btn.closest('.notification-dropdown, .message-dropdown'));
            });
        });
        
        // Quick logout
        const quickLogoutBtn = document.getElementById('quickLogout');
        if (quickLogoutBtn) {
            quickLogoutBtn.addEventListener('click', (e) => {
                e.preventDefault();
                    this.handleLogout();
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
    
    startAutoRefresh() {
        // Clear any existing timer
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
        }
        
        // Set new timer
        this.refreshTimer = setInterval(() => {
            if (!document.hidden) {
                this.refreshAllData();
            }
        }, this.refreshInterval);
    }
    
    async loadInitialData() {
        await Promise.all([
            this.updateUserInfo(),
            this.updateNotifications(),
            this.updateMessages()
        ]);
    }
    
    async refreshAllData() {
        await Promise.all([
            this.updateUserInfo(),
            this.updateNotifications(),
            this.updateMessages()
        ]);
    }
    
    async updateUserInfo() {
        try {
            const userData = localStorage.getItem('admin_user');
            if (!userData) return;
            
            const user = JSON.parse(userData);
            
            // Update header user info
            const headerUserNameElement = document.getElementById('headerUserName');
            const headerUserRoleElement = document.getElementById('headerUserRole');
            const dropdownUserNameElement = document.getElementById('dropdownUserName');
            const dropdownUserEmailElement = document.getElementById('dropdownUserEmail');
            
            if (headerUserNameElement) headerUserNameElement.textContent = user.nama_lengkap || user.username;
            if (headerUserRoleElement) headerUserRoleElement.textContent = this.formatRole(user.role);
            if (dropdownUserNameElement) dropdownUserNameElement.textContent = user.nama_lengkap || user.username;
            if (dropdownUserEmailElement) dropdownUserEmailElement.textContent = user.email;
            
            // Update avatars
            this.updateAvatars(user.nama_lengkap || user.username);
            
        } catch (error) {
            console.error('Error updating user info:', error);
        }
    }
    
    async updateNotifications() {
        try {
            const notificationList = document.getElementById('notificationList');
            const notificationCount = document.getElementById('notificationCount');
            
            if (!notificationList) return;
            
            // Fetch notifications from API
            const response = await fetch(`${this.apiBaseUrl}/notifications.php?action=get_all&limit=5`);
            const data = await response.json();
            
            if (data.success && data.notifications) {
                // Clear existing notifications
                notificationList.innerHTML = '';
                
                // Add notifications
                data.notifications.forEach(notification => {
                    const notificationElement = document.createElement('div');
                    notificationElement.className = `notification-item ${!notification.read ? 'unread' : ''}`;
                    
                    notificationElement.innerHTML = `
                        <div class="notification-content">
                            <div class="notification-icon ${notification.tipe_notifikasi}">
                                <i class="${this.getNotificationIcon(notification.tipe_notifikasi)}"></i>
                            </div>
                            <div class="notification-details">
                                <div class="notification-title">${notification.judul}</div>
                                <div class="notification-message">${notification.pesan}</div>
                                <div class="notification-time">${notification.time_ago}</div>
                            </div>
                        </div>
                    `;
                    
                    notificationList.appendChild(notificationElement);
                });
                
                // Update count
                const unreadCount = data.notifications.filter(n => !n.read).length;
                if (notificationCount) {
                    notificationCount.textContent = unreadCount;
                    notificationCount.style.display = unreadCount > 0 ? 'flex' : 'none';
                }
            }
            
        } catch (error) {
            console.error('Error updating notifications:', error);
            
            // Fallback to mock data if API fails
            const notificationList = document.getElementById('notificationList');
            const notificationCount = document.getElementById('notificationCount');
            
            if (!notificationList) return;
            
            // Mock data for demo
            const mockNotifications = [
                {
                    judul: 'New Customer',
                    pesan: 'Ahmad Rizki just registered as a new customer',
                    time_ago: '10 minutes ago',
                    read: false,
                    tipe_notifikasi: 'info'
                },
                {
                    judul: 'Project Update',
                    pesan: 'Project #KS2024-0001 has been updated to "In Progress"',
                    time_ago: '1 hour ago',
                    read: false,
                    tipe_notifikasi: 'warning'
                },
                {
                    judul: 'System Maintenance',
                    pesan: 'Scheduled maintenance will occur tonight at 2 AM',
                    time_ago: '3 hours ago',
                    read: true,
                    tipe_notifikasi: 'warning'
                }
            ];
            
            // Clear existing notifications
            notificationList.innerHTML = '';
            
            // Add mock notifications
            mockNotifications.forEach(notification => {
                const notificationElement = document.createElement('div');
                notificationElement.className = `notification-item ${!notification.read ? 'unread' : ''}`;
                
                notificationElement.innerHTML = `
                    <div class="notification-content">
                        <div class="notification-icon ${notification.tipe_notifikasi}">
                            <i class="${this.getNotificationIcon(notification.tipe_notifikasi)}"></i>
                        </div>
                        <div class="notification-details">
                            <div class="notification-title">${notification.judul}</div>
                            <div class="notification-message">${notification.pesan}</div>
                            <div class="notification-time">${notification.time_ago}</div>
                        </div>
                    </div>
                `;
                
                notificationList.appendChild(notificationElement);
            });
            
            // Update count
            const unreadCount = mockNotifications.filter(n => !n.read).length;
            if (notificationCount) {
                notificationCount.textContent = unreadCount;
                notificationCount.style.display = unreadCount > 0 ? 'flex' : 'none';
            }
        }
    }
    
    async updateMessages() {
        try {
            const messageList = document.getElementById('messageList');
            const messageCount = document.getElementById('messageCount');
            
            if (!messageList) return;
            
            // Fetch messages from API
            const response = await fetch(`${this.apiBaseUrl}/messages.php?action=get_all&limit=5`);
            const data = await response.json();
            
            if (data.success && data.messages) {
                // Clear existing messages
                messageList.innerHTML = '';
                
                // Add messages
                data.messages.forEach(message => {
                    const messageElement = document.createElement('div');
                    messageElement.className = `message-item ${!message.read ? 'unread' : ''}`;
                    
                    messageElement.innerHTML = `
                        <div class="message-content">
                            <div class="message-avatar">${this.getInitials(message.sender)}</div>
                            <div class="message-details">
                                <div class="message-sender">${message.sender}</div>
                                <div class="message-text">${message.message}</div>
                                <div class="message-time">${message.time_ago}</div>
                            </div>
                        </div>
                    `;
                    
                    messageList.appendChild(messageElement);
                });
                
                // Update count
                const unreadCount = data.messages.filter(m => !m.read).length;
                if (messageCount) {
                    messageCount.textContent = unreadCount;
                    messageCount.style.display = unreadCount > 0 ? 'flex' : 'none';
                }
            }
            
        } catch (error) {
            console.error('Error updating messages:', error);
            
            // Fallback to mock data if API fails
            const messageList = document.getElementById('messageList');
            const messageCount = document.getElementById('messageCount');
            
            if (!messageList) return;
            
            // Mock data for demo
            const mockMessages = [
                {
                    sender: 'Budi Santoso',
                    message: 'Hi, I would like to inquire about kitchen set pricing',
                    time_ago: '15 minutes ago',
                    read: false
                },
                {
                    sender: 'Sari Dewi',
                    message: 'Thank you for the consultation yesterday',
                    time_ago: '2 hours ago',
                    read: false
                },
                {
                    sender: 'Rudi Hartono',
                    message: 'Can you send me the catalog?',
                    time_ago: '5 hours ago',
                    read: true
                },
                {
                    sender: 'Linda Wijaya',
                    message: 'I have sent the payment confirmation',
                    time_ago: 'Yesterday',
                    read: true
                },
                {
                    sender: 'Ahmad Rizki',
                    message: 'When can we schedule the installation?',
                    time_ago: 'Yesterday',
                    read: true
                }
            ];
            
            // Clear existing messages
            messageList.innerHTML = '';
            
            // Add mock messages
            mockMessages.forEach(message => {
                const messageElement = document.createElement('div');
                messageElement.className = `message-item ${!message.read ? 'unread' : ''}`;
                
                messageElement.innerHTML = `
                    <div class="message-content">
                        <div class="message-avatar">${this.getInitials(message.sender)}</div>
                        <div class="message-details">
                            <div class="message-sender">${message.sender}</div>
                            <div class="message-text">${message.message}</div>
                            <div class="message-time">${message.time_ago}</div>
                        </div>
                    </div>
                `;
                
                messageList.appendChild(messageElement);
            });
            
            // Update count
            const unreadCount = mockMessages.filter(m => !m.read).length;
            if (messageCount) {
                messageCount.textContent = unreadCount;
                messageCount.style.display = unreadCount > 0 ? 'flex' : 'none';
            }
        }
    }
    
    updateAvatars(name) {
        const avatarUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=059669&color=fff&size=128`;
        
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
                    element.src = avatarUrl;
                    element.alt = name;
                }
            });
        });
    }
    
    toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        
        const themeIcon = document.getElementById('themeIcon');
        if (themeIcon) {
            themeIcon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }
    }
    
    performSearch(query) {
        if (!query.trim()) return;
        
        console.log('Searching for:', query);
        // Implement search logic here
        this.showNotification('Search', `Searching for: ${query}`, 'info');
    }
    
    markAllAsRead(dropdown) {
        if (!dropdown) return;
        
        const items = dropdown.querySelectorAll('.notification-item, .message-item');
        items.forEach(item => {
            item.classList.remove('unread');
        });
        
        // Update count
        const countElement = dropdown.parentElement.querySelector('.notification-count, .message-count');
        if (countElement) {
            countElement.style.display = 'none';
        }
        
        // Call API to mark all as read
        const action = dropdown.classList.contains('notification-dropdown') ? 'notifications' : 'messages';
        
        fetch(`${this.apiBaseUrl}/${action}.php?action=mark_all_read`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.showNotification('Success', 'All items marked as read', 'success');
            } else {
                this.showNotification('Error', 'Failed to mark items as read', 'error');
            }
        })
        .catch(error => {
            console.error('Error marking all as read:', error);
            this.showNotification('Error', 'Failed to mark items as read', 'error');
        });
    }
    
    async handleLogout() {
        try {
            const token = localStorage.getItem('admin_token');
            
            // Try API logout
            if (token) {
                try {
                    await fetch(`${this.apiBaseUrl}/auth.php`, {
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
            localStorage.removeItem('admin_token');
            localStorage.removeItem('admin_user');
            
            this.showNotification('Success', 'Logout successful', 'success');
            
            setTimeout(() => {
                window.location.href = `${this.apiBaseUrl}/index.html`;
            }, 1500);
            
        } catch (error) {
            console.error('Logout Error:', error);
            this.showNotification('Error', 'Failed to logout', 'error');
        }
    }
    
    // Utility methods
    formatRole(role) {
        const roleMap = {
            'super_admin': 'Super Admin',
            'admin': 'Admin',
            'desainer': 'Desainer',
            'marketing': 'Marketing',
            'cs': 'Customer Service'
        };
        return roleMap[role] || role;
    }
    
    getInitials(name) {
        if (!name) return '--';
        
        const parts = name.split(' ');
        if (parts.length >= 2) {
            return parts[0].charAt(0) + parts[1].charAt(0);
        } else {
            return name.substring(0, 2).toUpperCase();
        }
    }
    
    getNotificationIcon(type) {
        const iconMap = {
            'info': 'fas fa-info-circle',
            'success': 'fas fa-check-circle',
            'warning': 'fas fa-exclamation-triangle',
            'danger': 'fas fa-exclamation-circle'
        };
        return iconMap[type] || 'fas fa-info-circle';
    }
    
    showNotification(title, message, type = 'info') {
        // Remove existing notifications
        const existing = document.querySelectorAll('.header-notification');
        existing.forEach(n => n.remove());
        
        const notification = document.createElement('div');
        notification.className = `header-notification ${type}`;
        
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
        if (!document.getElementById('header-notification-styles')) {
            this.addNotificationStyles();
        }
        
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.addEventListener('click', () => {
            notification.remove();
        });
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
    
    addNotificationStyles() {
        const style = document.createElement('style');
        style.id = 'header-notification-styles';
        style.textContent = `
            .header-notification {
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
            .header-notification.success { border-left-color: var(--color-success); }
            .header-notification.error { border-left-color: var(--color-danger); }
            .header-notification.warning { border-left-color: var(--color-warning); }
            .header-notification.info { border-left-color: var(--color-info); }
            .notification-icon {
                font-size: 1.5rem;
                margin-top: 2px;
            }
            .header-notification.success .notification-icon { color: var(--color-success); }
            .header-notification.error .notification-icon { color: var(--color-danger); }
            .header-notification.warning .notification-icon { color: var(--color-warning); }
            .header-notification.info .notification-icon { color: var(--color-info); }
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
    
    destroy() {
        // Clear auto refresh timer
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
        }
        
        console.log('✅ HeaderManager destroyed');
    }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.HeaderManager = new HeaderManager();
    });
} else {
    window.HeaderManager = new HeaderManager();
}