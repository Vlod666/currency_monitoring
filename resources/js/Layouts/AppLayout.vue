<script setup>
import { Link } from '@inertiajs/vue3';
const currentYear = new Date().getFullYear();
</script>

<template>
    <div class="bg-slate-50 text-slate-900 min-h-screen flex flex-col">

        <header class="bg-sky-50 border-b border-sky-100 sticky top-0 z-10">
            <div class="max-w-6xl mx-auto px-4 py-4 flex justify-between items-center">
                <Link href="/" class="text-xl font-bold text-slate-900">
                    Курсы валют <span class="text-blue-600">Беларуси</span>
                </Link>

                <nav class="flex gap-2 items-center">
                    <Link href="/"
                          class="px-3 py-1.5 rounded-lg text-sm font-medium text-slate-600
                                 hover:text-blue-600 hover:bg-white/70 transition">
                        Главная
                    </Link>
                    <Link href="/banks"
                          class="px-3 py-1.5 rounded-lg text-sm font-medium text-slate-600
                                 hover:text-blue-600 hover:bg-white/70 transition">
                        Все филиалы
                    </Link>

                    <a href="https://t.me/best_minsk_currency_rate_bot" target="_blank" rel="noopener"
                       class="bg-blue-600 text-white px-3.5 py-1.5 rounded-lg hover:bg-blue-700
                              transition text-sm font-medium shadow-sm">
                        Telegram-бот
                    </a>
                </nav>
            </div>
        </header>

        <main class="max-w-6xl mx-auto px-4 py-8 flex-1 w-full">
            <slot />
        </main>

        <footer class="max-w-6xl mx-auto px-4 py-8 text-sm text-slate-500
                       flex justify-between items-center w-full">
            <span>© 2012 – {{ currentYear }}. Mycur.by</span>

            <a href="https://t.me/best_minsk_currency_rate_bot" target="_blank" rel="noopener"
               class="hover:text-blue-600 transition-colors"
               aria-label="Telegram-бот" title="Telegram-бот">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                     viewBox="0 0 24 24" fill="currentColor">
                    <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
                </svg>
            </a>
        </footer>

    </div>
</template>
