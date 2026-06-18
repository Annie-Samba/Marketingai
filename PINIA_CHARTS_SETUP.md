# Pinia & Vue Charts Setup

## What's Installed

- **Pinia** (^2.x): Vue's official state management library
- **vue-chartjs** (^5.x): Vue wrapper for Chart.js
- **chart.js** (^4.x): Powerful charting library

## Files Created

### 1. Pinia Store Example

`resources/js/stores/example.ts`

- Demonstrates the Composition API style for Pinia stores
- Includes state, getters, and actions

### 2. Chart Component

`resources/js/components/Chart.vue`

- Reusable chart component supporting Line and Bar charts
- Easy to extend for other chart types (Pie, Doughnut, etc.)

### 3. Example Page

`resources/js/pages/ChartExample.vue`

- Shows how to use both Pinia and vue-chartjs together
- Includes interactive examples

## Usage Examples

### Using Pinia Store

```typescript
import { useExampleStore } from '@/stores/example';

const store = useExampleStore();

// Access state
console.log(store.count);

// Access getters
console.log(store.doubleCount);

// Call actions
store.increment();
store.setName('New Name');
```

### Creating a New Pinia Store

```typescript
// resources/js/stores/campaign.ts
import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useCampaignStore = defineStore('campaign', () => {
    const campaigns = ref([]);

    async function fetchCampaigns() {
        // Your API call here
    }

    return { campaigns, fetchCampaigns };
});
```

### Using the Chart Component

```vue
<script setup>
import Chart from '@/components/Chart.vue';

const labels = ['Jan', 'Feb', 'Mar', 'Apr'];
const datasets = [
    {
        label: 'Sales',
        data: [100, 200, 150, 300],
        borderColor: 'rgb(75, 192, 192)',
        backgroundColor: 'rgba(75, 192, 192, 0.2)',
    },
];
</script>

<template>
    <Chart
        type="line"
        title="Monthly Sales"
        :labels="labels"
        :datasets="datasets"
    />
</template>
```

### Available Chart Types

The Chart component currently supports:

- `line` - Line charts
- `bar` - Bar charts

To add more types (Pie, Doughnut, Radar, etc.):

1. Import the chart type from vue-chartjs
2. Register required Chart.js components
3. Add the chart type to the template

## Testing the Example

To see the examples in action, add a route in your `routes/web.php`:

```php
Route::get('/chart-example', function () {
    return inertia('ChartExample');
});
```

Then visit: `http://your-app.test/chart-example`

## Chart.js Documentation

- Chart.js: https://www.chartjs.org/docs/latest/
- vue-chartjs: https://vue-chartjs.org/

## Pinia Documentation

- Official Docs: https://pinia.vuejs.org/
- Composition API Style: https://pinia.vuejs.org/core-concepts/

## Next Steps

1. Create stores for your marketing data (campaigns, reports, etc.)
2. Build custom chart components for your specific metrics
3. Integrate with your Laravel backend APIs
