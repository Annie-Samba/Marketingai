<!-- resources/js/pages/Reports.vue -->
<template>
    <AppLayout>
        <div class="reports-page">
            <div class="page-header">
                <div>
                    <h1>Performance Reports</h1>
                    <p class="subtitle">
                        Generate and download campaign performance reports
                    </p>
                </div>
                <button @click="showGenerateModal = true" class="btn-primary">
                    Generate New Report
                </button>
            </div>

            <!-- Loading State -->
            <div v-if="loading" class="loading">
                <div class="spinner"></div>
                <p>Loading reports...</p>
            </div>

            <!-- Empty State -->
            <div v-else-if="reports.length === 0" class="empty-state">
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
                            d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"
                        />
                    </svg>
                </div>
                <h3>No reports yet</h3>
                <p>Generate your first performance report to get started</p>
                <button @click="showGenerateModal = true" class="btn-primary">
                    Generate Report
                </button>
            </div>

            <!-- Reports List -->
            <div v-else class="reports-grid">
                <div
                    v-for="report in reports"
                    :key="report.id"
                    class="report-card"
                    :class="report.status"
                >
                    <div class="report-header">
                        <div class="report-icon">
                            {{ getReportIcon(report.type) }}
                        </div>
                        <div class="report-info">
                            <h3>{{ report.title }}</h3>
                            <div class="report-meta">
                                <span class="report-type">{{
                                    formatReportType(report.type)
                                }}</span>
                                <span class="report-date">{{
                                    formatDate(report.created_at)
                                }}</span>
                            </div>
                        </div>
                        <span class="status-badge" :class="report.status">
                            {{ report.status }}
                        </span>
                    </div>

                    <div v-if="report.filters" class="report-filters">
                        <div
                            v-if="report.filters.platforms"
                            class="filter-item"
                        >
                            <strong>Platforms:</strong>
                            <span>{{
                                formatPlatforms(report.filters.platforms)
                            }}</span>
                        </div>
                        <div
                            v-if="report.filters.date_from"
                            class="filter-item"
                        >
                            <strong>Period:</strong>
                            <span>
                                {{ formatDateShort(report.filters.date_from) }}
                                -
                                {{ formatDateShort(report.filters.date_to) }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="report.status === 'completed' && report.content"
                        class="report-summary"
                    >
                        <div class="summary-stats">
                            <div class="stat">
                                <div class="stat-label">Total Spend</div>
                                <div class="stat-value">
                                    KES
                                    {{
                                        formatNumber(
                                            report.content.summary
                                                ?.total_spend || 0,
                                        )
                                    }}
                                </div>
                            </div>
                            <div class="stat">
                                <div class="stat-label">Conversions</div>
                                <div class="stat-value">
                                    {{
                                        formatNumber(
                                            report.content.summary
                                                ?.total_conversions || 0,
                                        )
                                    }}
                                </div>
                            </div>
                            <div class="stat">
                                <div class="stat-label">ROI</div>
                                <div
                                    class="stat-value"
                                    :class="
                                        getRoiClass(report.content.summary?.roi)
                                    "
                                >
                                    {{ report.content.summary?.roi || 0 }}%
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="report-footer">
                        <button
                            v-if="report.status === 'completed'"
                            @click="downloadReport(report.id)"
                            class="btn-download"
                        >
                            ⬇️ Download PDF
                        </button>
                        <button
                            v-if="report.status === 'completed'"
                            @click="viewReport(report)"
                            class="btn-view"
                        >
                            👁️ View Details
                        </button>
                        <button
                            v-if="report.status === 'generating'"
                            disabled
                            class="btn-generating"
                        >
                            ⏳ Generating...
                        </button>
                        <button
                            @click="deleteReport(report.id)"
                            class="btn-delete"
                        >
                            🗑️ Delete
                        </button>
                    </div>
                </div>
            </div>

            <!-- Generate Modal -->
            <div
                v-if="showGenerateModal"
                class="modal-overlay"
                @click="showGenerateModal = false"
            >
                <div class="modal-content" @click.stop>
                    <div class="modal-header">
                        <h3>Generate New Report</h3>
                        <button
                            @click="showGenerateModal = false"
                            class="close-btn"
                        >
                            ×
                        </button>
                    </div>

                    <form
                        @submit.prevent="generateReport"
                        class="generate-form"
                    >
                        <div class="form-group">
                            <label>Report Title</label>
                            <input
                                v-model="reportForm.title"
                                type="text"
                                placeholder="e.g., Q1 2024 Performance Report"
                                required
                            />
                        </div>

                        <div class="form-group">
                            <label>Report Type</label>
                            <select v-model="reportForm.type" required>
                                <option value="campaign_summary">
                                    Campaign Summary
                                </option>
                                <option value="performance_analysis">
                                    Performance Analysis
                                </option>
                                <option value="custom">Custom Report</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Platforms (Optional)</label>
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input
                                        type="checkbox"
                                        value="google_ads"
                                        v-model="reportForm.platforms"
                                    />
                                    Google Ads
                                </label>
                                <label class="checkbox-label">
                                    <input
                                        type="checkbox"
                                        value="meta"
                                        v-model="reportForm.platforms"
                                    />
                                    Meta
                                </label>
                                <label class="checkbox-label">
                                    <input
                                        type="checkbox"
                                        value="instagram"
                                        v-model="reportForm.platforms"
                                    />
                                    Instagram
                                </label>
                                <label class="checkbox-label">
                                    <input
                                        type="checkbox"
                                        value="tiktok"
                                        v-model="reportForm.platforms"
                                    />
                                    TikTok
                                </label>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Start Date (Optional)</label>
                                <input
                                    v-model="reportForm.date_from"
                                    type="date"
                                />
                            </div>

                            <div class="form-group">
                                <label>End Date (Optional)</label>
                                <input
                                    v-model="reportForm.date_to"
                                    type="date"
                                />
                            </div>
                        </div>

                        <div v-if="generateError" class="error-message">
                            {{ generateError }}
                        </div>

                        <div class="form-actions">
                            <button
                                type="button"
                                @click="showGenerateModal = false"
                                class="btn-cancel"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="btn-primary"
                                :disabled="generating"
                            >
                                {{
                                    generating
                                        ? 'Generating...'
                                        : 'Generate Report'
                                }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- View Report Modal -->
            <div
                v-if="viewingReport"
                class="modal-overlay"
                @click="viewingReport = null"
            >
                <div class="modal-content large" @click.stop>
                    <div class="modal-header">
                        <h3>{{ viewingReport.title }}</h3>
                        <button @click="viewingReport = null" class="close-btn">
                            ×
                        </button>
                    </div>

                    <div class="report-view">
                        <div class="view-section">
                            <h4>📊 Summary Statistics</h4>
                            <div class="summary-grid">
                                <div class="summary-item">
                                    <div class="summary-label">
                                        Total Campaigns
                                    </div>
                                    <div class="summary-value">
                                        {{
                                            viewingReport.content.summary
                                                .total_campaigns
                                        }}
                                    </div>
                                </div>
                                <div class="summary-item">
                                    <div class="summary-label">
                                        Total Budget
                                    </div>
                                    <div class="summary-value">
                                        KES
                                        {{
                                            formatNumber(
                                                viewingReport.content.summary
                                                    .total_budget,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div class="summary-item">
                                    <div class="summary-label">Total Spend</div>
                                    <div class="summary-value">
                                        KES
                                        {{
                                            formatNumber(
                                                viewingReport.content.summary
                                                    .total_spend,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div class="summary-item">
                                    <div class="summary-label">
                                        Total Conversions
                                    </div>
                                    <div class="summary-value highlight">
                                        {{
                                            formatNumber(
                                                viewingReport.content.summary
                                                    .total_conversions,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div class="summary-item">
                                    <div class="summary-label">Average CTR</div>
                                    <div class="summary-value">
                                        {{
                                            viewingReport.content.summary
                                                .avg_ctr
                                        }}%
                                    </div>
                                </div>
                                <div class="summary-item">
                                    <div class="summary-label">ROI</div>
                                    <div
                                        class="summary-value"
                                        :class="
                                            getRoiClass(
                                                viewingReport.content.summary
                                                    .roi,
                                            )
                                        "
                                    >
                                        {{ viewingReport.content.summary.roi }}%
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="viewingReport.content.insights"
                            class="view-section"
                        >
                            <h4>💡 Key Insights</h4>
                            <div class="insights-list">
                                <div
                                    v-for="(insight, idx) in viewingReport
                                        .content.insights"
                                    :key="idx"
                                    class="insight-item"
                                    :class="insight.type"
                                >
                                    <div class="insight-title">
                                        {{ insight.title }}
                                    </div>
                                    <div class="insight-message">
                                        {{ insight.message }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="view-section">
                            <h4>📈 Campaign Performance</h4>
                            <div class="campaigns-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Campaign</th>
                                            <th>Platform</th>
                                            <th>Spend</th>
                                            <th>Conversions</th>
                                            <th>CTR</th>
                                            <th>ROI</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="campaign in viewingReport.content.campaigns.slice(
                                                0,
                                                10,
                                            )"
                                            :key="campaign.id"
                                        >
                                            <td class="campaign-name">
                                                {{ campaign.name }}
                                            </td>
                                            <td>
                                                <span
                                                    class="platform-badge"
                                                    :class="campaign.platform"
                                                >
                                                    {{
                                                        formatPlatform(
                                                            campaign.platform,
                                                        )
                                                    }}
                                                </span>
                                            </td>
                                            <td>
                                                KES
                                                {{
                                                    formatNumber(
                                                        campaign.metrics.spend,
                                                    )
                                                }}
                                            </td>
                                            <td>
                                                {{
                                                    campaign.metrics.conversions
                                                }}
                                            </td>
                                            <td>{{ campaign.metrics.ctr }}%</td>
                                            <td
                                                :class="
                                                    getRoiClass(
                                                        campaign.metrics.roi,
                                                    )
                                                "
                                            >
                                                {{ campaign.metrics.roi }}%
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import AppLayout from '@/layouts/AppLayout.vue';

export default {
    name: 'Reports',
    components: {
        AppLayout,
    },
    setup() {
        const reports = ref([]);
        const loading = ref(false);
        const showGenerateModal = ref(false);
        const viewingReport = ref(null);
        const generating = ref(false);
        const generateError = ref('');

        const reportForm = ref({
            title: '',
            type: 'campaign_summary',
            platforms: [],
            date_from: '',
            date_to: '',
        });

        const fetchReports = async () => {
            loading.value = true;
            try {
                const response = await axios.get('/api/reports');
                reports.value = response.data.data;
            } catch (error) {
                console.error('Failed to fetch reports:', error);
            } finally {
                loading.value = false;
            }
        };

        const generateReport = async () => {
            generating.value = true;
            generateError.value = '';

            try {
                const response = await axios.post(
                    '/api/reports/generate',
                    reportForm.value,
                );

                reports.value.unshift(response.data.report);
                showGenerateModal.value = false;

                // Reset form
                reportForm.value = {
                    title: '',
                    type: 'campaign_summary',
                    platforms: [],
                    date_from: '',
                    date_to: '',
                };

                // Poll for completion if status is generating
                if (response.data.report.status === 'generating') {
                    pollReportStatus(response.data.report.id);
                }
            } catch (error) {
                generateError.value =
                    error.response?.data?.message ||
                    'Failed to generate report';
            } finally {
                generating.value = false;
            }
        };

        const pollReportStatus = async (reportId) => {
            const interval = setInterval(async () => {
                try {
                    const response = await axios.get(
                        `/api/reports/${reportId}`,
                    );
                    const report = reports.value.find((r) => r.id === reportId);

                    if (report) {
                        Object.assign(report, response.data.report);
                    }

                    if (response.data.report.status !== 'generating') {
                        clearInterval(interval);
                    }
                } catch (error) {
                    clearInterval(interval);
                }
            }, 3000); // Poll every 3 seconds
        };

        const downloadReport = async (reportId) => {
            try {
                const response = await axios.get(
                    `/api/reports/${reportId}/download`,
                    {
                        responseType: 'blob',
                    },
                );

                const url = window.URL.createObjectURL(
                    new Blob([response.data]),
                );
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', `report_${reportId}.pdf`);
                document.body.appendChild(link);
                link.click();
                link.remove();
            } catch (error) {
                console.error('Failed to download report:', error);
                alert('Failed to download report');
            }
        };

        const viewReport = (report) => {
            viewingReport.value = report;
        };

        const deleteReport = async (reportId) => {
            if (!confirm('Are you sure you want to delete this report?')) {
                return;
            }

            try {
                await axios.delete(`/api/reports/${reportId}`);
                reports.value = reports.value.filter((r) => r.id !== reportId);
            } catch (error) {
                console.error('Failed to delete report:', error);
                alert('Failed to delete report');
            }
        };

        const getReportIcon = (type) => {
            const icons = {
                campaign_summary: '📊',
                performance_analysis: '📈',
                custom: '📋',
            };
            return icons[type] || '📄';
        };

        const formatReportType = (type) => {
            return type
                .replace(/_/g, ' ')
                .replace(/\b\w/g, (l) => l.toUpperCase());
        };

        const formatPlatforms = (platforms) => {
            if (!platforms || platforms.length === 0) return 'All Platforms';
            return platforms.map((p) => formatPlatform(p)).join(', ');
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
            if (!date) return '';
            return new Date(date).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
            });
        };

        const formatDateShort = (date) => {
            if (!date) return '';
            return new Date(date).toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
            });
        };

        const getRoiClass = (roi) => {
            if (roi > 100) return 'excellent';
            if (roi > 50) return 'good';
            if (roi > 0) return 'fair';
            return 'poor';
        };

        onMounted(() => {
            fetchReports();
        });

        return {
            reports,
            loading,
            showGenerateModal,
            viewingReport,
            generating,
            generateError,
            reportForm,
            generateReport,
            downloadReport,
            viewReport,
            deleteReport,
            getReportIcon,
            formatReportType,
            formatPlatforms,
            formatPlatform,
            formatNumber,
            formatDate,
            formatDateShort,
            getRoiClass,
        };
    },
};
</script>

<style scoped>
.reports-page {
    padding: 30px;
    max-width: 1200px;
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

.btn-primary:hover:not(:disabled) {
    background: #1d4ed8;
}

.btn-primary:disabled {
    background: #9ca3af;
    cursor: not-allowed;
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
    width: 64px;
    height: 64px;
    margin: 0 auto 16px;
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
    margin-bottom: 24px;
}

/* Reports Grid */
.reports-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 20px;
}

.report-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    transition: all 0.3s;
}

.report-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.report-card.generating {
    opacity: 0.7;
}

.report-header {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    margin-bottom: 16px;
}

.report-icon {
    font-size: 36px;
}

.report-info {
    flex: 1;
}

.report-info h3 {
    font-size: 18px;
    color: #1f2937;
    margin-bottom: 8px;
}

.report-meta {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.report-type {
    padding: 2px 8px;
    background: #f3f4f6;
    color: #6b7280;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.report-date {
    font-size: 12px;
    color: #9ca3af;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    text-transform: capitalize;
}

.status-badge.completed {
    background: #d1fae5;
    color: #065f46;
}

.status-badge.generating {
    background: #fef3c7;
    color: #92400e;
}

.status-badge.failed {
    background: #fee2e2;
    color: #991b1b;
}

.report-filters {
    background: #f9fafb;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 16px;
    font-size: 13px;
}

.filter-item {
    margin-bottom: 6px;
}

.filter-item:last-child {
    margin-bottom: 0;
}

.filter-item strong {
    color: #374151;
    margin-right: 8px;
}

.filter-item span {
    color: #6b7280;
}

.report-summary {
    margin-bottom: 16px;
}

.summary-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.stat {
    text-align: center;
}

.stat-label {
    font-size: 11px;
    color: #6b7280;
    text-transform: uppercase;
    margin-bottom: 4px;
}

.stat-value {
    font-size: 18px;
    font-weight: 600;
    color: #1f2937;
}

.stat-value.highlight {
    color: #2563eb;
}

.stat-value.excellent {
    color: #059669;
}

.stat-value.good {
    color: #2563eb;
}

.stat-value.fair {
    color: #d97706;
}

.stat-value.poor {
    color: #dc2626;
}

.report-footer {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.btn-download,
.btn-view,
.btn-delete,
.btn-generating {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.2s;
}

.btn-download {
    background: #10b981;
    color: white;
}

.btn-download:hover {
    background: #059669;
}

.btn-view {
    background: #3b82f6;
    color: white;
}

.btn-view:hover {
    background: #2563eb;
}

.btn-delete {
    background: #ef4444;
    color: white;
}

.btn-delete:hover {
    background: #dc2626;
}

.btn-generating {
    background: #f59e0b;
    color: white;
    cursor: not-allowed;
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

.modal-content.large {
    max-width: 1000px;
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

/* Generate Form */
.generate-form {
    padding: 24px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #374151;
    font-size: 14px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: normal;
    cursor: pointer;
}

.checkbox-label input {
    width: auto;
    cursor: pointer;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.error-message {
    padding: 12px;
    background: #fee2e2;
    border: 1px solid #fecaca;
    border-radius: 8px;
    color: #991b1b;
    font-size: 14px;
    margin-bottom: 16px;
}

.form-actions {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
}

.btn-cancel {
    padding: 10px 20px;
    background: white;
    color: #6b7280;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.2s;
}

.btn-cancel:hover {
    background: #f3f4f6;
}

/* Report View */
.report-view {
    padding: 24px;
}

.view-section {
    margin-bottom: 32px;
}

.view-section h4 {
    font-size: 18px;
    color: #1f2937;
    margin-bottom: 16px;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 16px;
}

.summary-item {
    background: #f9fafb;
    padding: 16px;
    border-radius: 8px;
    text-align: center;
}

.summary-label {
    font-size: 12px;
    color: #6b7280;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.summary-value {
    font-size: 20px;
    font-weight: bold;
    color: #1f2937;
}

.insights-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.insight-item {
    padding: 16px;
    border-radius: 8px;
    border-left: 4px solid;
}

.insight-item.success {
    background: #f0fdf4;
    border-color: #10b981;
}

.insight-item.warning {
    background: #fef3c7;
    border-color: #f59e0b;
}

.insight-item.alert {
    background: #fee2e2;
    border-color: #ef4444;
}

.insight-item.info {
    background: #eff6ff;
    border-color: #3b82f6;
}

.insight-title {
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 4px;
}

.insight-message {
    font-size: 14px;
    color: #4b5563;
}

.campaigns-table {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

thead {
    background: #f9fafb;
}

th {
    padding: 12px;
    text-align: left;
    font-size: 12px;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    border-bottom: 2px solid #e5e7eb;
}

td {
    padding: 12px;
    border-bottom: 1px solid #e5e7eb;
    font-size: 14px;
}

.campaign-name {
    font-weight: 500;
    color: #1f2937;
}

.platform-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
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
</style>
