<script setup>
import { ref, onMounted } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/program-card.css'

const page = usePage()

const program = ref(null)
const loading = ref(true)
const saving = ref(false)
const error = ref('')

const editMode = ref(false)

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

const programStatusClass = (status) => {
    return status === 'Активна'
        ? 'program-status-active'
        : 'program-status-archive'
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

const loadProgram = async () => {
    loading.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/programs/${page.props.id}`
        )

        if (!response.ok) {
            throw new Error('Программа не найдена')
        }

        program.value = await response.json()

        fillForm()

    } catch (err) {
        console.error(err)
        error.value = 'Не удалось загрузить программу'
    } finally {
        loading.value = false
    }
}

const fillForm = () => {
    form.value = {
        program_name: program.value.program_name || '',
        description: program.value.description || '',
        price: program.value.price || '',
        requirements:
            program.value.requirements || 'Не требуется',
        periodicity:
            program.value.periodicity || 'Не требуется',
        periodicity_months:
            program.value.periodicity_months || '',
        notification_advance_days:
            program.value.notification_advance_days || 60,
        duration: program.value.duration || '',
        status: program.value.status || 'Активна',
    }
}

const startEdit = () => {
    fillForm()
    error.value = ''
    editMode.value = true
}

const cancelEdit = () => {
    fillForm()
    error.value = ''
    editMode.value = false
}

const saveProgram = async () => {
    error.value = ''

    if (!form.value.program_name.trim()) {
        error.value = 'Укажите название программы'
        return
    }

    if (
        form.value.price === '' ||
        Number(form.value.price) < 0
    ) {
        error.value = 'Укажите стоимость программы'
        return
    }

    if (
        form.value.notification_advance_days === '' ||
        Number(form.value.notification_advance_days) < 1
    ) {
        error.value = 'Укажите заблаговременность уведомления'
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
            `/api/programs/${page.props.id}`,
            {
                method: 'PUT',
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

                error.value = Array.isArray(firstError)
                    ? firstError[0]
                    : 'Проверьте введённые данные'
            } else {
                error.value =
                    data.message ||
                    'Не удалось сохранить программу'
            }

            return
        }

        program.value = data
        editMode.value = false

    } catch (err) {
        console.error(err)
        error.value = 'Ошибка соединения с сервером'
    } finally {
        saving.value = false
    }
}

const archiveProgram = async () => {
    const confirmed = confirm(
        `Архивировать программу «${program.value.program_name}»?`
    )

    if (!confirmed) {
        return
    }

    saving.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/programs/${page.props.id}`,
            {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                },
            }
        )

        const data = await response.json()

        if (!response.ok) {
            throw new Error(
                data.message ||
                'Не удалось архивировать программу'
            )
        }

        router.visit('/programs')

    } catch (err) {
        console.error(err)
        error.value = err.message
    } finally {
        saving.value = false
    }
}

const goBack = () => {
    router.visit('/programs')
}

onMounted(() => {
    loadProgram()
})
</script>

<template>
    <AppLayout>
<div
            v-if="loading"
            class="program-loading"
        >
            Загрузка программы...
        </div>
<div
            v-else-if="error && !program"
            class="program-error-box"
        >

            <div class="program-error-text">
                {{ error }}
            </div>

            <button
                @click="goBack"
                class="program-back-link"
            >
                ← Вернуться к программам
            </button>

        </div>
<div
            v-else-if="program"
            class="program-page"
        >
<div>

                <button
                    @click="goBack"
                    class="program-back"
                >
                    ← Программы обучения
                </button>


                <div class="program-head">

                    <div>

                        <h1 class="program-title">
                            {{ program.program_name }}
                        </h1>

                        <div class="program-status-row">

                            <span
                                :class="programStatusClass(program.status)"
                                class="program-status"
                            >
                                {{ program.status }}
                            </span>

                            <span class="program-subtitle">
                                {{ formatPeriodicity(program) }}
                            </span>

                        </div>

                    </div>


                    <div
                        v-if="!editMode"
                        class="program-actions"
                    >

                        <button
                            @click="startEdit"
                            class="program-btn program-btn-primary"
                        >
                            Редактировать
                        </button>

                        <button
                            v-if="program.status === 'Активна'"
                            @click="archiveProgram"
                            :disabled="saving"
                            class="program-btn program-btn-danger"
                        >
                            {{ saving ? 'Архивирование...' : 'Архивировать' }}
                        </button>

                    </div>

                </div>

            </div>
<div
                v-if="error"
                class="program-error"
            >
                {{ error }}
            </div>
