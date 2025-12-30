/**
 * Real-time Notification Manager
 * Handles browser notifications, real-time updates, and notification management
 */
class RealtimeNotificationManager {
    constructor() {
        this.isInitialized = false;
        this.sessionToken = this.generateSessionToken();
        this.pollInterval = null;
        this.lastCheckTime = null;
        this.notificationCallbacks = [];
        this.unreadCountCallbacks = [];
        this.userType = null;
        this.userId = null;
        this.isPolling = false;
        this.pollFrequency = 5000; // 5 seconds
        this.maxRetries = 3;
        this.retryCount = 0;
        
        // Browser notification support
        this.browserNotificationsSupported = 'Notification' in window;
        this.notificationPermission = this.browserNotificationsSupported ? 
            Notification.permission : 'denied';
        
        this.init();
    }
    
    /**
     * Initialize the notification manager
     */
    async init() {
        try {
            // Register session for real-time notifications
            await this.registerSession();
            
            // Request notification permission
            if (this.browserNotificationsSupported && this.notificationPermission === 'default') {
                await this.requestNotificationPermission();
            }
            
            // Start polling for notifications
            this.startPolling();
            
            // Register visibility change handler
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    this.refreshNotifications();
                }
            });
            
            // Register beforeunload handler
            window.addEventListener('beforeunload', () => {
                this.unregisterSession();
            });
            
            this.isInitialized = true;
            console.log('Real-time notifications initialized');
        } catch (error) {
            console.error('Failed to initialize real-time notifications:', error);
        }
    }
    
    /**
     * Generate a unique session token
     */
    generateSessionToken() {
        return 'session_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    }
    
    /**
     * Register user session for real-time notifications
     */
    async registerSession() {
        try {
            const token = localStorage.getItem('token');
            if (!token) return;
            
            const url = new URL('/api/realtime_notifications.php', window.location.origin);
            url.searchParams.set('token', token);

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`,
                    'X-Auth-Token': token
                },
                body: JSON.stringify({
                    action: 'register_session',
                    session_token: this.sessionToken
                })
            });
            
            const data = await response.json();
            if (data.success) {
                console.log('Session registered for real-time notifications');
            }
        } catch (error) {
            console.error('Failed to register session:', error);
        }
    }
    
    /**
     * Unregister user session
     */
    async unregisterSession() {
        try {
            const token = localStorage.getItem('token');
            if (!token) return;
            
            const url = new URL('/api/realtime_notifications.php', window.location.origin);
            url.searchParams.set('token', token);

            await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`,
                    'X-Auth-Token': token
                },
                body: JSON.stringify({
                    action: 'unregister_session',
                    session_token: this.sessionToken
                })
            });
        } catch (error) {
            console.error('Failed to unregister session:', error);
        }
    }
    
    /**
     * Request browser notification permission
     */
    async requestNotificationPermission() {
        try {
            const permission = await Notification.requestPermission();
            this.notificationPermission = permission;
            
            if (permission === 'granted') {
                console.log('Browser notifications enabled');
                this.showWelcomeNotification();
            } else {
                console.log('Browser notifications denied');
            }
        } catch (error) {
            console.error('Failed to request notification permission:', error);
        }
    }
    
    /**
     * Show welcome notification
     */
    showWelcomeNotification() {
        if (this.notificationPermission === 'granted') {
            const notification = new Notification('Notifications Enabled', {
                body: 'You will now receive real-time notifications for important updates.',
                icon: '/assets/images/notification-icon.png',
                tag: 'welcome'
            });
            
            setTimeout(() => notification.close(), 5000);
        }
    }
    
    /**
     * Start polling for notifications
     */
    startPolling() {
        if (this.isPolling) return;
        
        this.isPolling = true;
        this.pollInterval = setInterval(() => {
            this.pollNotifications();
        }, this.pollFrequency);
        
        // Initial poll
        this.pollNotifications();
    }
    
    /**
     * Stop polling for notifications
     */
    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
        this.isPolling = false;
    }
    
    /**
     * Poll for new notifications
     */
    async pollNotifications() {
        try {
            const token = localStorage.getItem('token');
            if (!token) return;
            
            const url = new URL('/api/realtime_notifications.php', window.location.origin);
            url.searchParams.set('action', 'poll');
            url.searchParams.set('token', token);
            if (this.lastCheckTime) {
                url.searchParams.set('last_check', this.lastCheckTime);
            }
            url.searchParams.set('session_token', this.sessionToken);
            
            const response = await fetch(url, {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'X-Auth-Token': token
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.lastCheckTime = data.data.timestamp;
                
                // Process new notifications
                if (data.data.notifications && data.data.notifications.length > 0) {
                    this.processNewNotifications(data.data.notifications);
                }
                
                // Update unread count
                this.updateUnreadCount(data.data.unread_count);
                
                // Reset retry count on success
                this.retryCount = 0;
            }
        } catch (error) {
            console.error('Failed to poll notifications:', error);
            this.handlePollError();
        }
    }
    
    /**
     * Handle polling errors
     */
    handlePollError() {
        this.retryCount++;
        
        if (this.retryCount >= this.maxRetries) {
            console.error('Max retries reached, stopping notification polling');
            this.stopPolling();
            
            // Try to restart after a delay
            setTimeout(() => {
                this.retryCount = 0;
                this.startPolling();
            }, 30000); // 30 seconds
        }
    }
    
    /**
     * Process new notifications
     */
    processNewNotifications(notifications) {
        notifications.forEach(notification => {
            // Show browser notification if permission granted and tab is not focused
            if (this.notificationPermission === 'granted' && document.hidden) {
                this.showBrowserNotification(notification);
            }
            
            // Trigger callbacks
            this.notificationCallbacks.forEach(callback => {
                try {
                    callback(notification);
                } catch (error) {
                    console.error('Error in notification callback:', error);
                }
            });
        });
    }
    
    /**
     * Show browser notification
     */
    showBrowserNotification(notification) {
        if (this.notificationPermission !== 'granted') return;
        
        const notificationObj = new Notification(notification.title, {
            body: notification.message,
            icon: '/assets/images/notification-icon.png',
            tag: `notification_${notification.id}`,
            requireInteraction: notification.priority === 'high'
        });
        
        // Handle notification click
        notificationObj.onclick = () => {
            window.focus();
            this.markAsRead(notification.id);
            notificationObj.close();
        };
        
        // Auto-close after 10 seconds (except high priority)
        if (notification.priority !== 'high') {
            setTimeout(() => notificationObj.close(), 10000);
        }
    }
    
    /**
     * Update unread count
     */
    updateUnreadCount(count) {
        this.unreadCountCallbacks.forEach(callback => {
            try {
                callback(count);
            } catch (error) {
                console.error('Error in unread count callback:', error);
            }
        });
    }
    
    /**
     * Refresh notifications manually
     */
    async refreshNotifications() {
        try {
            const token = localStorage.getItem('token');
            if (!token) return;
            
            const url = new URL('/api/realtime_notifications.php', window.location.origin);
            url.searchParams.set('action', 'all');
            url.searchParams.set('token', token);

            const response = await fetch(url, {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'X-Auth-Token': token
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.processNewNotifications(data.data.notifications);
                this.updateUnreadCount(data.data.unread_count);
            }
        } catch (error) {
            console.error('Failed to refresh notifications:', error);
        }
    }
    
    /**
     * Mark notification as read
     */
    async markAsRead(notificationId) {
        try {
            const token = localStorage.getItem('token');
            if (!token) return;
            
            const url = new URL('/api/realtime_notifications.php', window.location.origin);
            url.searchParams.set('token', token);

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`,
                    'X-Auth-Token': token
                },
                body: JSON.stringify({
                    action: 'mark_read',
                    notification_id: notificationId
                })
            });
            
            const data = await response.json();
            return data.success;
        } catch (error) {
            console.error('Failed to mark notification as read:', error);
            return false;
        }
    }
    
    /**
     * Mark all notifications as read
     */
    async markAllAsRead() {
        try {
            const token = localStorage.getItem('token');
            if (!token) return;
            
            const url = new URL('/api/realtime_notifications.php', window.location.origin);
            url.searchParams.set('token', token);

            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`,
                    'X-Auth-Token': token
                },
                body: JSON.stringify({
                    action: 'mark_all_read'
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.updateUnreadCount(0);
            }
            
            return data.success;
        } catch (error) {
            console.error('Failed to mark all notifications as read:', error);
            return false;
        }
    }
    
    /**
     * Register callback for new notifications
     */
    onNewNotification(callback) {
        this.notificationCallbacks.push(callback);
    }
    
    /**
     * Register callback for unread count updates
     */
    onUnreadCountUpdate(callback) {
        this.unreadCountCallbacks.push(callback);
    }
    
    /**
     * Get current unread count
     */
    async getUnreadCount() {
        try {
            const token = localStorage.getItem('token');
            if (!token) return 0;
            
            const url = new URL('/api/realtime_notifications.php', window.location.origin);
            url.searchParams.set('action', 'unread_count');
            url.searchParams.set('token', token);

            const response = await fetch(url, {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'X-Auth-Token': token
                }
            });
            
            const data = await response.json();
            return data.success ? data.data.unread_count : 0;
        } catch (error) {
            console.error('Failed to get unread count:', error);
            return 0;
        }
    }
    
    /**
     * Get all notifications
     */
    async getAllNotifications(limit = 50) {
        try {
            const token = localStorage.getItem('token');
            if (!token) return [];
            
            const url = new URL('/api/realtime_notifications.php', window.location.origin);
            url.searchParams.set('action', 'all');
            url.searchParams.set('limit', limit);
            url.searchParams.set('token', token);

            const response = await fetch(url, {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'X-Auth-Token': token
                }
            });
            
            const data = await response.json();
            return data.success ? data.data.notifications : [];
        } catch (error) {
            console.error('Failed to get notifications:', error);
            return [];
        }
    }
    
    /**
     * Update polling frequency
     */
    setPollingFrequency(seconds) {
        this.pollFrequency = seconds * 1000;
        
        if (this.isPolling) {
            this.stopPolling();
            this.startPolling();
        }
    }
    
    /**
     * Check if notifications are supported
     */
    isSupported() {
        return this.browserNotificationsSupported;
    }
    
    /**
     * Get notification permission status
     */
    getPermissionStatus() {
        return this.notificationPermission;
    }
    
    /**
     * Destroy the notification manager
     */
    destroy() {
        this.stopPolling();
        this.unregisterSession();
        this.notificationCallbacks = [];
        this.unreadCountCallbacks = [];
        this.isInitialized = false;
    }
}

// Create global instance
window.RealtimeNotifications = new RealtimeNotificationManager();

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = RealtimeNotificationManager;
}
