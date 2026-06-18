<!-- resources/js/pages/Campaigns.vue -->
<template>
    <AppLayout>
        <div class="campaigns-page">
            <div class="page-header">
                <div>
                    <h1>Campaigns</h1>
                    <p class="subtitle">
                        Manage and analyze your advertising campaigns
                    </p>
                </div>
                <button @click="showUploadModal = true" class="btn-primary">
                    📤 Upload Campaign Data
                </button>
            </div>

            <!-- Filters -->
            <div class="filters-bar">
                <div class="filter-group">
                    <label>Platform</label>
                    <select v-model="filters.platform" @change="fetchCampaigns">
                        <option value="">All Platforms</option>
                        <option value="google_ads">Google Ads</option>
                        <option value="meta">Meta</option>
                        <option value="instagram">Instagram</option>
                        <option value="tiktok">TikTok</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Status</label>
                    <select v-model="filters.status" @change="fetchCampaigns">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="paused">Paused</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Sort By</label>
                    <select v-model="filters.sort" @change="fetchCampaigns">
                        <option value="recent">Most Recent</option>
                        <option value="performance">Best Performance</option>
                        <option value="spend">Highest Spend</option>
                        <option value="conversions">Most Conversions</option>
                    </select>
                </div>

                <div class="search-box">
                    <input
                        v-model="searchQuery"
                        @input="debouncedSearch"
                        type="text"
                        placeholder="Search campaigns..."
                    />
                </div>
            </div>

            <!-- Loading State -->
            <div v-if="loading" class="loading">
                <div class="spinner"></div>
                <p>Loading campaigns...</p>
            </div>

            <!-- Empty State -->
            <div v-else-if="campaigns.length === 0" class="empty-state">
                <div class="empty-icon">📊</div>
                <h3>No campaigns found</h3>
                <p>
                    Upload your campaign data to get started with AI-powered
                    insights
                </p>
                <button @click="showUploadModal = true" class="btn-primary">
                    Upload Campaign Data
                </button>
            </div>

            <!-- Campaigns Grid -->
            <div v-else class="campaigns-grid">
                <div
                    v-for="campaign in campaigns"
                    :key="campaign.id"
                    class="campaign-card"
                    @click="$router.push(`/campaigns/${campaign.id}`)"
                >
                    <div class="card-header">
                        <span class="platform-badge" :class="campaign.platform">
                            {{ formatPlatform(campaign.platform) }}
                        </span>
                        <span class="status-badge" :class="campaign.status">
                            {{ campaign.status }}
                        </span>
                    </div>

                    <h3 class="campaign-name">{{ campaign.name }}</h3>

                    <div class="metrics-grid">
                        <div class="metric">
                            <div class="metric-label">Budget</div>
                            <div class="metric-value">
                                KES {{ formatNumber(campaign.budget) }}
                            </div>
                        </div>
                        <div class="metric">
                            <div class="metric-label">Spend</div>
                            <div class="metric-value">
                                KES {{ formatNumber(campaign.spend) }}
                            </div>
                        </div>
                        <div class="metric">
                            <div class="metric-label">Conversions</div>
                            <div class="metric-value highlight">
                                {{ campaign.conversions }}
                            </div>
                        </div>
                        <div class="metric">
                            <div class="metric-label">CTR</div>
                            <div class="metric-value">{{ campaign.ctr }}%</div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <div
                            class="roi-badge"
                            :class="getRoiClass(campaign.roi)"
                        >
                            ROI: {{ campaign.roi }}%
                        </div>
                        <div class="last-updated">
                            Updated {{ formatDate(campaign.last_synced_at) }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="pagination.total > pagination.per_page"
                class="pagination"
            >
                <button
                    @click="changePage(pagination.current_page - 1)"
                    :disabled="pagination.current_page === 1"
                    class="page-btn"
                >
                    ← Previous
                </button>

                <span class="page-info">
                    Page {{ pagination.current_page }} of
                    {{ pagination.last_page }}
                </span>

                <button
                    @click="changePage(pagination.current_page + 1)"
                    :disabled="pagination.current_page === pagination.last_page"
                    class="page-btn"
                >
                    Next →
                </button>
            </div>

            <!-- Upload Modal -->
            <div
                v-if="showUploadModal"
                class="modal-overlay"
                @click="showUploadModal = false"
            >
                <div class="modal-content" @click.stop>
                    <div class="modal-header">
                        <h3>Upload Campaign Data</h3>
                        <button
                            @click="showUploadModal = false"
                            class="close-btn"
                        >
                            ×
                        </button>
                    </div>
                    <CampaignUpload @upload-complete="handleUploadComplete" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import AppLayout from '@/layouts/AppLayout.vue';
import CampaignUpload from '@/components/CampaignUpload.vue';

export default {
    name: 'Campaigns',
    components: {
        AppLayout,
        CampaignUpload,
    },
    setup() {
        const campaigns = ref([]);
        const loading = ref(false);
        const showUploadModal = ref(false);
        const searchQuery = ref('');

        const filters = ref({
            platform: '',
            status: '',
            sort: 'recent',
        });

        const pagination = ref({
            current_page: 1,
            last_page: 1,
            per_page: 12,
            total: 0,
        });

        const fetchCampaigns = async (page = 1) => {
            loading.value = true;

            try {
                const params = {
                    page,
                    ...filters.value,
                    search: searchQuery.value,
                };

                const response = await axios.get('/api/campaigns', { params });

                campaigns.value = response.data.data;
                pagination.value = {
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    per_page: response.data.per_page,
                    total: response.data.total,
                };
            } catch (error) {
                console.error('Failed to fetch campaigns:', error);
            } finally {
                loading.value = false;
            }
        };

        let searchTimeout;
        const debouncedSearch = () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                fetchCampaigns();
            }, 500);
        };

        const changePage = (page) => {
            fetchCampaigns(page);
        };

        const formatPlatform = (platform) => {
            const platforms = {
                google_ads: 'Google Ads',
                meta: 'Meta',
                facebook: 'Facebook',
                instagram: 'Instagram',
                tiktok: 'TikTok',
            };
            return platforms[platform] || platform;
        };

        const formatNumber = (value) => {
            return new Intl.NumberFormat('en-KE').format(value);
        };

        const formatDate = (date) => {
            if (!date) return 'Never';
            const d = new Date(date);
            const now = new Date();
            const diff = Math.floor((now - d) / 1000);

            if (diff < 60) return 'Just now';
            if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
            if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
            if (diff < 604800) return `${Math.floor(diff / 86400)}d ago`;
            return d.toLocaleDateString();
        };

        const getRoiClass = (roi) => {
            if (roi > 100) return 'excellent';
            if (roi > 50) return 'good';
            if (roi > 0) return 'fair';
            return 'poor';
        };

        const handleUploadComplete = () => {
            showUploadModal.value = false;
            fetchCampaigns();
        };

        onMounted(() => {
            fetchCampaigns();
        });

        return {
            campaigns,
            loading,
            showUploadModal,
            searchQuery,
            filters,
            pagination,
            fetchCampaigns,
            debouncedSearch,
            changePage,
            formatPlatform,
            formatNumber,
            formatDate,
            getRoiClass,
            handleUploadComplete,
        };
    },
};
</script>

