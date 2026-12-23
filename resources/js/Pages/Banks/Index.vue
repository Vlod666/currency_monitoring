<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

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
</script>

<template>
    <Head title="Курсы по филиалам" />

    <h1 class="text-2xl font-bold mb-6">Курсы по филиалам (Минск)</h1>

    <form @submit.prevent="applyFilters"
          class="bg-white rounded-lg shadow p-4 mb-6 flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-sm text-gray-500 mb-1">Валюта</label>
            <select v-model="form.currency" class="border rounded px-3 py-1.5">
                <option v-for="c in currencies" :key="c.id" :value="c.abbreviation">
                    {{ c.abbreviation }}
                </option>
            </select>
        </div>

        <div>
            <label class="block text-sm text-gray-500 mb-1">Действие</label>
            <select v-model="form.action" class="border rounded px-3 py-1.5">
                <option value="buy">Покупка</option>
                <option value="sell">Продажа</option>
            </select>
        </div>

        <div>
            <label class="block text-sm text-gray-500 mb-1">Банк</label>
            <select v-model="form.bank" class="border rounded px-3 py-1.5">
                <option value="">Все банки</option>
                <option v-for="b in banks" :key="b" :value="b">{{ b }}</option>
            </select>
        </div>

        <button type="submit" class="bg-blue-500 text-white px-4 py-1.5 rounded hover:bg-blue-600">
            Применить
        </button>
    </form>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b text-left text-gray-500 bg-gray-50">
                    <th class="py-2 px-4">Банк</th>
                    <th>Адрес</th>
                    <th>Валюта</th>
                    <th class="text-right px-4">
                        {{ action === 'sell' ? 'Продажа' : 'Покупка' }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="rate in rates.data" :key="rate.id" class="border-b hover:bg-gray-50">
                    <td class="py-2 px-4">{{ rate.bank_name }}</td>
                    <td class="text-gray-600">{{ rate.address }}</td>
                    <td>{{ rate.currency.abbreviation }}</td>
                    <td class="text-right px-4 font-semibold">
                        {{ Number(rate[action === 'sell' ? 'sell_rate' : 'buy_rate']).toFixed(4) }}
                    </td>
                </tr>
                <tr v-if="rates.data.length === 0">
                    <td colspan="4" class="py-8 text-center text-gray-500">Нет данных</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex gap-2">
        <a
            v-for="link in rates.links"
            :key="link.label"
            :href="link.url"
            v-html="link.label"
            class="px-3 py-1 border rounded"
            :class="{ 'bg-blue-500 text-white': link.active, 'text-gray-400': !link.url }"
        ></a>
    </div>
</template>
