<script setup>
import {
    computed,
    ref,
    onMounted,
    onBeforeUnmount,
} from 'vue'

import {
    usePage,
    router,
} from '@inertiajs/vue3'

import AppLayout from '@/layouts/AppLayout.vue'

const page = usePage()

const currentPath = computed(() => {
    return page.url.split('?')[0]
})
const currentUser = computed(() => {
    return page.props.auth?.user ?? null
})


/*
|--------------------------------------------------------------------------
| Уведомления
|--------------------------------------------------------------------------
*/

const notificationCount = ref(0)

const loadNotificationCount = async () => {
    try {
        const response = await fetch(
            '/api/notifications',
            {
                headers: {
                    'Accept': 'application/json',
                },
            }
        )

        if (!response.ok) {
            return
        }

        const data = await response.json()

        notificationCount.value =
            data.counts?.total ?? 0

    } catch (error) {
        console.error(
            'Ошибка загрузки уведомлений:',
            error
        )
    }
}


/*
|--------------------------------------------------------------------------
| Глобальный поиск
|--------------------------------------------------------------------------
*/

const searchText = ref('')
const searchResults = ref([])
const searchLoading = ref(false)
const showSearchResults = ref(false)

let searchTimer = null


const searchSystem = () => {

    clearTimeout(searchTimer)

    const value =
        searchText.value.trim()

    if (!value) {
        searchResults.value = []
        showSearchResults.value = false
        return
    }

    searchTimer = setTimeout(
        async () => {

            searchLoading.value = true
            showSearchResults.value = true

            try {

                const response =
                    await fetch(
                        `/api/search?search=${encodeURIComponent(value)}`,
                        {
                            headers: {
                                'Accept':
                                    'application/json',
                            },
                        }
                    )

                if (!response.ok) {
                    throw new Error(
                        `Ошибка API ${response.status}`
                    )
                }

                searchResults.value =
                    await response.json()

            } catch (error) {

                console.error(
                    'Ошибка поиска:',
                    error
                )

                searchResults.value = []

            } finally {

                searchLoading.value = false
            }

        },
        250
    )
}


const openSearchResult = (result) => {

    showSearchResults.value = false
    searchText.value = ''

    router.visit(result.url)
}


const handleSearchKeydown = (event) => {

    if (
        event.key === 'Escape'
    ) {
        showSearchResults.value = false
        return
    }

    if (
        event.key === 'Enter' &&
        searchResults.value.length > 0
    ) {
        event.preventDefault()

        openSearchResult(
            searchResults.value[0]
        )
    }
}


const closeSearch = (event) => {

    const searchBox =
        document.querySelector(
            '[data-global-search]'
        )

    if (
        searchBox &&
        !searchBox.contains(event.target)
    ) {
        showSearchResults.value = false
    }
}


const getSearchIcon = (type) => {

    if (type === 'organization') {
        return '▦'
    }

    if (type === 'person') {
        return '♟'
    }

    if (type === 'program') {
        return '▤'
    }

    if (type === 'group') {
        return '▥'
    }

    if (type === 'contract') {
        return '▱'
    }

    return '•'
}


onMounted(() => {

    loadNotificationCount()

    document.addEventListener(
        'click',
        closeSearch
    )
})


onBeforeUnmount(() => {

    clearTimeout(searchTimer)

    document.removeEventListener(
        'click',
        closeSearch
    )
})
</script>