<style scoped>
.campaigns-page {
    padding: 30px;
    max-width: 1400px;
    margin: 0 auto;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 30px;
}

.page-header h1 {
    font-size: 32px;
    margin-bottom: 8px;
    color: #1f2937;
}

.subtitle {
    color: #6b7280;
    font-size: 16px;
}

.btn-primary {
    padding: 12px 24px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
}

.btn-primary:hover {
    background: #1d4ed8;
}

/* Filters */
.filters-bar {
    display: flex;
    gap: 16px;
    margin-bottom: 30px;
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.filter-group {
    flex: 1;
    max-width: 200px;
}

.filter-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 6px;
}

.filter-group select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 14px;
}

.search-box {
    flex: 2;
    max-width: 400px;
    display: flex;
    align-items: flex-end;
}

.search-box input {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 14px;
}

/* Loading */
.loading {
    text-align: center;
    padding: 80px 20px;
}

.spinner {
    width: 48px;
    height: 48px;
    border: 4px solid #e5e7eb;
    border-top-color: #2563eb;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    margin: 0 auto 16px;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 20px;
}

.empty-icon {
    font-size: 64px;
    margin-bottom: 16px;
}

.empty-state h3 {
    font-size: 24px;
    color: #1f2937;
    margin-bottom: 8px;
}

.empty-state p {
    color: #6b7280;
    margin-bottom: 24px;
}

/* Campaigns Grid */
.campaigns-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.campaign-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    cursor: pointer;
    transition: all 0.3s;
}

.campaign-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.platform-badge {
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.platform-badge.google_ads {
    background: #e8f5e9;
    color: #2e7d32;
}

.platform-badge.meta {
    background: #e3f2fd;
    color: #1565c0;
}

.platform-badge.instagram {
    background: #fce4ec;
    color: #c2185b;
}

.platform-badge.tiktok {
    background: #f3e5f5;
    color: #6a1b9a;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
}

.status-badge.active {
    background: #d1fae5;
    color: #065f46;
}

.status-badge.paused {
    background: #fed7aa;
    color: #92400e;
}

.status-badge.completed {
    background: #e5e7eb;
    color: #374151;
}

.campaign-name {
    font-size: 16px;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 16px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.metrics-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-bottom: 16px;
    padding-bottom: 16px;
    border-bottom: 1px solid #e5e7eb;
}

.metric {
    display: flex;
    flex-direction: column;
}

.metric-label {
    font-size: 11px;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}

.metric-value {
    font-size: 16px;
    font-weight: 600;
    color: #1f2937;
}

.metric-value.highlight {
    color: #2563eb;
}

.card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.roi-badge {
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.roi-badge.excellent {
    background: #d1fae5;
    color: #065f46;
}

.roi-badge.good {
    background: #dbeafe;
    color: #1e40af;
}

.roi-badge.fair {
    background: #fef3c7;
    color: #92400e;
}

.roi-badge.poor {
    background: #fee2e2;
    color: #991b1b;
}

.last-updated {
    font-size: 12px;
    color: #9ca3af;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 16px;
    padding: 20px;
}

.page-btn {
    padding: 8px 16px;
    background: white;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.2s;
}

.page-btn:hover:not(:disabled) {
    background: #f3f4f6;
    border-color: #2563eb;
}

.page-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.page-info {
    font-size: 14px;
    color: #6b7280;
}

/* Modal */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: 20px;
}

.modal-content {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px;
    border-bottom: 1px solid #e5e7eb;
}

.modal-header h3 {
    font-size: 20px;
    color: #1f2937;
}

.close-btn {
    background: none;
    border: none;
    font-size: 32px;
    cursor: pointer;
    color: #6b7280;
    line-height: 1;
    padding: 0;
    width: 32px;
    height: 32px;
}

.close-btn:hover {
    color: #1f2937;
}
</style>
