<script setup>
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import Chart from 'chart.js/auto';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    nbrbHistory: Object,
    bvfbToday: Array,
    bestBuyUsd: Array,
    bestSellUsd: Array,
});

const chartCanvas = ref(null);

const formatDate = (value) => new Date(value).toLocaleString('ru-RU', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

onMounted(() => {
    const first = Object.values(props.nbrbHistory)[0] ?? [];
    const labels = first.map(r => {
        const d = new Date(r.rate_date);
        return `${String(d.getDate()).padStart(2, '0')}.${String(d.getMonth() + 1).padStart(2, '0')}`;
    });

    const colors = { USD: '#2563eb', EUR: '#5dade7', RUB: '#d81d1d' };

    const datasets = Object.entries(props.nbrbHistory).map(([abbr, rates]) => ({
        label: abbr,
        data: rates.map(r => Number(r.official_rate)),
        borderColor: colors[abbr] ?? '#64748b',
        backgroundColor: 'rgba(37, 99, 235, 0.08)',
        fill: false,
        tension: 0.35,
        pointRadius: 2,
        pointHoverRadius: 4,
        borderWidth: 2,
    }));

    new Chart(chartCanvas.value, {
        type: 'line',
        data: { labels, datasets },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
            },
            scales: {
                y: {
                    grid: { color: 'rgba(148, 163, 184, 0.15)' },
                    ticks: { callback: v => v.toFixed(4) },
                },
                x: { grid: { display: false } },
            },
        },
    });
});
</script>

<template>
    <AppLayout>
        <Head title="Главная" />

        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-900">Обзор курсов</h1>
            <p class="text-sm text-slate-500 mt-1">НБРБ, биржевые торги и лучшие предложения банков Минска</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-slate-900">Курс НБРБ за 10 дней</h2>
                <span class="text-xs font-medium text-blue-600 bg-blue-50 px-2.5 py-1 rounded-full">НБРБ</span>
            </div>
            <canvas ref="chartCanvas" height="100"></canvas>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-slate-900">Торги БВФБ сегодня</h2>
                <span class="text-xs font-medium text-sky-600 bg-sky-50 px-2.5 py-1 rounded-full">БВФБ</span>
            </div>

            <div v-if="bvfbToday.length === 0" class="text-slate-500 text-sm">
                Данных за сегодня пока нет.
            </div>
            <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div v-for="trade in bvfbToday" :key="trade.id"
                     class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-slate-500">{{ trade.currency.abbreviation }}</span>
                        <span v-if="trade.change_byn !== null"
                              class="text-xs font-semibold px-2 py-0.5 rounded-full"
                              :class="trade.change_byn >= 0
                                  ? 'text-emerald-700 bg-emerald-50'
                                  : 'text-red-700 bg-red-50'">
                            {{ trade.change_byn >= 0 ? '+' : '' }}{{ Number(trade.change_percent).toFixed(2) }}%
                        </span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 mt-2">
                        {{ Number(trade.avg_rate).toFixed(4) }}
                    </div>
                    <div v-if="trade.change_byn !== null"
                         class="text-xs mt-1"
                         :class="trade.change_byn >= 0 ? 'text-emerald-600' : 'text-red-600'">
                        {{ trade.change_byn >= 0 ? '+' : '' }}{{ Number(trade.change_byn).toFixed(4) }} BYN
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Лучшая покупка USD</h2>
                    <span class="text-xs font-medium text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full">Покупка</span>
                </div>

                <div v-if="bestBuyUsd.length === 0" class="text-sm text-slate-500">Нет данных</div>
                <table v-else class="w-full text-sm">
                    <tbody>
                        <tr v-for="rate in bestBuyUsd" :key="rate.id"
                            class="border-b border-slate-100 last:border-0 hover:bg-slate-50/60 transition">
                            <td class="py-3 pr-3">
                                <div class="font-medium text-slate-900">
                                    <a :href="rate.url" target="_blank" rel="noopener"
                                       class="hover:text-blue-600 transition-colors">
                                        {{ rate.bank_name }}
                                    </a>
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    <a :href="`https://yandex.by/maps/?text=${encodeURIComponent(rate.address + ', Минск')}`"
                                       target="_blank" rel="noopener"
                                       class="hover:text-blue-600 transition-colors">
                                        {{ rate.address }}
                                    </a>
                                </div>
                            </td>
                            <td class="py-3 text-right">
                                <span class="text-base font-semibold text-emerald-600">
                                    {{ Number(rate.buy_rate).toFixed(4) }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Лучшая продажа USD</h2>
                    <span class="text-xs font-medium text-red-600 bg-red-50 px-2.5 py-1 rounded-full">Продажа</span>
                </div>

                <div v-if="bestSellUsd.length === 0" class="text-sm text-slate-500">Нет данных</div>
                <table v-else class="w-full text-sm">
                    <tbody>
                        <tr v-for="rate in bestSellUsd" :key="rate.id"
                            class="border-b border-slate-100 last:border-0 hover:bg-slate-50/60 transition">
                            <td class="py-3 pr-3">
                                <div class="font-medium text-slate-900">
                                    <a :href="rate.url" target="_blank" rel="noopener"
                                       class="hover:text-blue-600 transition-colors">
                                        {{ rate.bank_name }}
                                    </a>
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    <a :href="`https://yandex.by/maps/?text=${encodeURIComponent(rate.address + ', Минск')}`"
                                       target="_blank" rel="noopener"
                                       class="hover:text-blue-600 transition-colors">
                                        {{ rate.address }}
                                    </a>
                                </div>
                            </td>
                            <td class="py-3 text-right">
                                <span class="text-base font-semibold text-red-600">
                                    {{ Number(rate.sell_rate).toFixed(4) }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