<template>

    <div
        class="min-h-screen flex bg-[#f6f8f8] text-slate-800"
        style="font-family: Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;"
    >

        <!-- SIDEBAR -->

        <aside class="w-60 shrink-0 bg-[#073b32] text-white flex flex-col">

            <!-- Логотип -->

            <div class="px-5 py-5 border-b border-[#174d43]">

                <div class="flex items-center gap-3">

                    <div class="text-2xl">
                        🎓
                    </div>

                    <div>

                        <div class="text-sm font-semibold leading-tight">
                            Система учета
                        </div>

                        <div class="text-[11px] text-emerald-300 mt-0.5">
                            обучающихся
                        </div>

                    </div>

                </div>

            </div>


            <!-- MENU -->

            <nav class="px-3 py-5 flex-1">

                <!-- ОСНОВНОЕ -->

                <div class="px-3 mb-2 text-[10px] uppercase tracking-wide text-emerald-400">
                    Основное
                </div>


                <a
                    href="/"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm mb-1 transition"
                    :class="currentPath === '/'
                        ? 'bg-[#b8f2c8] text-[#073b32] font-semibold'
                        : 'text-slate-200 hover:bg-[#10483e]'"
                >
                    <span class="w-5 text-center">
                        ⌂
                    </span>

                    <span>
                        Главная
                    </span>
                </a>


                <a
                    href="/organizations"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm mb-1 transition"
                    :class="currentPath === '/organizations'
                        ? 'bg-[#b8f2c8] text-[#073b32] font-semibold'
                        : 'text-slate-200 hover:bg-[#10483e]'"
                >
                    <span class="w-5 text-center">
                        ▦
                    </span>

                    <span>
                        Организации
                    </span>
                </a>


                <a
                    href="/people"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm mb-1 transition"
                    :class="currentPath === '/people'
                        ? 'bg-[#b8f2c8] text-[#073b32] font-semibold'
                        : 'text-slate-200 hover:bg-[#10483e]'"
                >
                    <span class="w-5 text-center">
                        ♟
                    </span>

                    <span>
                        Сотрудники
                    </span>
                </a>


                <a
                    href="/programs"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm mb-1 transition"
                    :class="currentPath === '/programs'
                        ? 'bg-[#b8f2c8] text-[#073b32] font-semibold'
                        : 'text-slate-200 hover:bg-[#10483e]'"
                >
                    <span class="w-5 text-center">
                        ▤
                    </span>

                    <span>
                        Программы
                    </span>
                </a>


                <a
                    href="/groups"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm mb-1 transition"
                    :class="currentPath === '/groups'
                        ? 'bg-[#b8f2c8] text-[#073b32] font-semibold'
                        : 'text-slate-200 hover:bg-[#10483e]'"
                >
                    <span class="w-5 text-center">
                        ▥
                    </span>

                    <span>
                        Группы
                    </span>
                </a>


                <!-- СИСТЕМА -->

                <div class="px-3 mt-7 mb-2 text-[10px] uppercase tracking-wide text-emerald-400">
                    Система
                </div>


                <a
                    href="/notifications"
                    class="flex items-center justify-between px-3 py-2.5 rounded-md text-sm mb-1 transition"
                    :class="currentPath === '/notifications'
                        ? 'bg-[#b8f2c8] text-[#073b32] font-semibold'
                        : 'text-slate-200 hover:bg-[#10483e]'"
                >

                    <div class="flex items-center gap-3">

                        <span class="w-5 text-center">
                            ♧
                        </span>

                        <span>
                            Уведомления
                        </span>

                    </div>


                    <span
                        v-if="notificationCount > 0"
                        class="bg-red-500 text-white text-[10px] min-w-5 h-5 px-1 rounded-full flex items-center justify-center"
                    >
                        {{ notificationCount }}
                    </span>

                </a>


                <a
                    href="/contracts"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm mb-1 transition"
                    :class="currentPath === '/contracts'
                        ? 'bg-[#b8f2c8] text-[#073b32] font-semibold'
                        : 'text-slate-200 hover:bg-[#10483e]'"
                >
                    <span class="w-5 text-center">
                        ▱
                    </span>

                    <span>
                        Договоры
                    </span>
                </a>


                <!-- АДМИНИСТРИРОВАНИЕ -->

                <template v-if="currentUser?.role === 'Администратор'">

                    <div class="px-3 mt-7 mb-2 text-[10px] uppercase tracking-wide text-emerald-400">
                        Администрирование
                    </div>


                    <a
                        href="/administration"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm mb-1 transition"
                        :class="currentPath === '/administration'
                            ? 'bg-[#b8f2c8] text-[#073b32] font-semibold'
                            : 'text-slate-200 hover:bg-[#10483e]'"
                    >
                        <span class="w-5 text-center">
                            ⚙
                        </span>

                        <span>
                            Администрирование
                        </span>
                    </a>


                    <a
                        href="/audit"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition"
                        :class="currentPath === '/audit'
                            ? 'bg-[#b8f2c8] text-[#073b32] font-semibold'
                            : 'text-slate-200 hover:bg-[#10483e]'"
                    >
                        <span class="w-5 text-center">
                            ◉
                        </span>

                        <span>
                            Аудит изменений
                        </span>
                    </a>

                </template>

            </nav>

        </aside>


        <!-- RIGHT SIDE -->

        <div class="flex-1 min-w-0">

            <!-- HEADER -->

            <header class="h-16 bg-white border-b border-slate-200 px-7 flex items-center justify-between">

                <!-- Глобальный поиск -->

                <div
                    class="relative w-80"
                    data-global-search
                >

                    <div class="h-9 border border-slate-200 rounded-md bg-white flex items-center px-3">

                        <span class="text-slate-400 text-sm mr-2">
                            ⌕
                        </span>


                        <input
                            v-model="searchText"
                            @input="searchSystem"
                            @keydown="handleSearchKeydown"
                            @focus="searchText && (showSearchResults = true)"
                            type="text"
                            autocomplete="off"
                            placeholder="Поиск по системе..."
                            class="w-full h-full bg-transparent border-0 outline-none text-sm text-slate-700 placeholder:text-slate-400"
                        >

                    </div>


                    <!-- Результаты -->

                    <div
                        v-if="showSearchResults && searchText.trim()"
                        class="absolute top-11 left-0 w-[420px] bg-white border border-slate-200 rounded-lg shadow-lg overflow-hidden z-50"
                    >

                        <!-- Загрузка -->

                        <div
                            v-if="searchLoading"
                            class="px-4 py-4 text-sm text-slate-400"
                        >
                            Поиск...
                        </div>


                        <!-- Нет результатов -->

                        <div
                            v-else-if="searchResults.length === 0"
                            class="px-4 py-5 text-sm text-slate-400"
                        >
                            Ничего не найдено
                        </div>


                        <!-- Результаты -->

                        <div
                            v-else
                            class="max-h-96 overflow-y-auto"
                        >

                            <button
                                v-for="result in searchResults"
                                :key="`${result.type}-${result.id}`"
                                type="button"
                                @click="openSearchResult(result)"
                                class="w-full px-4 py-3 flex items-center gap-3 text-left hover:bg-slate-50 transition border-b border-slate-100 last:border-b-0"
                            >

                                <span class="w-8 h-8 rounded-md bg-slate-100 text-slate-500 flex items-center justify-center shrink-0">
                                    {{ getSearchIcon(result.type) }}
                                </span>


                                <span class="min-w-0">

                                    <span class="block text-xs text-slate-400 mb-0.5">
                                        {{ result.type_name }}
                                    </span>

                                    <span class="block text-sm font-medium text-slate-800 truncate">
                                        {{ result.title }}
                                    </span>

                                    <span
                                        v-if="result.subtitle"
                                        class="block text-xs text-slate-500 mt-0.5 truncate"
                                    >
                                        {{ result.subtitle }}
                                    </span>

                                </span>

                            </button>

                        </div>

                    </div>

                </div>


                <!-- USER -->
                <div class="flex items-center gap-4">

                    <button
                        class="text-slate-500 text-lg"
                        type="button"
                    >
                        ♧
                    </button>

                    <div class="flex items-center gap-3">

                        <div class="w-9 h-9 rounded-full bg-emerald-500 text-white flex items-center justify-center font-medium">
                            {{
                                currentUser?.full_name
                                    ?.trim()
                                    ?.charAt(0)
                                    ?.toUpperCase()
                                || '?'
                            }}
                        </div>

                        <div class="leading-tight">
                            <div class="text-sm font-semibold text-slate-800">
                                {{
                                    currentUser?.full_name
                                    || currentUser?.login
                                    || 'Пользователь'
                                }}
                            </div>

                            <div class="text-[11px] text-slate-400">
                                {{ currentUser?.role || '' }}
                            </div>
                        </div>

                    </div>

                    <button
                        type="button"
                        @click="router.post('/logout')"
                        class="text-sm text-slate-500 hover:text-red-600 transition"
                    >
                        Выйти
                    </button>

                </div>

            </header>


            <!-- PAGE -->

            <main class="p-7">

                <slot />

            </main>

        </div>

    </div>

</template>