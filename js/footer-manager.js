// js/footer-manager.js - Manages footer behavior and real-time updates
class FooterManager {
    constructor() {
        this.apiBaseUrl = window.location.hostname.includes('localhost') 
            ? 'http://localhost/bogorior-admin/api' 
            : 'api';
        this.refreshInterval = 30000; // 30 seconds
        this.refreshTimer = null;
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.startAutoRefresh();
        this.loadInitialData();
    }
    
    setupEventListeners() {
        // Refresh button
        const refreshBtn = document.getElementById('refreshAll');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                this.refreshAllData();
            });
        }
        
        // Clear cache button
        const clearCacheBtn = document.getElementById('clearCache');
        if (clearCacheBtn) {
            clearCacheBtn.addEventListener('click', () => {
                this.clearCache();
            });
        }
        
        // Session details button
        const sessionDetailsBtn = document.getElementById('sessionDetails');
        if (sessionDetailsBtn) {
            sessionDetailsBtn.addEventListener('click', () => {
                this.showSessionDetails();
            });
        }
        
        // Close modal button
        const closeModalBtn = document.getElementById('closeModal');
        if (closeModalBtn) {
            closeModalBtn.addEventListener('click', () => {
                this.closeSessionModal();
            });
        }
        
        // Copy session info button
        const copySessionBtn = document.getElementById('copySessionInfo');
        if (copySessionBtn) {
            copySessionBtn.addEventListener('click', () => {
                this.copySessionInfo();
            });
        }
        
        // Logout all sessions button
        const logoutAllBtn = document.getElementById('logoutAllSessions');
        if (logoutAllBtn) {
            logoutAllBtn.addEventListener('click', () => {
                this.logoutAllSessions();
            });
        }
        
        // Refresh session button
        const refreshSessionBtn = document.getElementById('refreshSession');
        if (refreshSessionBtn) {
            refreshSessionBtn.addEventListener('click', () => {
                this.refreshSession();
            });
        }
        
        // Refresh DB status button
        const refreshDBBtn = document.getElementById('refreshDBStatus');
        if (refreshDBBtn) {
            refreshDBBtn.addEventListener('click', () => {
                this.refreshDBStatus();
            });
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
            this.updateSystemStatus(),
            this.updateUserInfo(),
            this.updateOnlineUsers(),
            this.updateSystemInfo(),
            this.updateNotifications(),
            this.updateMessages()
        ]);
    }
    
    async refreshAllData() {
        await Promise.all([
            this.updateSystemStatus(),
            this.updateUserInfo(),
            this.updateOnlineUsers(),
            this.updateSystemInfo(),
            this.updateNotifications(),
            this.updateMessages()
        ]);
    }
    
    async updateSystemStatus() {
        try {
            // Update server status
            const serverResponse = await fetch(`${this.apiBaseUrl}/auth.php?action=ping`);
            const serverStatus = document.getElementById('serverStatus');
            const serverStatusIndicator = document.getElementById('serverStatusIndicator');
            
            if (serverResponse.ok) {
                if (serverStatus) serverStatus.textContent = 'Online';
                if (serverStatusIndicator) {
                    serverStatusIndicator.className = 'status-indicator online';
                }
            } else {
                if (serverStatus) serverStatus.textContent = 'Offline';
                if (serverStatusIndicator) {
                    serverStatusIndicator.className = 'status-indicator offline';
                }
            }
            
            // Update database status
            const dbResponse = await fetch(`${this.apiBaseUrl}/dashboard.php?action=ping`);
            const dbStatus = document.getElementById('dbStatus');
            const dbStatusIndicator = document.getElementById('dbStatusIndicator');
            
            if (dbResponse.ok) {
                if (dbStatus) dbStatus.textContent = 'Connected';
                if (dbStatusIndicator) {
                    dbStatusIndicator.className = 'status-indicator online';
                }
            } else {
                if (dbStatus) dbStatus.textContent = 'Disconnected';
                if (dbStatusIndicator) {
                    dbStatusIndicator.className = 'status-indicator offline';
                }
            }
            
            // Update last sync time
            const lastSyncElement = document.getElementById('lastSync');
            const lastDBSyncElement = document.getElementById('lastDBSync');
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit'
            });
            
            if (lastSyncElement) lastSyncElement.textContent = timeString;
            if (lastDBSyncElement) lastDBSyncElement.textContent = 'Just now';
            
        } catch (error) {
            console.error('Error updating system status:', error);
        }
    }
    
    async updateUserInfo() {
        try {
            const userData = localStorage.getItem('admin_user');
            if (!userData) return;
            
            const user = JSON.parse(userData);
            
            // Update current user card
            const userNameElement = document.getElementById('userName');
            const userRoleElement = document.getElementById('userRole');
            const userUsernameElement = document.getElementById('userUsername');
            const userIPElement = document.getElementById('userIP');
            const userLocationElement = document.getElementById('userLocation');
            const userLoginTimeElement = document.getElementById('userLoginTime');
            const userInitialsElement = document.getElementById('userInitials');
            
            if (userNameElement) userNameElement.textContent = user.nama_lengkap || user.username;
            if (userRoleElement) userRoleElement.textContent = this.formatRole(user.role);
            if (userUsernameElement) userUsernameElement.textContent = user.username;
            if (userIPElement) userIPElement.textContent = this.getClientIP();
            if (userLocationElement) userLocationElement.textContent = 'Indonesia';
            if (userLoginTimeElement) userLoginTimeElement.textContent = this.formatTime(new Date());
            if (userInitialsElement) {
                const name = user.nama_lengkap || user.username;
                userInitialsElement.textContent = this.getInitials(name);
            }
            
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
    
    async updateOnlineUsers() {
        try {
            // In a real implementation, you would fetch this from your API
            // For now, we'll simulate with mock data
            
            const onlineUsersList = document.getElementById('onlineUsersList');
            const onlineCountElement = document.getElementById('onlineCount');
            const activeSessionsElement = document.getElementById('activeSessions');
            
            if (!onlineUsersList) return;
            
            // Mock data for demo
            const mockUsers = [
                { name: 'Ahmad Rizki', role: 'Desainer', status: 'active' },
                { name: 'Sarah Wijaya', role: 'Marketing', status: 'active' },
                { name: 'Budi Santoso', role: 'Admin', status: 'idle' }
            ];
            
            // Clear existing users
            onlineUsersList.innerHTML = '';
            
            // Add mock users
            mockUsers.forEach(user => {
                const userElement = document.createElement('div');
                userElement.className = 'online-user';
                
                const statusClass = user.status === 'active' ? 'online' : 'idle';
                
                userElement.innerHTML = `
                    <div class="user-avatar-small">
                        ${this.getInitials(user.name)}
                    </div>
                    <div class="online-user-info">
                        <div class="online-user-name">${user.name}</div>
                        <div class="online-user-role">${user.role}</div>
                    </div>
                `;
                
                onlineUsersList.appendChild(userElement);
            });
            
            // Update count
            if (onlineCountElement) onlineCountElement.textContent = mockUsers.length;
            if (activeSessionsElement) activeSessionsElement.textContent = `${mockUsers.length + 1} active`;
            
        } catch (error) {
            console.error('Error updating online users:', error);
        }
    }
    
    async updateSystemInfo() {
        try {
            // In a real implementation, you would fetch this from your API
            // For now, we'll use static values
            
            const phpVersionElement = document.getElementById('phpVersion');
            const uptimeElement = document.getElementById('uptime');
            const memoryUsageElement = document.getElementById('memoryUsage');
            const apiResponseTimeElement = document.getElementById('apiResponseTime');
            const systemLoadElement = document.getElementById('systemLoad');
            const loadProgressElement = document.getElementById('loadProgress');
            
            if (phpVersionElement) phpVersionElement.textContent = '8.1.0';
            if (uptimeElement) uptimeElement.textContent = '15 days, 7 hours';
            if (memoryUsageElement) memoryUsageElement.textContent = '512 MB / 2 GB';
            
            // Simulate API response time
            if (apiResponseTimeElement) {
                const responseTime = Math.floor(Math.random() * 100) + 50;
                apiResponseTimeElement.textContent = `${responseTime}ms`;
            }
            
            // Simulate system load
            if (systemLoadElement && loadProgressElement) {
                const loadPercent = Math.floor(Math.random() * 40) + 10;
                systemLoadElement.textContent = `${loadPercent}%`;
                loadProgressElement.style.width = `${loadPercent}%`;
            }
            
        } catch (error) {
            console.error('Error updating system info:', error);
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
    
    showSessionDetails() {
        const modal = document.getElementById('sessionModal');
        if (!modal) return;
        
        // Get user data
        const userData = localStorage.getItem('admin_user');
        if (!userData) return;
        
        const user = JSON.parse(userData);
        
        // Populate modal with session details
        const modalUsername = document.getElementById('modalUsername');
        const modalFullName = document.getElementById('modalFullName');
        const modalRole = document.getElementById('modalRole');
        const modalLoginTime = document.getElementById('modalLoginTime');
        const modalDuration = document.getElementById('modalDuration');
        const modalIP = document.getElementById('modalIP');
        const modalBrowser = document.getElementById('modalBrowser');
        const modalDevice = document.getElementById('modalDevice');
        
        if (modalUsername) modalUsername.textContent = user.username;
        if (modalFullName) modalFullName.textContent = user.nama_lengkap || user.username;
        if (modalRole) modalRole.textContent = this.formatRole(user.role);
        if (modalLoginTime) modalLoginTime.textContent = this.formatDateTime(new Date());
        if (modalDuration) modalDuration.textContent = this.calculateSessionDuration();
        if (modalIP) modalIP.textContent = this.getClientIP();
        if (modalBrowser) modalBrowser.textContent = this.getBrowserInfo();
        if (modalDevice) modalDevice.textContent = this.getDeviceInfo();
        
        // Show modal
        modal.classList.add('show');
        document.body.classList.add('modal-open');
    }
    
    closeSessionModal() {
        const modal = document.getElementById('sessionModal');
        if (!modal) return;
        
        modal.classList.remove('show');
        document.body.classList.remove('modal-open');
    }
    
    copySessionInfo() {
        const userData = localStorage.getItem('admin_user');
        if (!userData) return;
        
        const user = JSON.parse(userData);
        
        const sessionInfo = `
Username: ${user.username}
Full Name: ${user.nama_lengkap || user.username}
Role: ${this.formatRole(user.role)}
Login Time: ${this.formatDateTime(new Date())}
Session Duration: ${this.calculateSessionDuration()}
IP Address: ${this.getClientIP()}
Browser: ${this.getBrowserInfo()}
Device: ${this.getDeviceInfo()}
        `.trim();
        
        // Copy to clipboard
        navigator.clipboard.writeText(sessionInfo)
            .then(() => {
                this.showNotification('Success', 'Session info copied to clipboard', 'success');
            })
            .catch(err => {
                console.error('Failed to copy session info: ', err);
                this.showNotification('Error', 'Failed to copy session info', 'error');
            });
    }
    
    async logoutAllSessions() {
        const token = localStorage.getItem('admin_token');
        if (!token) return;
        
        try {
            const response = await fetch(`${this.apiBaseUrl}/auth.php?action=logout`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=logout&token=${token}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification('Success', 'All other sessions have been logged out', 'success');
            } else {
                throw new Error(data.message || 'Failed to logout other sessions');
            }
        } catch (error) {
            console.error('Error logging out all sessions:', error);
            this.showNotification('Error', 'Failed to logout other sessions', 'error');
        }
    }
    
    async refreshSession() {
        try {
            const token = localStorage.getItem('admin_token');
            if (!token) return;
            
            // Simulate session refresh
            this.showNotification('Success', 'Session refreshed successfully', 'success');
            this.updateUserInfo();
            
        } catch (error) {
            console.error('Error refreshing session:', error);
            this.showNotification('Error', 'Failed to refresh session', 'error');
        }
    }
    
    async refreshDBStatus() {
        const refreshBtn = document.getElementById('refreshDBStatus');
        const originalText = refreshBtn.innerHTML;
        
        try {
            refreshBtn.disabled = true;
            refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            // Update database status
            const dbResponse = await fetch(`${this.apiBaseUrl}/dashboard.php?action=ping`);
            const dbStatus = document.getElementById('dbStatus');
            const dbStatusIndicator = document.getElementById('dbStatusIndicator');
            const lastDBSyncElement = document.getElementById('lastDBSync');
            
            if (dbResponse.ok) {
                if (dbStatus) dbStatus.textContent = 'Connected';
                if (dbStatusIndicator) {
                    dbStatusIndicator.className = 'status-indicator online';
                }
            } else {
                if (dbStatus) dbStatus.textContent = 'Disconnected';
                if (dbStatusIndicator) {
                    dbStatusIndicator.className = 'status-indicator offline';
                }
            }
            
            // Update last sync time
            const now = new Date();
            if (lastDBSyncElement) lastDBSyncElement.textContent = 'Just now';
            
            this.showNotification('Success', 'Database status refreshed', 'success');
            
        } catch (error) {
            console.error('Error refreshing database status:', error);
            this.showNotification('Error', 'Failed to refresh database status', 'error');
        } finally {
            refreshBtn.disabled = false;
            refreshBtn.innerHTML = originalText;
        }
    }
    
    clearCache() {
        // Clear application cache
        if ('caches' in window) {
            caches.keys().then(names => {
                names.forEach(name => {
                    caches.delete(name);
                });
            });
        }
        
        // Clear localStorage except for essential data
        const token = localStorage.getItem('admin_token');
        const user = localStorage.getItem('admin_user');
        
        localStorage.clear();
        
        if (token) localStorage.setItem('admin_token', token);
        if (user) localStorage.setItem('admin_user', user);
        
        this.showNotification('Success', 'Cache cleared successfully', 'success');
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
    
    formatTime(date) {
        return date.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    formatDateTime(date) {
        return date.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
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
    
    getClientIP() {
        // In a real implementation, you would get this from the server
        // For now, we'll return a mock IP
        return '192.168.1.100';
    }
    
    getBrowserInfo() {
        const userAgent = navigator.userAgent;
        let browserName = 'Unknown';
        
        if (userAgent.indexOf('Chrome') > -1) {
            browserName = 'Chrome';
        } else if (userAgent.indexOf('Safari') > -1) {
            browserName = 'Safari';
        } else if (userAgent.indexOf('Firefox') > -1) {
            browserName = 'Firefox';
        } else if (userAgent.indexOf('MSIE') > -1 || userAgent.indexOf('Trident/') > -1) {
            browserName = 'Internet Explorer';
        }
        
        return browserName;
    }
    
    getDeviceInfo() {
        const userAgent = navigator.userAgent;
        let deviceType = 'Desktop';
        
        if (/Mobile|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(userAgent)) {
            deviceType = 'Mobile';
        } else if (/Tablet|iPad/i.test(userAgent)) {
            deviceType = 'Tablet';
        }
        
        return deviceType;
    }
    
    calculateSessionDuration() {
        const sessionStart = localStorage.getItem('admin_session');
        if (!sessionStart) return 'Unknown';
        
        const startTime = new Date(parseInt(sessionStart));
        const now = new Date();
        const diffMs = now - startTime;
        
        const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
        const diffMins = Math.floor((diffMs % (1000 * 60 * 60)) / (1000 * 60));
        
        if (diffHours > 0) {
            return `${diffHours}h ${diffMins}m`;
        } else {
            return `${diffMins}m`;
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
        const existing = document.querySelectorAll('.footer-notification');
        existing.forEach(n => n.remove());
        
        const notification = document.createElement('div');
        notification.className = `footer-notification ${type}`;
        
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
        if (!document.getElementById('footer-notification-styles')) {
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
        style.id = 'footer-notification-styles';
        style.textContent = `
            .footer-notification {
                position: fixed;
                bottom: 20px;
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
                animation: slideInUp 0.3s ease-out;
                border-left: 4px solid var(--color-info);
            }
            .footer-notification.success { border-left-color: var(--color-success); }
            .footer-notification.error { border-left-color: var(--color-danger); }
            .footer-notification.warning { border-left-color: var(--color-warning); }
            .footer-notification.info { border-left-color: var(--color-info); }
            .notification-icon {
                font-size: 1.5rem;
                margin-top: 2px;
            }
            .footer-notification.success .notification-icon { color: var(--color-success); }
            .footer-notification.error .notification-icon { color: var(--color-danger); }
            .footer-notification.warning .notification-icon { color: var(--color-warning); }
            .footer-notification.info .notification-icon { color: var(--color-info); }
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
                padding: 0;
                margin-top: 2px;
                transition: color var(--transition-fast);
            }
            .notification-close:hover {
                color: var(--color-gray-700);
            }
            @keyframes slideInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            @keyframes slideOutDown {
                from {
                    opacity: 1;
                    transform: translateY(0);
                }
                to {
                    opacity: 0;
                    transform: translateY(20px);
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    destroy() {
        // Clear auto refresh timer
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
        }
        
        console.log('✅ FooterManager destroyed');
    }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.FooterManager = new FooterManager();
    });
} else {
    window.FooterManager = new FooterManager();
}