<script setup lang="ts">
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    BarElement,
} from 'chart.js';
import { Line, Bar } from 'vue-chartjs';
import { computed } from 'vue';

// Register Chart.js components
ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
    Title,
    Tooltip,
    Legend,
);

interface Props {
    type?: 'line' | 'bar';
    title?: string;
    labels: string[];
    datasets: {
        label: string;
        data: number[];
        backgroundColor?: string | string[];
        borderColor?: string | string[];
        tension?: number;
    }[];
}

const props = withDefaults(defineProps<Props>(), {
    type: 'line',
    title: 'Chart',
});

const chartData = computed(() => ({
    labels: props.labels,
    datasets: props.datasets,
}));

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'top' as const,
        },
        title: {
            display: true,
            text: props.title,
        },
    },
}));
</script>

<template>
    <div class="chart-container">
        <Line
            v-if="type === 'line'"
            :data="chartData"
            :options="chartOptions"
        />
        <Bar
            v-else-if="type === 'bar'"
            :data="chartData"
            :options="chartOptions"
        />
    </div>
</template>

<style scoped>
.chart-container {
    position: relative;
    height: 400px;
    width: 100%;
}
</style>
