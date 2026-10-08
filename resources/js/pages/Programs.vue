<script setup>
import { ref, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/programs.css'

const programs = ref([])

const loading = ref(true)
const saving = ref(false)

const searchText = ref('')
const statusFilter = ref('all')
const requirementsFilter = ref('all')

const showCreateForm = ref(false)
const formError = ref('')

const form = ref({
    program_name: '',
    description: '',
    price: '',
    requirements: 'Не требуется',
    periodicity: 'Не требуется',
    periodicity_months: '',
    notification_advance_days: 60,
    duration: '',
    status: 'Активна',
})

const openProgram = (id) => {
    router.visit(`/programs/${id}`)
}

const formatPeriodicity = (program) => {
    if (
        program.periodicity === 'Произвольный срок (в месяцах)'
        && program.periodicity_months
    ) {
        return `Произвольный срок - ${program.periodicity_months} мес.`
    }

    return program.periodicity || '-'
}

const loadPrograms = async () => {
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

        if (requirementsFilter.value !== 'all') {
            params.set(
                'requirements',
                requirementsFilter.value
            )
        }

        const query = params.toString()

        const response = await fetch(
            query
                ? `/api/programs?${query}`
                : '/api/programs'
        )

        if (!response.ok) {
            throw new Error('Ошибка загрузки программ')
        }

        programs.value = await response.json()

    } catch (error) {
        console.error(error)
        programs.value = []
    } finally {
        loading.value = false
    }
}

const programStatusClass = (status) => {
    return status === 'Активна'
        ? 'status-active'
        : 'status-archive'
}

const applyFilters = () => {
    loadPrograms()
}