<div
                v-if="editMode"
                class="program-card"
            >

                <div class="program-card-head">
                    <div class="program-card-title">
                        Редактирование программы
                    </div>
                </div>


                <div class="program-form-grid">
<div class="program-span-2">

                        <label class="program-label">
                            Название программы *
                        </label>

                        <input
                            v-model="form.program_name"
                            type="text"
                            class="program-field"
                        >

                    </div>
<div>

                        <label class="program-label">
                            Стоимость за человека *
                        </label>

                        <input
                            v-model="form.price"
                            type="number"
                            min="0"
                            step="0.01"
                            class="program-field"
                        >

                    </div>
<div>

                        <label class="program-label">
                            Требование к образованию
                        </label>

                        <select
                            v-model="form.requirements"
                            class="program-field program-select"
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

                        <label class="program-label">
                            Периодичность
                        </label>

                        <select
                            v-model="form.periodicity"
                            class="program-field program-select"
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

                        <label class="program-label">
                            Количество месяцев *
                        </label>

                        <input
                            v-model="form.periodicity_months"
                            type="number"
                            min="1"
                            placeholder="Например, 18"
                            class="program-field"
                        >

                    </div>
<div>

                        <label class="program-label">
                            Заблаговременность уведомления, дней *
                        </label>

                        <input
                            v-model="form.notification_advance_days"
                            type="number"
                            min="1"
                            placeholder="60"
                            class="program-field"
                        >

                        <div class="program-help">
                            Например: 60, 90 или 120 дней
                        </div>

                    </div>
<div>

                        <label class="program-label">
                            Длительность, дней
                        </label>

                        <input
                            v-model="form.duration"
                            type="number"
                            min="1"
                            class="program-field"
                        >

                    </div>
<div>

                        <label class="program-label">
                            Статус
                        </label>

                        <select
                            v-model="form.status"
                            class="program-field program-select"
                        >

                            <option value="Активна">
                                Активна
                            </option>

                            <option value="Архив">
                                Архив
                            </option>

                        </select>

                    </div>
<div class="program-span-2">

                        <label class="program-label">
                            Описание
                        </label>

                        <textarea
                            v-model="form.description"
                            rows="4"
                            class="program-field program-textarea"
                        ></textarea>

                    </div>

                </div>
<div class="program-form-foot">

                    <button
                        @click="cancelEdit"
                        :disabled="saving"
                        class="program-btn program-btn-light"
                    >
                        Отмена
                    </button>

                    <button
                        @click="saveProgram"
                        :disabled="saving"
                        class="program-btn program-btn-primary"
                    >
                        {{ saving ? 'Сохранение...' : 'Сохранить' }}
                    </button>

                </div>

            </div>
<template v-else>
<div class="program-card">

                    <div class="program-card-head">
                        <div class="program-card-title">
                            Основная информация
                        </div>
                    </div>


                    <div class="program-info-grid">

                        <div>
                            <div class="program-meta-label">
                                Стоимость
                            </div>

                            <div class="program-value">
                                {{
                                    Number(program.price).toLocaleString(
                                        'ru-RU'
                                    )
                                }}
                                ₽
                            </div>
                        </div>


                        <div>
                            <div class="program-meta-label">
                                Требование к образованию
                            </div>

                            <div class="program-value">
                                {{ program.requirements || '-' }}
                            </div>
                        </div>


                        <div>
                            <div class="program-meta-label">
                                Периодичность
                            </div>

                            <div class="program-value">
                                {{ formatPeriodicity(program) }}
                            </div>
                        </div>


                        <div>
                            <div class="program-meta-label">
                                Заблаговременность уведомления
                            </div>

                            <div class="program-value">
                                {{ program.notification_advance_days || 60 }} дней
                            </div>
                        </div>


                        <div>
                            <div class="program-meta-label">
                                Длительность
                            </div>

                            <div class="program-value">
                                {{
                                    program.duration
                                        ? `${program.duration} дней`
                                        : '-'
                                }}
                            </div>
                        </div>


                        <div>
                            <div class="program-meta-label">
                                Статус
                            </div>

                            <span
                                :class="programStatusClass(program.status)"
                                class="program-status"
                            >
                                {{ program.status }}
                            </span>
                        </div>

                    </div>

                </div>
<div class="program-card">

                    <div class="program-card-head">
                        <div class="program-card-title">
                            Описание
                        </div>
                    </div>


                    <div class="program-description">

                        <span v-if="program.description">
                            {{ program.description }}
                        </span>

                        <span
                            v-else
                            class="program-muted"
                        >
                            Описание отсутствует
                        </span>

                    </div>

                </div>

            </template>

        </div>

    </AppLayout>
</template>