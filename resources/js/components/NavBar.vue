<!-- resources/js/components/Navbar.vue -->
<template>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-left">
                <router-link to="/dashboard" class="logo">
                    🤖 Marketing AI
                </router-link>
            </div>

            <div class="navbar-center">
                <router-link to="/dashboard" class="nav-link">
                    Dashboard
                </router-link>
                <router-link to="/chat" class="nav-link"> 💬 Chat </router-link>
                <router-link to="/campaigns" class="nav-link">
                    Campaigns
                </router-link>
                <router-link to="/recommendations" class="nav-link">
                    Recommendations
                    <span v-if="pendingRecs > 0" class="badge">{{
                        pendingRecs
                    }}</span>
                </router-link>
                <router-link to="/reports" class="nav-link">
                    Reports
                </router-link>
            </div>

            <div class="navbar-right">
                <div class="user-menu" @click="showDropdown = !showDropdown">
                    <div class="user-avatar">
                        {{ userInitials }}
                    </div>
                    <span class="user-name">{{ user?.name }}</span>
                    <span class="dropdown-arrow">▼</span>

                    <div v-if="showDropdown" class="dropdown-menu" @click.stop>
                        <div class="dropdown-item user-info">
                            <div class="info-label">{{ user?.email }}</div>
                            <div class="info-value">{{ user?.role }}</div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <router-link to="/profile" class="dropdown-item">
                            👤 Profile
                        </router-link>
                        <div class="dropdown-divider"></div>
                        <button
                            @click="handleLogout"
                            class="dropdown-item logout"
                        >
                            🚪 Logout
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</template>

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router as inertiaRouter } from '@inertiajs/vue3';
import { useAuthStore } from '@/stores/auth';
import axios from 'axios';

export default {
    name: 'Navbar',
    setup() {
        const authStore = useAuthStore();
        const showDropdown = ref(false);
        const pendingRecs = ref(0);

        const user = computed(() => authStore.user);

        const userInitials = computed(() => {
            if (!user.value?.name) return '?';
            const names = user.value.name.split(' ');
            return names
                .map((n) => n[0])
                .join('')
                .toUpperCase()
                .slice(0, 2);
        });

        const handleLogout = async () => {
            await authStore.logout();
            inertiaRouter.visit('/login');
        };

        const fetchPendingRecs = async () => {
            try {
                const response = await axios.get(
                    '/api/recommendations?status=pending',
                );
                pendingRecs.value = response.data.total || 0;
            } catch (error) {
                console.error('Failed to fetch recommendations count:', error);
            }
        };

        const handleClickOutside = (event) => {
            if (!event.target.closest('.user-menu')) {
                showDropdown.value = false;
            }
        };

        onMounted(() => {
            fetchPendingRecs();
            document.addEventListener('click', handleClickOutside);

            // Refresh count every 2 minutes
            const interval = setInterval(fetchPendingRecs, 120000);
            onUnmounted(() => {
                clearInterval(interval);
                document.removeEventListener('click', handleClickOutside);
            });
        });

        return {
            user,
            userInitials,
            showDropdown,
            pendingRecs,
            handleLogout,
        };
    },
};
</script>

