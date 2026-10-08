<script setup>
import { ref, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/groups.css'

const groups = ref([])
const programs = ref([])

const loading = ref(true)
const saving = ref(false)

const searchText = ref('')
const programFilter = ref('all')
const statusFilter = ref('all')

const showCreateForm = ref(false)
const formError = ref('')

const form = ref({
    group_name: '',
    program_id: '',
    start_date: '',
    end_date: '',
    status: 'Набор',
    note: '',
})

const openGroup = (id) => {
    window.location.href = `/groups/${id}`
}

const loadGroups = async () => {
    loading.value = true

    try {
        const params = new URLSearchParams()

        if (searchText.value.trim()) {
            params.set(
                'search',
                searchText.value.trim()
            )
        }

        if (programFilter.value !== 'all') {
            params.set(
                'program_id',
                programFilter.value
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
                ? `/api/groups?${query}`
                : '/api/groups'
        )

        if (!response.ok) {
            throw new Error('Ошибка загрузки групп')
        }

        groups.value = await response.json()

    } catch (error) {
        console.error(error)
        groups.value = []
    } finally {
        loading.value = false
    }
}

const loadPrograms = async () => {
    try {
        const response = await fetch(
            '/api/group-programs'
        )

        if (!response.ok) {
            throw new Error('Ошибка загрузки программ')
        }

        programs.value = await response.json()

    } catch (error) {
        console.error(error)
    }
}

const groupStatusClass = (status) => {
    if (status === 'Набор') return 'status-recruiting'
    if (status === 'Идет обучение') return 'status-active'
    if (status === 'Завершена') return 'status-done'
    return 'status-muted'
}

const applyFilters = () => {
    loadGroups()
}


const exportXlsx = () => {
    const params = new URLSearchParams()

    if (searchText.value.trim()) {
        params.set(
            'search',
            searchText.value.trim()
        )
    }

    if (programFilter.value !== 'all') {
        params.set(
            'program_id',
            programFilter.value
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
        ? `/api/groups/export/xlsx?${query}`
        : '/api/groups/export/xlsx'
}

const resetForm = () => {
    form.value = {
        group_name: '',
        program_id: '',
        start_date: '',
        end_date: '',
        status: 'Набор',
        note: '',
    }

    formError.value = ''
}

const openCreateForm = () => {
    resetForm()
    showCreateForm.value = true
}

const closeCreateForm = () => {
    if (saving.value) {
        return
    }

    showCreateForm.value = false
    resetForm()
}

const createGroup = async () => {
    formError.value = ''

    if (!form.value.group_name.trim()) {
        formError.value = 'Укажите название группы'
        return
    }

    if (!form.value.program_id) {
        formError.value = 'Выберите программу'
        return
    }

    if (!form.value.start_date) {
        formError.value = 'Укажите дату начала обучения'
        return
    }

    if (
        form.value.end_date &&
        form.value.end_date < form.value.start_date
    ) {
        formError.value =
            'Дата окончания не может быть раньше даты начала'
        return
    }

    saving.value = true

    try {
        const response = await fetch(
            '/api/groups',
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(form.value),
            }
        )

        const data = await response.json()

        if (!response.ok) {

            if (data.errors) {
                const firstError =
                    Object.values(data.errors)[0]

                formError.value =
                    Array.isArray(firstError)
                        ? firstError[0]
                        : 'Проверьте введённые данные'
            } else {
                formError.value =
                    data.message ||
                    'Не удалось создать группу'
            }

            return
        }

        showCreateForm.value = false
        resetForm()

        await loadGroups()

    } catch (error) {
        console.error(error)

        formError.value =
            'Ошибка соединения с сервером'
    } finally {
        saving.value = false
    }
}

onMounted(async () => {
    await Promise.all([
        loadGroups(),
        loadPrograms(),
    ])
})
</script>

<template>
    <AppLayout>

        <div class="group-page">
<div class="head">

                <div>
                    <h1 class="group-title">
                        Группы
                    </h1>

                    <p class="group-subtitle">
                        Группы обучения и список зачисленных сотрудников
                    </p>
                </div>

                <div class="head-actions">
                    <button
                        @click="exportXlsx"
                        class="btn btn-light"
                    >
                        Скачать XLSX
                    </button>

                    <button
                        @click="openCreateForm"
                        class="btn btn-primary"
                    >
                        + Создать группу
                    </button>
                </div>

            </div>
<form
                class="filters"
                @submit.prevent="applyFilters"
            >

                <div class="filter-row">

                    <input
                        v-model="searchText"
                        type="text"
                        placeholder="Поиск по названию группы..."
                        class="search"
                    >


                    <select
                        v-model="programFilter"
                        class="select select-program"
                    >

                        <option value="all">
                            Все программы
                        </option>

                        <option
                            v-for="program in programs"
                            :key="program.id"
                            :value="program.id"
                        >
                            {{ program.program_name }}
                        </option>

                    </select>


                    <select
                        v-model="statusFilter"
                        class="select select-status"
                    >

                        <option value="all">
                            Все статусы
                        </option>

                        <option value="Набор">
                            Набор
                        </option>

                        <option value="Идет обучение">
                            Идет обучение
                        </option>

                        <option value="Завершена">
                            Завершена
                        </option>

                        <option value="Отменена">
                            Отменена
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
<div class="card">

                <div class="card-head">

                    <div class="card-title">
                        Список групп
                    </div>

                    <div class="text-xs text-slate-500 mt-1">
                        Найдено: {{ groups.length }}
                    </div>

                </div>


                <table class="table">

                    <thead class="thead">

                        <tr>

                            <th class="th">
                                Группа
                            </th>

                            <th class="th">
                                Программа
                            </th>

                            <th class="th">
                                Период обучения
                            </th>

                            <th class="text-center font-medium px-5 py-3">
                                Обучающиеся
                            </th>

                            <th class="th">
                                Статус
                            </th>

                            <th class="actions-col"></th>

                        </tr>

                    </thead>


                    <tbody>
<tr v-if="loading">

                            <td
                                colspan="6"
                                class="empty"
                            >
                                Загрузка групп...
                            </td>

                        </tr>


                        <template v-else>

                            <tr
                                v-for="group in groups"
                                :key="group.id"
                                class="row"
                            >
<td class="cell">

                                    <div class="card-title">
                                        {{ group.group_name }}
                                    </div>

                                </td>
<td class="cell cell-muted">
                                    {{ group.program?.program_name || '-' }}
                                </td>
<td class="cell">

                                    <div class="text-slate-700">
                                        {{
                                            group.start_date
                                                ? String(group.start_date).slice(0, 10)
                                                : '-'
                                        }}
                                    </div>

                                    <div
                                        v-if="group.end_date"
                                        class="text-xs text-slate-500 mt-1"
                                    >
                                        до
                                        {{ String(group.end_date).slice(0, 10) }}
                                    </div>

                                </td>
<td class="cell cell-center">

                                    <span
                                        class="count"
                                    >
                                        {{ group.enrollments_count || 0 }}
                                    </span>

                                </td>
<td class="cell">

                                    <span
                                        :class="groupStatusClass(group.status)"
                                        class="inline-flex px-2.5 py-1 rounded-md text-xs"
                                    >
                                        {{ group.status }}
                                    </span>

                                </td>
<td class="actions">

                                    <button
                                        @click="openGroup(group.id)"
                                        class="w-8 h-8 rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition"
                                    >
                                        ⋮
                                    </button>

                                </td>

                            </tr>
<tr v-if="groups.length === 0">

                                <td
                                    colspan="6"
                                    class="empty"
                                >
                                    Группы не найдены
                                </td>

                            </tr>

                        </template>

                    </tbody>

                </table>
<div class="foot">

                    <div class="text-xs text-slate-500">
                        Показано 1-{{ groups.length }}
                        из {{ groups.length }}
                    </div>

                    <div class="pages">

                        <button
                            class="page-btn page-muted"
                        >
                            ←
                        </button>

                        <button
                            class="px-3 py-1.5 bg-[#0b4a3f] text-white rounded-md text-sm"
                        >
                            1
                        </button>

                        <button
                            class="page-btn page-muted"
                        >
                            →
                        </button>

                    </div>

                </div>

            </div>

        </div>
<div
            v-if="showCreateForm"
            class="overlay"
            @click.self="closeCreateForm"
        >

            <div
                class="w-full max-w-2xl bg-white rounded-xl shadow-xl"
            >
<div class="modal-head">

                    <div>

                        <div class="modal-title">
                            Создать группу
                        </div>

                        <div class="group-subtitle">
                            Укажите программу и период обучения
                        </div>

                    </div>


                    <button
                        @click="closeCreateForm"
                        :disabled="saving"
                        class="w-8 h-8 rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                    >
                        ×
                    </button>

                </div>
<div
                    v-if="formError"
                    class="form-error"
                >
                    {{ formError }}
                </div>
<div class="form-grid">
<div class="span-2">

                        <label class="label">
                            Название группы *
                        </label>

                        <input
                            v-model="form.group_name"
                            type="text"
                            placeholder="ОТ-2026-03"
                            class="field field-focus"
                        >

                    </div>
<div class="span-2">

                        <label class="label">
                            Программа *
                        </label>

                        <select
                            v-model="form.program_id"
                            class="field select-field field-focus"
                        >

                            <option value="">
                                Выберите программу
                            </option>

                            <option
                                v-for="program in programs"
                                :key="program.id"
                                :value="program.id"
                            >
                                {{ program.program_name }}
                            </option>

                        </select>

                    </div>
<div>

                        <label class="label">
                            Дата начала *
                        </label>

                        <input
                            v-model="form.start_date"
                            type="date"
                            class="field field-focus"
                        >

                    </div>
<div>

                        <label class="label">
                            Дата окончания
                        </label>

                        <input
                            v-model="form.end_date"
                            type="date"
                            class="field field-focus"
                        >

                    </div>
<div>

                        <label class="label">
                            Статус
                        </label>

                        <select
                            v-model="form.status"
                            class="field select-field field-focus"
                        >

                            <option value="Набор">
                                Набор
                            </option>

                            <option value="Идет обучение">
                                Идет обучение
                            </option>

                            <option value="Завершена">
                                Завершена
                            </option>

                            <option value="Отменена">
                                Отменена
                            </option>

                        </select>

                    </div>
<div class="span-2">

                        <label class="label">
                            Примечание
                        </label>

                        <textarea
                            v-model="form.note"
                            rows="3"
                            class="field textarea field-focus"
                        ></textarea>

                    </div>

                </div>
<div class="modal-foot">

                    <button
                        @click="closeCreateForm"
                        :disabled="saving"
                        class="btn btn-light"
                    >
                        Отмена
                    </button>

                    <button
                        @click="createGroup"
                        :disabled="saving"
                        class="btn btn-primary"
                    >
                        {{ saving ? 'Создание...' : 'Создать группу' }}
                    </button>

                </div>

            </div>

        </div>

    </AppLayout>
</template>