<script setup>
import { ref, onMounted } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/notifications.css'

const notifications = ref([])

const counts = ref({
    total: 0,
    overdue: 0,
    soon: 0,
})

const loading = ref(true)

const searchText = ref('')
const statusFilter = ref('all')

const loadNotifications = async () => {
    loading.value = true

    try {
        const params = new URLSearchParams()

        if (searchText.value.trim()) {
            params.set(
                'search',
                searchText.value.trim()
            )
        }

        if (statusFilter.value !== 'all') {
            params.set(
                'status',
                statusFilter.value
            )
        }

        const query = params.toString()

        const response = await fetch(
            query
                ? `/api/notifications?${query}`
                : '/api/notifications'
        )

        if (!response.ok) {
            throw new Error(
                'Ошибка загрузки уведомлений'
            )
        }

        const data = await response.json()

        notifications.value =
            data.notifications || []

        counts.value = data.counts || {
            total: 0,
            overdue: 0,
            soon: 0,
        }

    } catch (error) {
        console.error(error)

        notifications.value = []

        counts.value = {
            total: 0,
            overdue: 0,
            soon: 0,
        }
    } finally {
        loading.value = false
    }
}

const applyFilters = () => {
    loadNotifications()
}


const exportXlsx = () => {
    const params = new URLSearchParams()

    if (searchText.value.trim()) {
        params.set(
            'search',
            searchText.value.trim()
        )
    }

    if (statusFilter.value !== 'all') {
        params.set(
            'status',
            statusFilter.value
        )
    }

    const query = params.toString()

    window.location.href = query
        ? `/api/notifications/export/xlsx?${query}`
        : '/api/notifications/export/xlsx'
}

const openPerson = (id) => {
    window.location.href = `/people/${id}`
}
const statusClass = (status) => {
    return status === 'Просрочено'
        ? 'notif-status-danger'
        : 'notif-status-soon'
}

const getDaysClass = (notification) => {
    switch (notification.color) {
        case 'red':
            return 'notif-days-red'

        case 'yellow':
            return 'notif-days-yellow'

        case 'green':
            return 'notif-days-green'

        default:
            return 'notif-days-neutral'
    }
}

const getDaysBadgeClass = (notification) => {
    switch (notification.color) {
        case 'red':
            return 'notif-badge-red'

        case 'yellow':
            return 'notif-badge-yellow'

        case 'green':
            return 'notif-badge-green'

        default:
            return 'notif-badge-neutral'
    }
}

onMounted(() => {
    loadNotifications()
})
</script>

<template>
    <AppLayout>

        <div class="notif-page">
<div class="notif-head">

                <div>
                    <h1 class="notif-title">
                        Уведомления
                    </h1>

                    <p class="notif-subtitle">
                        Контроль сроков повторного обучения сотрудников
                    </p>
                </div>

                <button
                    @click="exportXlsx"
                    class="notif-btn notif-btn-light"
                >
                    Скачать XLSX
                </button>

            </div>
<div class="notif-counters">

                <div class="notif-counter notif-counter-main">

                    <div class="notif-label">
                        Всего уведомлений
                    </div>

                    <div class="notif-count">
                        {{ counts.total }}
                    </div>

                </div>


                <div class="notif-counter notif-counter-danger">

                    <div class="notif-label">
                        Просрочено
                    </div>

                    <div class="notif-count notif-count-danger">
                        {{ counts.overdue }}
                    </div>

                </div>


                <div class="notif-counter notif-counter-warning">

                    <div class="notif-label">
                        Скоро обучение
                    </div>

                    <div class="notif-count notif-count-warning">
                        {{ counts.soon }}
                    </div>

                </div>

            </div>
<form
                class="notif-filters"
                @submit.prevent="applyFilters"
            >

                <div class="notif-filter-row">

                    <input
                        v-model="searchText"
                        type="text"
                        placeholder="Поиск по сотруднику, организации или программе..."
                        class="notif-search"
                    >

                    <select
                        v-model="statusFilter"
                        class="notif-select"
                    >

                        <option value="all">
                            Все уведомления
                        </option>

                        <option value="soon">
                            Скоро обучение
                        </option>

                        <option value="overdue">
                            Просрочено
                        </option>

                    </select>

                    <button
                        type="submit"
                        class="notif-btn notif-btn-light"
                    >
                        Найти
                    </button>

                </div>

            </form>
<div class="notif-card">

                <div class="notif-card-head">

                    <div class="notif-card-title">
                        Требуется внимание
                    </div>

                    <div class="notif-card-subtitle">
                        Срок повторного обучения приближается или уже истёк
                    </div>

                </div>


                <table class="notif-table">

                    <thead class="notif-thead">

                        <tr>

                            <th class="notif-th">
                                Сотрудник
                            </th>

                            <th class="notif-th">
                                Организация
                            </th>

                            <th class="notif-th">
                                Программа
                            </th>

                            <th class="notif-th">
                                Последнее обучение
                            </th>

                            <th class="notif-th">
                                Следующее обучение
                            </th>

                            <th class="notif-th">
                                Срок
                            </th>

                            <th class="notif-th">
                                Статус
                            </th>

                        </tr>

                    </thead>


                    <tbody>
<tr v-if="loading">

                            <td
                                colspan="7"
                                class="notif-empty"
                            >
                                Загрузка уведомлений...
                            </td>

                        </tr>


                        <template v-else>
<tr
                                v-for="notification in notifications"
                                :key="notification.id"
                                class="notif-row"
                            >
<td class="notif-cell">

                                    <button
                                        @click="openPerson(notification.person_id)"
                                        class="notif-person"
                                    >
                                        {{ notification.person }}
                                    </button>

                                </td>
<td class="notif-cell notif-cell-muted">
                                    {{ notification.organization }}
                                </td>
<td class="notif-cell notif-cell-muted">
                                    {{ notification.program }}
                                </td>
<td class="notif-cell notif-cell-muted">
                                    {{ notification.lastTraining }}
                                </td>
<td class="notif-cell">

                                    <div class="notif-card-title">
                                        {{ notification.nextTraining }}
                                    </div>

                                </td>
<td class="notif-cell">

                                    <span
                                        :class="[
                                            getDaysClass(notification),
                                            getDaysBadgeClass(notification),
                                        ]"
                                        class="notif-days-badge"
                                    >

                                        <template
                                            v-if="notification.days < 0"
                                        >
                                            Просрочено на
                                            {{ Math.abs(notification.days) }}
                                            дн.
                                        </template>

                                        <template
                                            v-else-if="notification.days === 0"
                                        >
                                            Сегодня
                                        </template>

                                        <template v-else>
                                            {{ notification.days }} дн.
                                        </template>

                                    </span>

                                </td>
<td class="notif-cell">

                                    <span
                                        :class="statusClass(notification.status)"
                                        class="notif-status"
                                    >
                                        {{ notification.status }}
                                    </span>

                                </td>

                            </tr>
<tr v-if="notifications.length === 0">

                                <td
                                    colspan="7"
                                    class="notif-empty"
                                >
                                    Уведомлений нет
                                </td>

                            </tr>

                        </template>

                    </tbody>

                </table>
<div class="notif-foot">

                    <div class="notif-meta">
                        Показано 1-{{ notifications.length }}
                        из {{ notifications.length }}
                    </div>

                </div>

            </div>

        </div>

    </AppLayout>
</template>