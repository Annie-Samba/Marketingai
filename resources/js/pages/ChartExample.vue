<script setup lang="ts">
import { useExampleStore } from '@/stores/example';
import Chart from '@/components/Chart.vue';

const store = useExampleStore();

// Example chart data
const lineChartLabels = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
];
const lineChartDatasets = [
    {
        label: 'Campaign Performance',
        data: [65, 59, 80, 81, 56, 55],
        borderColor: 'rgb(75, 192, 192)',
        backgroundColor: 'rgba(75, 192, 192, 0.2)',
        tension: 0.1,
    },
    {
        label: 'Conversions',
        data: [28, 48, 40, 19, 86, 27],
        borderColor: 'rgb(255, 99, 132)',
        backgroundColor: 'rgba(255, 99, 132, 0.2)',
        tension: 0.1,
    },
];

const barChartLabels = ['Google Ads', 'Meta', 'TikTok', 'Instagram'];
const barChartDatasets = [
    {
        label: 'Ad Spend ($)',
        data: [12000, 19000, 8000, 15000],
        backgroundColor: [
            'rgba(255, 99, 132, 0.5)',
            'rgba(54, 162, 235, 0.5)',
            'rgba(255, 206, 86, 0.5)',
            'rgba(75, 192, 192, 0.5)',
        ],
        borderColor: [
            'rgba(255, 99, 132, 1)',
            'rgba(54, 162, 235, 1)',
            'rgba(255, 206, 86, 1)',
            'rgba(75, 192, 192, 1)',
        ],
    },
];
</script>

<template>
    <div class="min-h-screen bg-gray-100 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h1 class="mb-8 text-3xl font-bold text-gray-900">
                Pinia & Vue Charts Example
            </h1>

            <!-- Pinia Store Example -->
            <div class="mb-8 rounded-lg bg-white p-6 shadow">
                <h2 class="mb-4 text-xl font-semibold">Pinia Store Example</h2>
                <div class="space-y-4">
                    <div>
                        <p class="text-gray-700">
                            Count:
                            <span class="font-bold">{{ store.count }}</span>
                        </p>
                        <p class="text-gray-700">
                            Double Count:
                            <span class="font-bold">{{
                                store.doubleCount
                            }}</span>
                        </p>
                        <p class="text-gray-700">
                            Name:
                            <span class="font-bold">{{ store.name }}</span>
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <button
                            @click="store.increment()"
                            class="rounded bg-blue-500 px-4 py-2 text-white hover:bg-blue-600"
                        >
                            Increment
                        </button>
                        <button
                            @click="store.decrement()"
                            class="rounded bg-red-500 px-4 py-2 text-white hover:bg-red-600"
                        >
                            Decrement
                        </button>
                        <button
                            @click="store.setName('Updated Name')"
                            class="rounded bg-green-500 px-4 py-2 text-white hover:bg-green-600"
                        >
                            Update Name
                        </button>
                    </div>
                </div>
            </div>

            <!-- Line Chart Example -->
            <div class="mb-8 rounded-lg bg-white p-6 shadow">
                <h2 class="mb-4 text-xl font-semibold">Line Chart Example</h2>
                <Chart
                    type="line"
                    title="Monthly Campaign Performance"
                    :labels="lineChartLabels"
                    :datasets="lineChartDatasets"
                />
            </div>

            <!-- Bar Chart Example -->
            <div class="rounded-lg bg-white p-6 shadow">
                <h2 class="mb-4 text-xl font-semibold">Bar Chart Example</h2>
                <Chart
                    type="bar"
                    title="Ad Spend by Platform"
                    :labels="barChartLabels"
                    :datasets="barChartDatasets"
                />
            </div>
        </div>
    </div>
</template>