<style scoped>
.navbar {
    background: white;
    border-bottom: 1px solid #e5e7eb;
    height: 64px;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.navbar-content {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 30px;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.navbar-left {
    flex-shrink: 0;
}

.logo {
    font-size: 20px;
    font-weight: bold;
    color: #2563eb;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
}

.navbar-center {
    display: flex;
    gap: 8px;
    flex: 1;
    justify-content: center;
}

.nav-link {
    padding: 8px 16px;
    color: #6b7280;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 500;
    font-size: 14px;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 6px;
    position: relative;
}

.nav-link:hover {
    background: #f3f4f6;
    color: #1f2937;
}

.nav-link.router-link-active {
    background: #eff6ff;
    color: #2563eb;
}

.badge {
    background: #ef4444;
    color: white;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 18px;
    text-align: center;
}

.navbar-right {
    flex-shrink: 0;
}

.user-menu {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    padding: 6px 12px;
    border-radius: 8px;
    transition: background 0.2s;
    position: relative;
}

.user-menu:hover {
    background: #f3f4f6;
}

.user-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 14px;
}

.user-name {
    font-weight: 500;
    font-size: 14px;
    color: #1f2937;
}

.dropdown-arrow {
    font-size: 10px;
    color: #9ca3af;
}

.dropdown-menu {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    min-width: 220px;
    z-index: 1000;
}

.dropdown-item {
    padding: 12px 16px;
    display: block;
    color: #374151;
    text-decoration: none;
    font-size: 14px;
    transition: background 0.2s;
    cursor: pointer;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
}

.dropdown-item:hover:not(.user-info) {
    background: #f3f4f6;
}

.dropdown-item.user-info {
    cursor: default;
    background: #f9fafb;
}

.info-label {
    font-size: 12px;
    color: #6b7280;
    margin-bottom: 4px;
}

.info-value {
    font-weight: 600;
    color: #1f2937;
}

.dropdown-divider {
    height: 1px;
    background: #e5e7eb;
    margin: 4px 0;
}

.dropdown-item.logout {
    color: #ef4444;
}

.dropdown-item.logout:hover {
    background: #fee2e2;
}

@media (max-width: 768px) {
    .navbar-center {
        display: none;
    }

    .user-name {
        display: none;
    }
}
</style>
vue
<!-- resources/js/components/Sidebar.vue -->
<template>
    <aside class="sidebar" :class="{ collapsed: isCollapsed }">
        <button @click="toggleSidebar" class="toggle-btn">
            {{ isCollapsed ? '→' : '←' }}
        </button>

        <nav class="sidebar-nav">
            <router-link to="/dashboard" class="sidebar-link">
                <span class="icon">📊</span>
                <span class="label">Dashboard</span>
            </router-link>

            <router-link to="/chat" class="sidebar-link highlight">
                <span class="icon">💬</span>
                <span class="label">AI Chat</span>
            </router-link>

            <router-link to="/campaigns" class="sidebar-link">
                <span class="icon">📢</span>
                <span class="label">Campaigns</span>
            </router-link>

            <router-link to="/recommendations" class="sidebar-link">
                <span class="icon">💡</span>
                <span class="label">Recommendations</span>
                <span v-if="pendingCount > 0" class="count">{{
                    pendingCount
                }}</span>
            </router-link>

            <router-link to="/reports" class="sidebar-link">
                <span class="icon">📋</span>
                <span class="label">Reports</span>
            </router-link>

            <div class="sidebar-divider"></div>

            <button @click="showUploadModal" class="sidebar-link action">
                <span class="icon">📤</span>
                <span class="label">Upload Data</span>
            </button>
        </nav>

        <div class="sidebar-footer">
            <div class="quick-stats">
                <div class="stat">
                    <span class="stat-label">Campaigns</span>
                    <span class="stat-value">{{ stats.campaigns }}</span>
                </div>
                <div class="stat">
                    <span class="stat-label">Spend</span>
                    <span class="stat-value"
                        >KES {{ formatNumber(stats.spend) }}</span
                    >
                </div>
            </div>
        </div>
    </aside>
</template>

<script>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'Sidebar',
    setup() {
        const isCollapsed = ref(false);
        const pendingCount = ref(0);
        const stats = ref({
            campaigns: 0,
            spend: 0,
        });

        const toggleSidebar = () => {
            isCollapsed.value = !isCollapsed.value;
        };

        const showUploadModal = () => {
            // Emit event or use event bus
            window.dispatchEvent(new CustomEvent('show-upload-modal'));
        };

        const fetchStats = async () => {
            try {
                const [recsResponse, dashResponse] = await Promise.all([
                    axios.get('/api/recommendations?status=pending'),
                    axios.get('/api/dashboard/stats'),
                ]);

                pendingCount.value = recsResponse.data.total || 0;
                stats.value = {
                    campaigns: dashResponse.data.total_campaigns || 0,
                    spend: dashResponse.data.total_spend || 0,
                };
            } catch (error) {
                console.error('Failed to fetch sidebar stats:', error);
            }
        };

        const formatNumber = (value) => {
            return new Intl.NumberFormat('en-KE', {
                notation: 'compact',
                compactDisplay: 'short',
            }).format(value);
        };

        onMounted(() => {
            fetchStats();
        });

        return {
            isCollapsed,
            pendingCount,
            stats,
            toggleSidebar,
            showUploadModal,
            formatNumber,
        };
    },
};
</script>

<style scoped>
.sidebar {
    width: 260px;
    height: 100vh;
    background: white;
    border-right: 1px solid #e5e7eb;
    display: flex;
    flex-direction: column;
    position: fixed;
    left: 0;
    top: 0;
    transition: width 0.3s;
    z-index: 50;
}

.sidebar.collapsed {
    width: 70px;
}

.sidebar.collapsed .label,
.sidebar.collapsed .count,
.sidebar.collapsed .sidebar-footer {
    display: none;
}

.toggle-btn {
    position: absolute;
    top: 20px;
    right: -12px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: white;
    border: 1px solid #e5e7eb;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    z-index: 10;
}

.sidebar-nav {
    flex: 1;
    padding: 80px 16px 16px;
    overflow-y: auto;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    color: #6b7280;
    text-decoration: none;
    border-radius: 8px;
    margin-bottom: 4px;
    transition: all 0.2s;
    font-size: 14px;
    font-weight: 500;
    position: relative;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
    cursor: pointer;
}

.sidebar-link:hover {
    background: #f3f4f6;
    color: #1f2937;
}

.sidebar-link.router-link-active {
    background: #eff6ff;
    color: #2563eb;
}

.sidebar-link.highlight {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.sidebar-link.highlight:hover {
    opacity: 0.9;
}

.sidebar-link.action {
    border: 2px dashed #d1d5db;
    justify-content: center;
}

.sidebar-link .icon {
    font-size: 20px;
    flex-shrink: 0;
}

.sidebar-link .label {
    flex: 1;
    white-space: nowrap;
}

.sidebar-link .count {
    background: #ef4444;
    color: white;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 18px;
    text-align: center;
}

.sidebar-divider {
    height: 1px;
    background: #e5e7eb;
    margin: 12px 0;
}

.sidebar-footer {
    padding: 16px;
    border-top: 1px solid #e5e7eb;
}

.quick-stats {
    background: #f9fafb;
    padding: 12px;
    border-radius: 8px;
}

.stat {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.stat:last-child {
    margin-bottom: 0;
}

.stat-label {
    font-size: 12px;
    color: #6b7280;
}

.stat-value {
    font-size: 14px;
    font-weight: 600;
    color: #1f2937;
}

@media (max-width: 768px) {
    .sidebar {
        width: 70px;
    }

    .label,
    .count,
    .sidebar-footer {
        display: none;
    }
}
</style>
