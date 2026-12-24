<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    rates: Object,
    currencies: Array,
    banks: Array,
    currencyAbbr: String,
    action: String,
    bank: String,
});

const form = ref({
    currency: props.currencyAbbr,
    action: props.action,
    bank: props.bank ?? '',
});

function applyFilters() {
    router.get('/banks', form.value, { preserveState: true, replace: true });
}

const formatDate = (value) => new Date(value).toLocaleString('ru-RU', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});
</script>

<template>
    <AppLayout>
        <Head title="Курсы по филиалам" />

        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-900">Курсы по филиалам</h1>
            <p class="text-sm text-slate-500 mt-1">Минск — все банки и отделения</p>
        </div>

        <form @submit.prevent="applyFilters"
              class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 mb-6
                     flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Валюта</label>
                <select v-model="form.currency"
                        class="border border-slate-200 rounded-lg px-3 py-2 text-sm
                               focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500">
                    <option v-for="c in currencies" :key="c.id" :value="c.abbreviation">
                        {{ c.abbreviation }}
                    </option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Действие</label>
                <select v-model="form.action"
                        class="border border-slate-200 rounded-lg px-3 py-2 text-sm
                               focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500">
                    <option value="buy">Покупка</option>
                    <option value="sell">Продажа</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Банк</label>
                <select v-model="form.bank"
                        class="border border-slate-200 rounded-lg px-3 py-2 text-sm min-w-[180px]
                               focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500">
                    <option value="">Все банки</option>
                    <option v-for="b in banks" :key="b" :value="b">{{ b }}</option>
                </select>
            </div>

            <button type="submit"
                    class="bg-blue-600 text-white px-5 py-2 rounded-lg text-sm font-medium
                           hover:bg-blue-700 transition shadow-sm">
                Применить
            </button>
        </form>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-3 px-4 font-semibold">Банк</th>
                            <th class="py-3 px-4 font-semibold">Адрес</th>
                            <th class="py-3 px-4 font-semibold">Валюта</th>
                            <th class="py-3 px-4 font-semibold text-right">
                                {{ action === 'sell' ? 'Продажа' : 'Покупка' }}
                            </th>
                            <th class="py-3 px-4 font-semibold">Обновлено</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="rate in rates.data" :key="rate.id"
                            class="border-t border-slate-100 hover:bg-slate-50/60 transition">
                            <td class="py-3 px-4">
                                <a :href="rate.url" target="_blank" rel="noopener"
                                   class="font-medium text-slate-900 hover:text-blue-600 transition-colors">
                                    {{ rate.bank_name }}
                                </a>
                            </td>
                            <td class="py-3 px-4 text-slate-600 text-xs">
                                <a :href="`https://yandex.by/maps/?text=${encodeURIComponent(rate.address + ', Минск')}`"
                                   target="_blank" rel="noopener"
                                   class="hover:text-blue-600 transition-colors">
                                    {{ rate.address }}
                                </a>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full
                                             text-xs font-medium bg-blue-50 text-blue-700">
                                    {{ rate.currency.abbreviation }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <span class="font-semibold"
                                      :class="action === 'sell' ? 'text-red-600' : 'text-emerald-600'">
                                    {{ Number(rate[action === 'sell' ? 'sell_rate' : 'buy_rate']).toFixed(4) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-600 whitespace-nowrap">
                                {{ formatDate(rate.updated_at) }}
                            </td>
                        </tr>
                        <tr v-if="rates.data.length === 0">
                            <td colspan="5" class="py-12 text-center text-slate-500">
                                Нет данных по выбранным фильтрам
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap gap-2">
            <a
                v-for="link in rates.links"
                :key="link.label"
                :href="link.url"
                v-html="link.label"
                class="px-3 py-1.5 border rounded-lg text-sm transition"
                :class="link.active
                    ? 'bg-blue-600 text-white border-blue-600'
                    : link.url
                        ? 'bg-white text-slate-700 border-slate-200 hover:bg-blue-50 hover:text-blue-700'
                        : 'bg-white text-slate-300 border-slate-200 cursor-default'"
            ></a>
        </div>
    </AppLayout>
</template>
