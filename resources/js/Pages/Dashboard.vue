<script setup>
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps({
    nbrbHistory: Object,
    bvfbToday: Array,
    bestBuyUsd: Array,
    bestSellUsd: Array,
});

const chartCanvas = ref(null);

onMounted(() => {
    const first = Object.values(props.nbrbHistory)[0] ?? [];
    const labels = first.map(r => {
        const d = new Date(r.rate_date);
        return `${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}`;
    });

    const colors = { USD: '#2563eb', EUR: '#16a34a', RUB: '#dc2626' };

    const datasets = Object.entries(props.nbrbHistory).map(([abbr, rates]) => ({
        label: abbr,
        data: rates.map(r => Number(r.rate)),
        borderColor: colors[abbr] ?? '#6b7280',
        fill: false,
        tension: 0.3,
    }));

    new Chart(chartCanvas.value, {
        type: 'line',
        data: { labels, datasets },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { ticks: { callback: v => v.toFixed(4) } } },
        },
    });
});
</script>

<template>
    <Head title="Главная" />

    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-lg font-semibold mb-4">Курс НБРБ за 10 дней</h2>
        <canvas ref="chartCanvas" height="100"></canvas>
    </div>

    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-lg font-semibold mb-4">Торги БВФБ сегодня</h2>
        <div v-if="bvfbToday.length === 0" class="text-gray-500">
            Данных за сегодня пока нет.
        </div>
        <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div v-for="trade in bvfbToday" :key="trade.id" class="border rounded p-4">
                <div class="text-sm text-gray-500">{{ trade.currency.abbreviation }}</div>
                <div class="text-2xl font-bold">{{ Number(trade.avg_rate).toFixed(4) }}</div>
                <div
                    v-if="trade.change_byn !== null"
                    class="text-sm"
                    :class="trade.change_byn >= 0 ? 'text-green-600' : 'text-red-600'"
                >
                    {{ trade.change_byn >= 0 ? '+' : '' }}{{ Number(trade.change_byn).toFixed(4) }}
                    ({{ trade.change_byn >= 0 ? '+' : '' }}{{ Number(trade.change_percent).toFixed(2) }}%)
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Лучшая покупка USD</h2>
            <table class="w-full text-sm">
                <tbody>
                    <tr v-for="rate in bestBuyUsd" :key="rate.id" class="border-b">
                        <td class="py-2">{{ rate.bank_name }}</td>
                        <td class="text-gray-600">{{ rate.address }}</td>
                        <td class="text-right font-semibold">{{ Number(rate.buy_rate).toFixed(4) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Лучшая продажа USD</h2>
            <table class="w-full text-sm">
                <tbody>
                    <tr v-for="rate in bestSellUsd" :key="rate.id" class="border-b">
                        <td class="py-2">{{ rate.bank_name }}</td>
                        <td class="text-gray-600">{{ rate.address }}</td>
                        <td class="text-right font-semibold">{{ Number(rate.sell_rate).toFixed(4) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
