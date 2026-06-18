<!-- resources/js/pages/Recommendations.vue -->
<template>
    <AppLayout>
        <div class="recommendations-page">
            <div class="page-header">
                <div>
                    <h1>AI Recommendations</h1>
                    <p class="subtitle">
                        Actionable insights to improve your campaign performance
                    </p>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <button
                    v-for="status in statuses"
                    :key="status.value"
                    @click="
                        filters.status = status.value;
                        fetchRecommendations();
                    "
                    class="tab-btn"
                    :class="{ active: filters.status === status.value }"
                >
                    {{ status.label }}
                    <span v-if="getCounts[status.value]" class="count-badge">
                        {{ getCounts[status.value] }}
                    </span>
                </button>
            </div>

            <!-- Loading State -->
            <div v-if="loading" class="loading">
                <div class="spinner"></div>
                <p>Loading recommendations...</p>
            </div>

            <!-- Empty State -->
            <div v-else-if="recommendations.length === 0" class="empty-state">
                <div class="empty-icon">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.5"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18"
                        />
                    </svg>
                </div>
                <h3>No recommendations found</h3>
                <p v-if="filters.status === 'pending'">
                    Great! All your campaigns are performing optimally.
                </p>
                <p v-else>
                    You don't have any {{ filters.status }} recommendations.
                </p>
            </div>

            <!-- Recommendations List -->
            <div v-else class="recommendations-grid">
                <div
                    v-for="rec in recommendations"
                    :key="rec.id"
                    class="recommendation-card"
                    :class="rec.type"
                >
                    <div class="card-header">
                        <div class="header-left">
                            <div class="rec-icon">
                                {{ getRecIcon(rec.type) }}
                            </div>
                            <div>
                                <h3>{{ rec.title }}</h3>
                                <div class="rec-meta">
                                    <span class="rec-type">{{
                                        formatRecType(rec.type)
                                    }}</span>
                                    <span class="confidence-badge">
                                        {{
                                            Math.round(
                                                rec.confidence_score * 100,
                                            )
                                        }}% confidence
                                    </span>
                                </div>
                            </div>
                        </div>
                        <span class="status-badge" :class="rec.status">
                            {{ rec.status }}
                        </span>
                    </div>

                    <p class="rec-description">{{ rec.description }}</p>

                    <div v-if="rec.campaign" class="campaign-info">
                        <strong>Campaign:</strong>
                        <router-link
                            :to="`/campaigns/${rec.campaign.id}`"
                            class="campaign-link"
                        >
                            {{ rec.campaign.name }}
                        </router-link>
                    </div>

                    <div
                        v-if="rec.actions && rec.actions.length"
                        class="actions-list"
                    >
                        <strong>Recommended Actions:</strong>
                        <ol>
                            <li v-for="(action, idx) in rec.actions" :key="idx">
                                {{ action }}
                            </li>
                        </ol>
                    </div>

                    <div v-if="rec.supporting_data" class="supporting-data">
                        <strong>Supporting Data:</strong>
                        <div class="data-grid">
                            <div
                                v-for="(value, key) in rec.supporting_data"
                                :key="key"
                                class="data-item"
                            >
                                <span class="data-label"
                                    >{{ formatDataLabel(key) }}:</span
                                >
                                <span class="data-value">{{
                                    formatDataValue(key, value)
                                }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <div class="footer-meta">
                            <span class="date-text">{{
                                formatDate(rec.created_at)
                            }}</span>
                        </div>
                        <div class="footer-actions">
                            <button
                                v-if="rec.status === 'pending'"
                                @click="acceptRecommendation(rec.id)"
                                class="btn-accept"
                            >
                                Accept
                            </button>
                            <button
                                v-if="rec.status === 'pending'"
                                @click="rejectRecommendation(rec.id)"
                                class="btn-reject"
                            >
                                Reject
                            </button>
                            <button
                                @click="askAboutRecommendation(rec)"
                                class="btn-chat"
                            >
                                Ask AI
                            </button>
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
        </div>
    </AppLayout>
</template>

<script>
import { ref, computed, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/layouts/AppLayout.vue';

export default {
    name: 'Recommendations',
    components: {
        AppLayout,
    },
    setup() {
        const recommendations = ref([]);
        const loading = ref(false);
        const counts = ref({});

        const filters = ref({
            status: 'pending',
        });

        const statuses = [
            { value: 'pending', label: 'Pending' },
            { value: 'accepted', label: 'Accepted' },
            { value: 'rejected', label: 'Rejected' },
            { value: '', label: 'All' },
        ];

        const pagination = ref({
            current_page: 1,
            last_page: 1,
            per_page: 10,
            total: 0,
        });

        const getCounts = computed(() => counts.value);

        const fetchRecommendations = async (page = 1) => {
            loading.value = true;

            try {
                const params = {
                    page,
                    status: filters.value.status,
                };

                const response = await axios.get('/api/recommendations', {
                    params,
                });

                recommendations.value = response.data.data;
                pagination.value = {
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    per_page: response.data.per_page,
                    total: response.data.total,
                };

                // Fetch counts for badges
                fetchCounts();
            } catch (error) {
                console.error('Failed to fetch recommendations:', error);
            } finally {
                loading.value = false;
            }
        };

        const fetchCounts = async () => {
            try {
                const [pending, accepted, rejected] = await Promise.all([
                    axios.get('/api/recommendations?status=pending'),
                    axios.get('/api/recommendations?status=accepted'),
                    axios.get('/api/recommendations?status=rejected'),
                ]);

                counts.value = {
                    pending: pending.data.total,
                    accepted: accepted.data.total,
                    rejected: rejected.data.total,
                };
            } catch (error) {
                console.error('Failed to fetch counts:', error);
            }
        };

        const changePage = (page) => {
            fetchRecommendations(page);
        };

        const getRecIcon = (type) => {
            // Return empty string - icons will be handled by CSS
            return '';
        };

        const formatRecType = (type) => {
            return type
                .replace(/_/g, ' ')
                .replace(/\b\w/g, (l) => l.toUpperCase());
        };

        const formatDataLabel = (key) => {
            return key
                .replace(/_/g, ' ')
                .replace(/\b\w/g, (l) => l.toUpperCase());
        };

        const formatDataValue = (key, value) => {
            if (key.includes('ctr') || key.includes('roi')) {
                return `${value}%`;
            }
            if (key.includes('cpa') || key.includes('cpc')) {
                return `KES ${new Intl.NumberFormat('en-KE').format(value)}`;
            }
            return value;
        };

        const formatDate = (date) => {
            if (!date) return '';
            const d = new Date(date);
            const now = new Date();
            const diff = Math.floor((now - d) / 1000);

            if (diff < 3600) return `${Math.floor(diff / 60)} minutes ago`;
            if (diff < 86400) return `${Math.floor(diff / 3600)} hours ago`;
            if (diff < 604800) return `${Math.floor(diff / 86400)} days ago`;
            return d.toLocaleDateString();
        };

        const acceptRecommendation = async (recId) => {
            try {
                await axios.post(`/api/recommendations/${recId}/accept`);
                fetchRecommendations();
            } catch (error) {
                console.error('Failed to accept recommendation:', error);
            }
        };

        const rejectRecommendation = async (recId) => {
            try {
                await axios.post(`/api/recommendations/${recId}/reject`);
                fetchRecommendations();
            } catch (error) {
                console.error('Failed to reject recommendation:', error);
            }
        };

        const askAIAboutRec = (rec) => {
            router.push({
                path: '/chat',
                query: {
                    message: `Tell me more about: ${rec.title}`,
                },
            });
        };

        onMounted(() => {
            fetchRecommendations();
        });

        return {
            recommendations,
            loading,
            filters,
            statuses,
            pagination,
            getCounts,
            fetchRecommendations,
            changePage,
            getRecIcon,
            formatRecType,
            formatDataLabel,
            formatDataValue,
            formatDate,
            acceptRecommendation,
            rejectRecommendation,
            askAIAboutRec,
        };
    },
};
</script>

<style scoped>
.recommendations-page {
    padding: 30px;
    max-width: 1200px;
    margin: 0 auto;
}

.page-header {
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

/* Filter Tabs */
.filter-tabs {
    display: flex;
    gap: 12px;
    margin-bottom: 30px;
    background: white;
    padding: 16px;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.tab-btn {
    padding: 10px 20px;
    background: transparent;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    color: #6b7280;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.tab-btn:hover {
    border-color: #2563eb;
    color: #2563eb;
}

.tab-btn.active {
    background: #2563eb;
    border-color: #2563eb;
    color: white;
}

.count-badge {
    background: rgba(0, 0, 0, 0.1);
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 12px;
}

.tab-btn.active .count-badge {
    background: rgba(255, 255, 255, 0.3);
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
    background: white;
    border-radius: 12px;
}

.empty-icon {
    width: 80px;
    height: 80px;
    margin-bottom: 16px;
    color: #9ca3af;
}

.empty-icon svg {
    width: 100%;
    height: 100%;
}

.empty-state h3 {
    font-size: 24px;
    color: #1f2937;
    margin-bottom: 8px;
}

.empty-state p {
    color: #6b7280;
}

/* Recommendations Grid */
.recommendations-grid {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.recommendation-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    border-left: 4px solid #e5e7eb;
    transition: all 0.3s;
}

.recommendation-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.recommendation-card.budget_optimization {
    border-left-color: #10b981;
}

.recommendation-card.audience_targeting {
    border-left-color: #3b82f6;
}

.recommendation-card.content_improvement {
    border-left-color: #f59e0b;
}

.recommendation-card.conversion_optimization {
    border-left-color: #8b5cf6;
}

.recommendation-card.bidding_strategy {
    border-left-color: #ec4899;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 16px;
}

.header-left {
    display: flex;
    gap: 16px;
    align-items: flex-start;
}

.rec-icon {
    font-size: 36px;
}

.card-header h3 {
    font-size: 18px;
    color: #1f2937;
    margin-bottom: 8px;
}

.rec-meta {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.rec-type {
    padding: 2px 8px;
    background: #f3f4f6;
    color: #6b7280;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.confidence-badge {
    padding: 2px 8px;
    background: #dbeafe;
    color: #1e40af;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    text-transform: capitalize;
}

.status-badge.pending {
    background: #fef3c7;
    color: #92400e;
}

.status-badge.accepted {
    background: #d1fae5;
    color: #065f46;
}

.status-badge.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.rec-description {
    color: #4b5563;
    line-height: 1.6;
    margin-bottom: 16px;
}

.campaign-info {
    background: #f9fafb;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 16px;
    font-size: 14px;
}

.campaign-link {
    color: #2563eb;
    text-decoration: none;
    font-weight: 600;
    margin-left: 8px;
}

.campaign-link:hover {
    text-decoration: underline;
}

.actions-list {
    background: #f9fafb;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 16px;
}

.actions-list strong {
    display: block;
    margin-bottom: 12px;
    font-size: 14px;
    color: #374151;
}

.actions-list ol {
    margin: 0;
    padding-left: 20px;
}

.actions-list li {
    padding: 6px 0;
    font-size: 14px;
    color: #6b7280;
    line-height: 1.5;
}

.supporting-data {
    background: #eff6ff;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 16px;
}

.supporting-data strong {
    display: block;
    margin-bottom: 12px;
    font-size: 14px;
    color: #1e40af;
}

.data-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
}

.data-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.data-label {
    font-size: 11px;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.data-value {
    font-size: 16px;
    font-weight: 600;
    color: #1f2937;
}

.card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 16px;
    border-top: 1px solid #e5e7eb;
}

.date-text {
    font-size: 13px;
    color: #9ca3af;
}

.footer-actions {
    display: flex;
    gap: 8px;
}

.btn-accept {
    padding: 8px 16px;
    background: #10b981;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    transition: background 0.2s;
}

.btn-accept:hover {
    background: #059669;
}

.btn-reject {
    padding: 8px 16px;
    background: #ef4444;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    transition: background 0.2s;
}

.btn-reject:hover {
    background: #dc2626;
}

.btn-secondary {
    padding: 8px 16px;
    background: white;
    color: #2563eb;
    border: 1px solid #2563eb;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.2s;
}

.btn-secondary:hover {
    background: #2563eb;
    color: white;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 16px;
    padding: 20px;
    margin-top: 20px;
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
</style>
