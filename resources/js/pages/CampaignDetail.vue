<!-- resources/js/pages/CampaignDetail.vue -->
<template>
    <AppLayout>
        <div class="campaign-detail">
            <div v-if="loading" class="loading">
                <div class="spinner"></div>
                <p>Loading campaign details...</p>
            </div>

            <div v-else-if="campaign" class="detail-container">
                <!-- Header -->
                <div class="detail-header">
                    <button @click="$router.back()" class="back-btn">
                        ← Back
                    </button>
                    <div class="header-content">
                        <div>
                            <h1>{{ campaign.name }}</h1>
                            <div class="header-meta">
                                <span
                                    class="platform-badge"
                                    :class="campaign.platform"
                                >
                                    {{ formatPlatform(campaign.platform) }}
                                </span>
                                <span
                                    class="status-badge"
                                    :class="campaign.status"
                                >
                                    {{ campaign.status }}
                                </span>
                                <span class="date-text">
                                    Created
                                    {{
                                        formatDate(campaign.platform_created_at)
                                    }}
                                </span>
                            </div>
                        </div>
                        <button @click="openInChat" class="btn-primary">
                            💬 Ask AI About This Campaign
                        </button>
                    </div>
                </div>

                <!-- Performance Score -->
                <div
                    class="performance-banner"
                    :class="
                        getPerformanceClass(campaign.metrics?.performance_score)
                    "
                >
                    <div class="banner-content">
                        <div class="score-circle">
                            <div class="score-value">
                                {{ campaign.metrics?.performance_score || 0 }}
                            </div>
                            <div class="score-label">Score</div>
                        </div>
                        <div class="banner-text">
                            <h3>
                                {{
                                    getPerformanceTitle(
                                        campaign.metrics?.performance_score,
                                    )
                                }}
                            </h3>
                            <p>
                                {{
                                    getPerformanceMessage(
                                        campaign.metrics?.performance_score,
                                    )
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Key Metrics -->
                <div class="metrics-section">
                    <h2>📊 Key Performance Metrics</h2>
                    <div class="metrics-grid-large">
                        <div class="metric-card">
                            <div class="metric-icon">💰</div>
                            <div class="metric-content">
                                <div class="metric-label">Budget</div>
                                <div class="metric-value">
                                    KES {{ formatNumber(campaign.budget) }}
                                </div>
                                <div class="metric-subtext">
                                    Total allocated
                                </div>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon">💸</div>
                            <div class="metric-content">
                                <div class="metric-label">Spend</div>
                                <div class="metric-value">
                                    KES {{ formatNumber(campaign.spend) }}
                                </div>
                                <div class="metric-subtext">
                                    {{
                                        calculateUtilization(
                                            campaign.budget,
                                            campaign.spend,
                                        )
                                    }}% utilized
                                </div>
                            </div>
                        </div>

                        <div class="metric-card highlight">
                            <div class="metric-icon">🎯</div>
                            <div class="metric-content">
                                <div class="metric-label">Conversions</div>
                                <div class="metric-value">
                                    {{ formatNumber(campaign.conversions) }}
                                </div>
                                <div class="metric-subtext">
                                    Total goal completions
                                </div>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon">📈</div>
                            <div class="metric-content">
                                <div class="metric-label">ROI</div>
                                <div
                                    class="metric-value"
                                    :class="getRoiClass(campaign.metrics?.roi)"
                                >
                                    {{ campaign.metrics?.roi || 0 }}%
                                </div>
                                <div class="metric-subtext">
                                    Return on investment
                                </div>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon">👁️</div>
                            <div class="metric-content">
                                <div class="metric-label">Impressions</div>
                                <div class="metric-value">
                                    {{ formatNumber(campaign.impressions) }}
                                </div>
                                <div class="metric-subtext">Ad views</div>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon">👆</div>
                            <div class="metric-content">
                                <div class="metric-label">Clicks</div>
                                <div class="metric-value">
                                    {{ formatNumber(campaign.clicks) }}
                                </div>
                                <div class="metric-subtext">
                                    {{ campaign.ctr }}% CTR
                                </div>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon">💵</div>
                            <div class="metric-content">
                                <div class="metric-label">Cost Per Click</div>
                                <div class="metric-value">
                                    KES {{ formatNumber(campaign.cpc) }}
                                </div>
                                <div class="metric-subtext">Average CPC</div>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon">🎖️</div>
                            <div class="metric-content">
                                <div class="metric-label">
                                    Cost Per Acquisition
                                </div>
                                <div class="metric-value">
                                    KES {{ formatNumber(campaign.cpa) }}
                                </div>
                                <div class="metric-subtext">Average CPA</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recommendations -->
                <div
                    v-if="recommendations.length > 0"
                    class="recommendations-section"
                >
                    <h2>💡 AI Recommendations</h2>
                    <div class="recommendations-list">
                        <div
                            v-for="rec in recommendations"
                            :key="rec.id"
                            class="recommendation-card"
                        >
                            <div class="rec-header">
                                <div>
                                    <h4>{{ rec.title }}</h4>
                                    <span class="confidence-badge">
                                        {{
                                            Math.round(
                                                rec.confidence_score * 100,
                                            )
                                        }}% confidence
                                    </span>
                                </div>
                                <span class="rec-type">{{
                                    formatRecType(rec.type)
                                }}</span>
                            </div>
                            <p class="rec-description">{{ rec.description }}</p>
                            <div
                                v-if="rec.actions && rec.actions.length"
                                class="rec-actions"
                            >
                                <strong>Suggested Actions:</strong>
                                <ul>
                                    <li
                                        v-for="(action, idx) in rec.actions"
                                        :key="idx"
                                    >
                                        {{ action }}
                                    </li>
                                </ul>
                            </div>
                            <div class="rec-footer">
                                <button
                                    v-if="rec.status === 'pending'"
                                    @click="acceptRecommendation(rec.id)"
                                    class="btn-accept"
                                >
                                    ✓ Accept
                                </button>
                                <button
                                    v-if="rec.status === 'pending'"
                                    @click="rejectRecommendation(rec.id)"
                                    class="btn-reject"
                                >
                                    ✗ Reject
                                </button>
                                <span
                                    v-else
                                    class="rec-status"
                                    :class="rec.status"
                                >
                                    {{ rec.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance History (Placeholder) -->
                <div class="history-section">
                    <h2>📈 Performance Trends</h2>
                    <div class="chart-placeholder">
                        <p>📊 Chart visualization coming soon</p>
                        <small
                            >This will show conversions, spend, and ROI over
                            time</small
                        >
                    </div>
                </div>
            </div>

            <div v-else class="error-state">
                <h3>Campaign not found</h3>
                <button @click="$router.back()" class="btn-primary">
                    Go Back
                </button>
            </div>
        </div>
    </AppLayout>
</template>

<script>
import { ref, onMounted } from 'vue';
import { usePage, router as inertiaRouter } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/layouts/AppLayout.vue';

export default {
    name: 'CampaignDetail',
    components: {
        AppLayout,
    },
    setup() {
        const page = usePage();
        const campaignId =
            page.props.id ?? window.location.pathname.split('/').pop();
        const campaign = ref(null);
        const recommendations = ref([]);
        const loading = ref(true);

        const fetchCampaignDetails = async () => {
            try {
                const response = await axios.get(
                    `/api/campaigns/${campaignId}`,
                );
                campaign.value = response.data.campaign;
                recommendations.value =
                    response.data.campaign.recommendations || [];
            } catch (error) {
                console.error('Failed to fetch campaign:', error);
            } finally {
                loading.value = false;
            }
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
            if (!date) return 'Unknown';
            return new Date(date).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
            });
        };

        const calculateUtilization = (budget, spend) => {
            if (!budget) return 0;
            return Math.round((spend / budget) * 100);
        };

        const getRoiClass = (roi) => {
            if (roi > 100) return 'excellent';
            if (roi > 50) return 'good';
            if (roi > 0) return 'fair';
            return 'poor';
        };

        const getPerformanceClass = (score) => {
            if (score >= 80) return 'excellent';
            if (score >= 60) return 'good';
            if (score >= 40) return 'fair';
            return 'poor';
        };

        const getPerformanceTitle = (score) => {
            if (score >= 80) return 'Excellent Performance! 🎉';
            if (score >= 60) return 'Good Performance 👍';
            if (score >= 40) return 'Average Performance 📊';
            return 'Needs Improvement 🔧';
        };

        const getPerformanceMessage = (score) => {
            if (score >= 80)
                return 'This campaign is exceeding expectations. Consider scaling the budget.';
            if (score >= 60)
                return 'Solid performance with room for optimization.';
            if (score >= 40)
                return 'Performance is acceptable but could be improved.';
            return 'This campaign requires immediate attention and optimization.';
        };

        const formatRecType = (type) => {
            return type
                .replace(/_/g, ' ')
                .replace(/\b\w/g, (l) => l.toUpperCase());
        };

        const acceptRecommendation = async (recId) => {
            try {
                await axios.post(`/api/recommendations/${recId}/accept`);
                const rec = recommendations.value.find((r) => r.id === recId);
                if (rec) rec.status = 'accepted';
            } catch (error) {
                console.error('Failed to accept recommendation:', error);
            }
        };

        const rejectRecommendation = async (recId) => {
            try {
                await axios.post(`/api/recommendations/${recId}/reject`);
                const rec = recommendations.value.find((r) => r.id === recId);
                if (rec) rec.status = 'rejected';
            } catch (error) {
                console.error('Failed to reject recommendation:', error);
            }
        };

        const openInChat = () => {
            inertiaRouter.visit('/chat', {
                data: { campaign: campaign.value.name },
            });
        };

        onMounted(() => {
            fetchCampaignDetails();
        });

        return {
            campaign,
            recommendations,
            loading,
            formatPlatform,
            formatNumber,
            formatDate,
            calculateUtilization,
            getRoiClass,
            getPerformanceClass,
            getPerformanceTitle,
            getPerformanceMessage,
            formatRecType,
            acceptRecommendation,
            rejectRecommendation,
            openInChat,
        };
    },
};
</script>

<style scoped>
.campaign-detail {
    min-height: 100vh;
    background: #f5f7fa;
}

.loading {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 60vh;
}

.spinner {
    width: 48px;
    height: 48px;
    border: 4px solid #e5e7eb;
    border-top-color: #2563eb;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    margin-bottom: 16px;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

.detail-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 30px;
}

.detail-header {
    margin-bottom: 30px;
}

.back-btn {
    background: white;
    border: 1px solid #e5e7eb;
    padding: 8px 16px;
    border-radius: 8px;
    cursor: pointer;
    margin-bottom: 16px;
    font-size: 14px;
    transition: all 0.2s;
}

.back-btn:hover {
    background: #f3f4f6;
    border-color: #2563eb;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.header-content h1 {
    font-size: 28px;
    margin-bottom: 12px;
    color: #1f2937;
}

.header-meta {
    display: flex;
    gap: 12px;
    align-items: center;
}

.platform-badge {
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 12px;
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
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 12px;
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

.date-text {
    font-size: 14px;
    color: #6b7280;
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
    white-space: nowrap;
}

.btn-primary:hover {
    background: #1d4ed8;
}

/* Performance Banner */
.performance-banner {
    margin-bottom: 30px;
    padding: 24px;
    border-radius: 12px;
    color: white;
}

.performance-banner.excellent {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
}

.performance-banner.good {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
}

.performance-banner.fair {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
}

.performance-banner.poor {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
}

.banner-content {
    display: flex;
    align-items: center;
    gap: 24px;
}

.score-circle {
    width: 80px;
    height: 80px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.score-value {
    font-size: 32px;
    font-weight: bold;
}

.score-label {
    font-size: 11px;
    text-transform: uppercase;
    opacity: 0.9;
}

.banner-text h3 {
    font-size: 20px;
    margin-bottom: 8px;
}

.banner-text p {
    opacity: 0.9;
    font-size: 14px;
}

/* Metrics Section */
.metrics-section {
    margin-bottom: 30px;
}

.metrics-section h2 {
    font-size: 20px;
    margin-bottom: 20px;
    color: #1f2937;
}

.metrics-grid-large {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.metric-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s;
}

.metric-card:hover {
    transform: translateY(-2px);
}

.metric-card.highlight {
    background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
    border: 2px solid #2563eb;
}

.metric-icon {
    font-size: 36px;
}

.metric-content {
    flex: 1;
}

.metric-label {
    font-size: 12px;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}

.metric-value {
    font-size: 24px;
    font-weight: bold;
    color: #1f2937;
    margin-bottom: 4px;
}

.metric-value.excellent {
    color: #059669;
}

.metric-value.good {
    color: #2563eb;
}

.metric-value.fair {
    color: #d97706;
}

.metric-value.poor {
    color: #dc2626;
}

.metric-subtext {
    font-size: 12px;
    color: #9ca3af;
}

/* Recommendations */
.recommendations-section {
    margin-bottom: 30px;
}

.recommendations-section h2 {
    font-size: 20px;
    margin-bottom: 20px;
    color: #1f2937;
}

.recommendations-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.recommendation-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.rec-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.rec-header h4 {
    font-size: 16px;
    color: #1f2937;
    margin-bottom: 8px;
}

.confidence-badge {
    display: inline-block;
    padding: 2px 8px;
    background: #dbeafe;
    color: #1e40af;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
}

.rec-type {
    padding: 4px 12px;
    background: #f3f4f6;
    color: #6b7280;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.rec-description {
    color: #4b5563;
    margin-bottom: 16px;
    line-height: 1.6;
}

.rec-actions {
    background: #f9fafb;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 16px;
}

.rec-actions strong {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    color: #374151;
}

.rec-actions ul {
    list-style: none;
    padding: 0;
}

.rec-actions li {
    padding: 4px 0;
    font-size: 13px;
    color: #6b7280;
    padding-left: 20px;
    position: relative;
}

.rec-actions li::before {
    content: '→';
    position: absolute;
    left: 0;
    color: #2563eb;
}

.rec-footer {
    display: flex;
    gap: 12px;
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

.rec-status {
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
}

.rec-status.accepted {
    background: #d1fae5;
    color: #065f46;
}

.rec-status.rejected {
    background: #fee2e2;
    color: #991b1b;
}

/* History Section */
.history-section {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.history-section h2 {
    font-size: 20px;
    margin-bottom: 20px;
    color: #1f2937;
}

.chart-placeholder {
    text-align: center;
    padding: 60px 20px;
    background: #f9fafb;
    border-radius: 8px;
    border: 2px dashed #d1d5db;
}

.chart-placeholder p {
    font-size: 18px;
    color: #6b7280;
    margin-bottom: 8px;
}

.chart-placeholder small {
    color: #9ca3af;
}

.error-state {
    text-align: center;
    padding: 80px 20px;
}

.error-state h3 {
    font-size: 24px;
    color: #1f2937;
    margin-bottom: 16px;
}
</style>