const resetForm = () => {
    form.value = {
        program_name: '',
        description: '',
        price: '',
        requirements: 'Не требуется',
        periodicity: 'Не требуется',
        periodicity_months: '',
        notification_advance_days: 60,
        duration: '',
        status: 'Активна',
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

const createProgram = async () => {
    formError.value = ''

    if (!form.value.program_name.trim()) {
        formError.value = 'Укажите название программы'
        return
    }

    if (
        form.value.price === '' ||
        Number(form.value.price) < 0
    ) {
        formError.value = 'Укажите стоимость программы'
        return
    }

    if (
        form.value.periodicity === 'Произвольный срок (в месяцах)' &&
        (
            form.value.periodicity_months === '' ||
            Number(form.value.periodicity_months) < 1
        )
    ) {
        formError.value = 'Укажите количество месяцев'
        return
    }

    if (
        form.value.notification_advance_days === '' ||
        Number(form.value.notification_advance_days) < 1
    ) {
        formError.value = 'Укажите заблаговременность уведомления'
        return
    }

    saving.value = true

    try {
        const payload = {
            ...form.value,
            price: Number(form.value.price),
            periodicity_months:
                form.value.periodicity === 'Произвольный срок (в месяцах)'
                    ? Number(form.value.periodicity_months)
                    : null,
            notification_advance_days:
                Number(form.value.notification_advance_days),
            duration:
                form.value.duration === ''
                    ? null
                    : Number(form.value.duration),
        }

        const response = await fetch(
            '/api/programs',
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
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
                    'Не удалось создать программу'
            }

            return
        }

        showCreateForm.value = false
        resetForm()

        await loadPrograms()

    } catch (error) {
        console.error(error)

        formError.value =
            'Ошибка соединения с сервером'
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    loadPrograms()
})
</script>

<template>
    <AppLayout>

        <div class="programs-page">
<div class="programs-head">

                <div>

                    <h1 class="programs-title">
                        Программы обучения
                    </h1>

                    <p class="programs-subtitle">
                        Программы, требования и сроки повторного обучения
                    </p>

                </div>


                <button
                    @click="openCreateForm"
                    class="btn btn-primary"
                >
                    + Добавить программу
                </button>

            </div>
<form
                class="filters"
                @submit.prevent="applyFilters"
            >

                <div class="filter-row">

                    <input
                        v-model="searchText"
                        type="text"
                        placeholder="Поиск по названию программы..."
                        class="search"
                    >


                    <select
                        v-model="statusFilter"
                        class="select select-status"
                    >

                        <option value="all">
                            Все статусы
                        </option>

                        <option value="active">
                            Активные
                        </option>

                        <option value="archive">
                            Архив
                        </option>

                    </select>


                    <select
                        v-model="requirementsFilter"
                        class="select select-requirements"
                    >

                        <option value="all">
                            Все требования
                        </option>

                        <option value="Не требуется">
                            Не требуется
                        </option>

                        <option value="Средне-профессиональное">
                            Средне-профессиональное
                        </option>

                        <option value="Высшее">
                            Высшее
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
                        Список программ
                    </div>

                    <div class="card-subtitle">
                        Найдено: {{ programs.length }}
                    </div>

                </div>


                <table class="table">

                    <thead class="thead">

                        <tr>

                            <th class="th">
                                Программа
                            </th>

                            <th class="th">
                                Стоимость
                            </th>

                            <th class="th">
                                Образование
                            </th>

                            <th class="th">
                                Повторное обучение
                            </th>

                            <th class="th">
                                Длительность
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
                                colspan="7"
                                class="empty"
                            >
                                Загрузка программ...
                            </td>

                        </tr>


                        <template v-else>
<tr
                                v-for="program in programs"
                                :key="program.id"
                                class="row"
                            >
<td class="cell">

                                    <div class="card-title">
                                        {{ program.program_name }}
                                    </div>

                                    <div
                                        v-if="program.description"
                                        class="description"
                                    >
                                        {{ program.description }}
                                    </div>

                                </td>
<td class="cell cell-value">
                                    {{
                                        Number(program.price).toLocaleString(
                                            'ru-RU'
                                        )
                                    }}
                                    ₽
                                </td>
<td class="cell cell-muted">
                                    {{ program.requirements || '-' }}
                                </td>
<td class="cell cell-muted">
                                    {{ formatPeriodicity(program) }}
                                </td>
<td class="cell cell-muted">

                                    <span v-if="program.duration">
                                        {{ program.duration }} дней
                                    </span>

                                    <span v-else>
                                        -
                                    </span>

                                </td>
<td class="cell">

                                    <span
                                        :class="programStatusClass(program.status)"
                                        class="status"
                                    >
                                        {{ program.status }}
                                    </span>

                                </td>
<td class="actions">

                                    <button
                                        @click="openProgram(program.id)"
                                        class="more"
                                    >
                                        ⋮
                                    </button>

                                </td>

                            </tr>
<tr v-if="programs.length === 0">

                                <td
                                    colspan="7"
                                    class="empty"
                                >
                                    Программы не найдены
                                </td>

                            </tr>

                        </template>

                    </tbody>

                </table>
<div class="foot">

                    <div class="meta">
                        Показано 1-{{ programs.length }}
                        из {{ programs.length }}
                    </div>

                    <div class="pages">

                        <button
                            class="page-btn page-muted"
                        >
                            ←
                        </button>

                        <button
                            class="page-btn page-active"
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
                class="modal"
            >
<div class="modal-head">

                    <div>

                        <div class="modal-title">
                            Добавить программу
                        </div>

                        <div class="programs-subtitle">
                            Заполните данные программы обучения
                        </div>

                    </div>


                    <button
                        @click="closeCreateForm"
                        :disabled="saving"
                        class="close"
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

                    <div class="col-span-2">

                        <label class="label">
                            Название программы *
                        </label>

                        <input
                            v-model="form.program_name"
                            type="text"
                            class="field"
                        >

                    </div>


                    <div>

                        <label class="label">
                            Стоимость за одного обучающегося *
                        </label>

                        <input
                            v-model="form.price"
                            type="number"
                            min="0"
                            step="0.01"
                            class="field"
                        >

                    </div>


                    <div>

                        <label class="label">
                            Требование к образованию
                        </label>

                        <select
                            v-model="form.requirements"
                            class="field select-field"
                        >

                            <option value="Не требуется">
                                Не требуется
                            </option>

                            <option value="Средне-профессиональное">
                                Средне-профессиональное
                            </option>

                            <option value="Высшее">
                                Высшее
                            </option>

                        </select>

                    </div>


                    <div>

                        <label class="label">
                            Периодичность
                        </label>

                        <select
                            v-model="form.periodicity"
                            class="field select-field"
                        >

                            <option value="Не требуется">
                                Не требуется
                            </option>

                            <option value="1 год">
                                1 год
                            </option>

                            <option value="3 года">
                                3 года
                            </option>

                            <option value="5 лет">
                                5 лет
                            </option>

                            <option value="Произвольный срок (в месяцах)">
                                Произвольный срок (в месяцах)
                            </option>

                        </select>

                    </div>


                    <div v-if="form.periodicity === 'Произвольный срок (в месяцах)'">

                        <label class="label">
                            Количество месяцев *
                        </label>

                        <input
                            v-model="form.periodicity_months"
                            type="number"
                            min="1"
                            placeholder="Например, 18"
                            class="field"
                        >

                    </div>


                    <div>

                        <label class="label">
                            Заблаговременность уведомления, дней *
                        </label>

                        <input
                            v-model="form.notification_advance_days"
                            type="number"
                            min="1"
                            placeholder="60"
                            class="field"
                        >

                        <div class="help">
                            Например: 60, 90 или 120 дней
                        </div>

                    </div>


                    <div>

                        <label class="label">
                            Длительность, дней
                        </label>

                        <input
                            v-model="form.duration"
                            type="number"
                            min="1"
                            class="field"
                        >

                    </div>


                    <div>

                        <label class="label">
                            Статус
                        </label>

                        <select
                            v-model="form.status"
                            class="field select-field"
                        >

                            <option value="Активна">
                                Активна
                            </option>

                            <option value="Архив">
                                Архив
                            </option>

                        </select>

                    </div>


                    <div class="col-span-2">

                        <label class="label">
                            Описание
                        </label>

                        <textarea
                            v-model="form.description"
                            rows="4"
                            class="field textarea"
                        ></textarea>

                    </div>

                </div>
<div class="form-foot">

                    <button
                        @click="closeCreateForm"
                        :disabled="saving"
                        class="btn btn-light"
                    >
                        Отмена
                    </button>

                    <button
                        @click="createProgram"
                        :disabled="saving"
                        class="btn btn-primary"
                    >
                        {{ saving ? 'Создание...' : 'Создать программу' }}
                    </button>

                </div>

            </div>

        </div>

    </AppLayout>
</template>