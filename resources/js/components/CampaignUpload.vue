<!-- resources/js/components/CampaignUpload.vue -->
<template>
    <div class="campaign-upload">
        <div class="upload-header">
            <h3>Import Campaign Data</h3>
            <button @click="downloadTemplate" class="btn-secondary">
                📥 Download Template
            </button>
        </div>

        <div class="platform-selector">
            <label>Platform:</label>
            <select v-model="selectedPlatform">
                <option value="google_ads">Google Ads</option>
                <option value="meta">Meta/Facebook</option>
                <option value="tiktok">TikTok</option>
                <option value="instagram">Instagram</option>
            </select>
        </div>

        <div class="upload-zone" @dragover.prevent @drop="handleDrop">
            <input
                type="file"
                ref="fileInput"
                @change="handleFileSelect"
                accept=".csv"
                hidden
            />
            <div
                v-if="!selectedFile"
                @click="$refs.fileInput.click()"
                class="upload-prompt"
            >
                <div class="upload-icon">📊</div>
                <p>Drag & drop your CSV file here or click to browse</p>
                <small>Supported: CSV files up to 10MB</small>
            </div>
            <div v-else class="file-selected">
                <div class="file-info">
                    <span class="file-name">{{ selectedFile.name }}</span>
                    <span class="file-size">{{
                        formatFileSize(selectedFile.size)
                    }}</span>
                </div>
                <button
                    @click="uploadFile"
                    class="btn-primary"
                    :disabled="uploading"
                >
                    {{ uploading ? 'Uploading...' : 'Upload' }}
                </button>
                <button @click="selectedFile = null" class="btn-text">
                    Cancel
                </button>
            </div>
        </div>

        <div
            v-if="uploadResult"
            class="upload-result"
            :class="uploadResult.success ? 'success' : 'error'"
        >
            <p>{{ uploadResult.message }}</p>
            <ul v-if="uploadResult.errors?.length">
                <li
                    v-for="error in uploadResult.errors.slice(0, 5)"
                    :key="error"
                >
                    {{ error }}
                </li>
            </ul>
        </div>

        <!-- Instructions -->
        <div class="instructions">
            <h4>📝 Instructions:</h4>
            <ol>
                <li>Download the CSV template for your platform</li>
                <li>Export your campaign data from your ad platform</li>
                <li>Copy the data into the template (keep the headers)</li>
                <li>Upload the completed CSV file</li>
            </ol>
        </div>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    name: 'CampaignUpload',
    data() {
        return {
            selectedPlatform: 'google_ads',
            selectedFile: null,
            uploading: false,
            uploadResult: null,
        };
    },
    methods: {
        handleFileSelect(event) {
            this.selectedFile = event.target.files[0];
            this.uploadResult = null;
        },
        handleDrop(event) {
            event.preventDefault();
            this.selectedFile = event.dataTransfer.files[0];
            this.uploadResult = null;
        },
        async uploadFile() {
            if (!this.selectedFile) return;

            this.uploading = true;
            const formData = new FormData();
            formData.append('file', this.selectedFile);
            formData.append('platform', this.selectedPlatform);

            try {
                const response = await axios.post(
                    '/api/campaigns/import',
                    formData,
                );

                this.uploadResult = response.data;
                this.selectedFile = null;
                this.$emit('upload-complete', response.data);
            } catch (error) {
                const serverMessage = error.response?.data?.message;
                const validationErrors = error.response?.data?.errors;
                // Flatten Laravel validation errors (object) into array of strings
                let errorList = [];
                if (
                    validationErrors &&
                    typeof validationErrors === 'object' &&
                    !Array.isArray(validationErrors)
                ) {
                    errorList = Object.values(validationErrors).flat();
                } else if (Array.isArray(validationErrors)) {
                    errorList = validationErrors;
                }
                this.uploadResult = {
                    success: false,
                    message:
                        serverMessage ||
                        `Upload failed (HTTP ${error.response?.status || 'network error'})`,
                    errors: errorList,
                };
                console.error(
                    'Upload error:',
                    error.response?.data || error.message,
                );
            } finally {
                this.uploading = false;
            }
        },
        async downloadTemplate() {
            window.open(
                `/api/campaigns/import/template?platform=${this.selectedPlatform}`,
                '_blank',
            );
        },
        formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(2) + ' KB';
            return (bytes / 1048576).toFixed(2) + ' MB';
        },
    },
};
</script>

<style scoped>
.campaign-upload {
    padding: 24px;
}

.upload-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.upload-header h3 {
    font-size: 18px;
    color: #1f2937;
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

.platform-selector {
    margin-bottom: 20px;
}

.platform-selector label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #374151;
    font-size: 14px;
}

.platform-selector select {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
}

.upload-zone {
    border: 2px dashed #d1d5db;
    border-radius: 12px;
    padding: 40px 20px;
    text-align: center;
    transition: all 0.3s;
    margin-bottom: 20px;
}

.upload-zone:hover {
    border-color: #2563eb;
    background: #f9fafb;
}

.upload-prompt {
    cursor: pointer;
}

.upload-icon {
    font-size: 48px;
    margin-bottom: 16px;
}

.upload-prompt p {
    font-size: 16px;
    color: #374151;
    margin-bottom: 8px;
}

.upload-prompt small {
    color: #9ca3af;
}

.file-selected {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
}

.file-info {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
}

.file-name {
    font-weight: 600;
    color: #1f2937;
}

.file-size {
    font-size: 13px;
    color: #6b7280;
}

.btn-primary {
    padding: 10px 24px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: background 0.2s;
}

.btn-primary:hover:not(:disabled) {
    background: #1d4ed8;
}

.btn-primary:disabled {
    background: #9ca3af;
    cursor: not-allowed;
}

.btn-text {
    background: none;
    border: none;
    color: #6b7280;
    cursor: pointer;
    font-size: 14px;
}

.btn-text:hover {
    color: #1f2937;
}

.upload-result {
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.upload-result.success {
    background: #d1fae5;
    border: 1px solid #a7f3d0;
    color: #065f46;
}

.upload-result.error {
    background: #fee2e2;
    border: 1px solid #fecaca;
    color: #991b1b;
}

.upload-result ul {
    margin-top: 8px;
    padding-left: 20px;
}

.upload-result li {
    font-size: 13px;
    margin-bottom: 4px;
}

.instructions {
    background: #eff6ff;
    padding: 16px;
    border-radius: 8px;
    border-left: 4px solid #2563eb;
}

.instructions h4 {
    font-size: 14px;
    color: #1e40af;
    margin-bottom: 12px;
}

.instructions ol {
    margin: 0;
    padding-left: 20px;
}

.instructions li {
    font-size: 13px;
    color: #1e40af;
    margin-bottom: 6px;
    line-height: 1.5;
}
</style>
