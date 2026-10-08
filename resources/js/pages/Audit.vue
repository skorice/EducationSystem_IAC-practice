<script setup>
import { ref, onMounted } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/audit.css'

const logs = ref([])

const loading = ref(true)
const error = ref('')

const searchText = ref('')
const actionFilter = ref('all')
const entityFilter = ref('all')


const loadAudit = async () => {

    loading.value = true
    error.value = ''

    try {

        const params = new URLSearchParams()


        if (searchText.value.trim()) {

            params.set(
                'search',
                searchText.value.trim()
            )
        }


        if (actionFilter.value !== 'all') {

            params.set(
                'action',
                actionFilter.value
            )
        }


        if (entityFilter.value !== 'all') {

            params.set(
                'entity_type',
                entityFilter.value
            )
        }


        const query = params.toString()

        const url = query
            ? `/api/audit?${query}`
            : '/api/audit'


        const response = await fetch(
            url,
            {
                headers: {
                    'Accept': 'application/json',
                },
            }
        )


        const text =
            await response.text()


        if (!response.ok) {

            throw new Error(
                `Ошибка API ${response.status}: ${text}`
            )
        }


        logs.value = JSON.parse(text)


    } catch (err) {

        console.error(err)

        logs.value = []

        error.value =
            err.message ||
            'Не удалось загрузить журнал'

    } finally {

        loading.value = false
    }
}


const applyFilters = () => {
    loadAudit()
}


const formatDate = (date) => {

    if (!date) {
        return '-'
    }


    const value =
        String(date)
            .replace('T', ' ')


    const parts =
        value.split(' ')


    if (parts.length < 2) {
        return value
    }


    const dateParts =
        parts[0].split('-')


    if (dateParts.length !== 3) {
        return value
    }


    return `${dateParts[2]}.${dateParts[1]}.${dateParts[0]} ${parts[1].slice(0, 5)}`
}


const actionClass = (action) => {

    if (!action) {
        return 'bg-slate-100 text-slate-500'
    }


    if (
        action.startsWith('Создан') ||
        action.startsWith('Добавлен')
    ) {
        return 'bg-[#e6f5eb] text-[#176b5b]'
    }


    if (
        action.startsWith('Изменен') ||
        action.startsWith('Обновлен')
    ) {
        return 'bg-blue-50 text-blue-600'
    }


    if (
        action.startsWith('Удален') ||
        action.startsWith('Архив') ||
        action.startsWith('Заблок')
    ) {
        return 'bg-red-50 text-red-600'
    }


    return 'bg-slate-100 text-slate-500'
}


onMounted(() => {
    loadAudit()
})
</script>


<template>

    <AppLayout>

        <div class="page">
<div>

                <h1 class="title">
                    Аудит
                </h1>

                <p class="subtitle">
                    История действий пользователей в системе
                </p>

            </div>
<form
                @submit.prevent="applyFilters"
                class="filter-box"
            >

                <div class="filter-row">
<input
                        v-model="searchText"
                        type="text"
                        placeholder="Поиск по пользователю, объекту или записи..."
                        class="search"
                    >
<select
                        v-model="actionFilter"
                        class="select"
                    >

                        <option value="all">
                            Все действия
                        </option>

                        <option value="create">
                            Создание
                        </option>

                        <option value="update">
                            Изменение
                        </option>

                        <option value="delete">
                            Удаление
                        </option>

                        <option value="archive">
                            Архивирование
                        </option>

                        <option value="block">
                            Блокировка
                        </option>

                    </select>
<select
                        v-model="entityFilter"
                        class="select"
                    >

                        <option value="all">
                            Все сущности
                        </option>

                        <option value="organization">
                            Организация
                        </option>

                        <option value="person">
                            Сотрудник
                        </option>

                        <option value="program">
                            Программа
                        </option>

                        <option value="group">
                            Группа
                        </option>

                        <option value="enrollment">
                            Обучение
                        </option>

                        <option value="education">
                            Образование
                        </option>

                        <option value="contract">
                            Договор
                        </option>

                        <option value="user">
                            Учетная запись
                        </option>

                    </select>
<button
                        type="submit"
                        class="btn btn-light"
                    >
                        Найти
                    </button>

                </div>

            </form>
<div
                v-if="error"
                class="error"
            >
                {{ error }}
            </div>
<div class="card">

                <div class="card-head">

                    <div class="card-title">
                        Журнал действий
                    </div>

                    <div class="muted">
                        Последние действия пользователей
                    </div>

                </div>


                <table class="table">

                    <thead class="thead">

                        <tr>

                            <th class="th">
                                Дата и время
                            </th>

                            <th class="th">
                                Пользователь
                            </th>

                            <th class="th">
                                Объект
                            </th>

                            <th class="th">
                                Запись
                            </th>

                            <th class="th">
                                Действие
                            </th>

                        </tr>

                    </thead>


                    <tbody>
<tr v-if="loading">

                            <td
                                colspan="5"
                                class="empty"
                            >
                                Загрузка журнала...
                            </td>

                        </tr>
<tr
                            v-else-if="logs.length === 0"
                        >

                            <td
                                colspan="5"
                                class="empty"
                            >
                                Записей не найдено
                            </td>

                        </tr>
<tr
                            v-for="log in logs"
                            :key="log.id"
                            class="row"
                        >
<td class="cell date">
                                {{ formatDate(log.created_at) }}
                            </td>
<td class="cell">

                                <div class="card-title">
                                    {{ log.user_login || '-' }}
                                </div>

                                <div
                                    v-if="log.user_name"
                                    class="muted"
                                >
                                    {{ log.user_name }}
                                </div>

                            </td>
<td class="cell text">
                                {{ log.entity_name || log.entity_type || '-' }}
                            </td>
<td class="cell text">
                                #{{ log.entity_id }}
                            </td>
<td class="cell">

                                <span
                                    :class="actionClass(log.action)"
                                    class="badge"
                                >
                                    {{ log.action || '-' }}
                                </span>

                            </td>

                        </tr>

                    </tbody>

                </table>
<div class="card-foot">

                    <div class="text-xs text-slate-500">
                        Найдено: {{ logs.length }}
                    </div>

                </div>

            </div>

        </div>

    </AppLayout>
</template>