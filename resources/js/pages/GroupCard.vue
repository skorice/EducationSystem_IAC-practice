<script setup>
import { ref, onMounted } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/group-card.css'

const page = usePage()

const group = ref(null)
const programs = ref([])
const people = ref([])

const loading = ref(true)
const saving = ref(false)
const adding = ref(false)
const updatingEnrollmentId = ref(null)

const error = ref('')
const editMode = ref(false)
const showAddPerson = ref(false)
const educationWarning = ref(null)

const selectedPerson = ref('')

const form = ref({
    group_name: '',
    program_id: '',
    start_date: '',
    end_date: '',
    status: 'Набор',
    note: '',
})

const loadGroup = async () => {
    loading.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/groups/${page.props.id}`
        )

        if (!response.ok) {
            throw new Error('Группа не найдена')
        }

        group.value = await response.json()

        fillForm()

    } catch (err) {
        console.error(err)
        error.value = 'Не удалось загрузить группу'
    } finally {
        loading.value = false
    }
}

const loadPrograms = async () => {
    try {
        const response = await fetch('/api/group-programs')

        if (!response.ok) {
            throw new Error('Ошибка загрузки программ')
        }

        programs.value = await response.json()

    } catch (err) {
        console.error(err)
    }
}

const loadPeople = async () => {
    try {
        const response = await fetch('/api/groups-people')

        if (!response.ok) {
            throw new Error('Ошибка загрузки сотрудников')
        }

        people.value = await response.json()

    } catch (err) {
        console.error(err)
    }
}

const fillForm = () => {
    form.value = {
        group_name: group.value.group_name || '',
        program_id: group.value.program_id || '',
        start_date: group.value.start_date
            ? String(group.value.start_date).slice(0, 10)
            : '',
        end_date: group.value.end_date
            ? String(group.value.end_date).slice(0, 10)
            : '',
        status: group.value.status || 'Набор',
        note: group.value.note || '',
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

const saveGroup = async () => {
    error.value = ''

    if (!form.value.group_name.trim()) {
        error.value = 'Укажите название группы'
        return
    }

    if (!form.value.program_id) {
        error.value = 'Выберите программу'
        return
    }

    if (!form.value.start_date) {
        error.value = 'Укажите дату начала'
        return
    }

    if (
        form.value.end_date &&
        form.value.end_date < form.value.start_date
    ) {
        error.value =
            'Дата окончания не может быть раньше даты начала'

        return
    }

    saving.value = true

    try {
        const response = await fetch(
            `/api/groups/${page.props.id}`,
            {
                method: 'PUT',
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

                error.value = Array.isArray(firstError)
                    ? firstError[0]
                    : 'Проверьте данные'
            } else {
                error.value =
                    data.message ||
                    'Не удалось сохранить группу'
            }

            return
        }

        group.value = data
        editMode.value = false

        await loadGroup()

    } catch (err) {
        console.error(err)
        error.value = 'Ошибка соединения с сервером'
    } finally {
        saving.value = false
    }
}

const openAddPerson = async () => {
    selectedPerson.value = ''
    educationWarning.value = null
    showAddPerson.value = true
    await loadPeople()
}

const closeAddPerson = () => {
    if (adding.value) {
        return
    }

    showAddPerson.value = false
    selectedPerson.value = ''
    educationWarning.value = null
}

const addPerson = async (force = false) => {
    if (!selectedPerson.value) {
        return
    }

    adding.value = true
    error.value = ''

    if (!force) {
        educationWarning.value = null
    }

    try {
        const response = await fetch(
            `/api/groups/${page.props.id}/enroll`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(
                    force
                        ? {
                            person_id: selectedPerson.value,
                            force: true,
                        }
                        : {
                            person_id: selectedPerson.value,
                        }
                ),
            }
        )

        const data = await response.json()

        if (!response.ok) {
            if (data.education_warning) {
                educationWarning.value = data
                return
            }

            throw new Error(
                data.message ||
                'Не удалось зачислить сотрудника'
            )
        }

        educationWarning.value = null
        closeAddPerson()

        await loadGroup()

    } catch (err) {
        console.error(err)
        error.value = err.message
    } finally {
        adding.value = false
    }
}

const groupStatusClass = (status) => {
    if (status === 'Набор') return 'status-recruiting'
    if (status === 'Идет обучение') return 'status-active'
    if (status === 'Завершена') return 'status-done'
    return 'status-muted'
}

const requirementClass = (requirements) => {
    return requirements === 'Не требуется'
        ? 'requirement-default'
        : 'requirement-ok'
}

const formatDate = (date) => {
    if (!date) {
        return '-'
    }

    return String(date).slice(0, 10)
}

const updateEnrollment = async (enrollment, status) => {
    if (!status || status === enrollment.status) {
        return
    }

    if (status === 'Прошел обучение') {
        const confirmed = confirm(
            'Зафиксировать прохождение обучения? Дата прохождения будет установлена автоматически.'
        )

        if (!confirmed) {
            await loadGroup()
            return
        }
    }

    updatingEnrollmentId.value = enrollment.id
    error.value = ''

    try {
        const response = await fetch(
            `/api/groups/${page.props.id}/enroll/${enrollment.id}`,
            {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    status,
                }),
            }
        )

        const data = await response.json()

        if (!response.ok) {
            throw new Error(
                data.message ||
                'Не удалось изменить статус обучения'
            )
        }

        await loadGroup()

    } catch (err) {
        console.error(err)
        error.value = err.message
        await loadGroup()
    } finally {
        updatingEnrollmentId.value = null
    }
}

const removePerson = async (enrollmentId) => {
    const confirmed = confirm(
        'Исключить сотрудника из группы?'
    )

    if (!confirmed) {
        return
    }

    try {
        const response = await fetch(
            `/api/groups/${page.props.id}/enroll/${enrollmentId}`,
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
                'Не удалось исключить сотрудника'
            )
        }

        await loadGroup()

    } catch (err) {
        console.error(err)
        error.value = err.message
    }
}

const goBack = () => {
    router.visit('/groups')
}

onMounted(async () => {
    await Promise.all([
        loadGroup(),
        loadPrograms(),
    ])
})
</script>

<template>
    <AppLayout>
<div
            v-if="loading"
            class="group-loading"
        >
            Загрузка группы...
        </div>
<div
            v-else-if="error && !group"
            class="group-error-box"
        >

            <div class="group-error-text">
                {{ error }}
            </div>

            <button
                @click="goBack"
                class="group-back-link"
            >
                ← Вернуться к группам
            </button>

        </div>
<div
            v-else-if="group"
            class="group-page"
        >
<div>

                <button
                    @click="goBack"
                    class="group-back"
                >
                    ← Группы
                </button>


                <div class="group-head">

                    <div>

                        <h1 class="group-title">
                            {{ group.group_name }}
                        </h1>

                        <p class="group-subtitle">
                            {{ group.program?.program_name || '-' }}
                        </p>

                    </div>


                    <div
                        v-if="!editMode"
                        class="group-actions"
                    >

                        <button
                            @click="startEdit"
                            class="btn btn-primary"
                        >
                            Редактировать
                        </button>

                    </div>

                </div>

            </div>
<div
                v-if="error"
                class="group-error"
            >
                {{ error }}
            </div>
<div
                v-if="editMode"
                class="card"
            >

                <div class="card-head">
                    <div class="card-title">
                        Редактирование группы
                    </div>
                </div>


                <div class="form-grid">

                    <div class="span-2">

                        <label class="label">
                            Название группы *
                        </label>

                        <input
                            v-model="form.group_name"
                            type="text"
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


                <div class="form-foot">

                    <button
                        @click="cancelEdit"
                        :disabled="saving"
                        class="btn btn-light"
                    >
                        Отмена
                    </button>

                    <button
                        @click="saveGroup"
                        :disabled="saving"
                        class="btn btn-primary"
                    >
                        {{ saving ? 'Сохранение...' : 'Сохранить' }}
                    </button>

                </div>

            </div>
<template v-else>
<div class="card">

                    <div class="card-head">
                        <div class="card-title">
                            Основная информация
                        </div>
                    </div>


                    <div class="info-grid">

                        <div>
                            <div class="text-xs text-slate-500 mb-1">
                                Программа
                            </div>

                            <div class="text-sm text-slate-800">
                                {{ group.program?.program_name || '-' }}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500 mb-1">
                                Требование к образованию
                            </div>

                            <div
                                class="text-sm font-medium"
                                :class="requirementClass(group.program?.requirements)"
                            >
                                {{ group.program?.requirements || 'Не указано' }}
                            </div>
                        </div>


                        <div>
                            <div class="text-xs text-slate-500 mb-1">
                                Дата начала
                            </div>

                            <div class="text-sm text-slate-800">
                                {{
                                    group.start_date
                                        ? String(group.start_date).slice(0, 10)
                                        : '-'
                                }}
                            </div>
                        </div>


                        <div>
                            <div class="text-xs text-slate-500 mb-1">
                                Дата окончания
                            </div>

                            <div class="text-sm text-slate-800">
                                {{
                                    group.end_date
                                        ? String(group.end_date).slice(0, 10)
                                        : '-'
                                }}
                            </div>
                        </div>


                        <div>
                            <div class="text-xs text-slate-500 mb-1">
                                Статус
                            </div>

                            <span
                                :class="groupStatusClass(group.status)"
                                class="inline-flex px-2.5 py-1 rounded-md text-xs"
                            >
                                {{ group.status }}
                            </span>
                        </div>


                        <div>
                            <div class="text-xs text-slate-500 mb-1">
                                Обучающихся
                            </div>

                            <div class="text-sm text-slate-800">
                                {{ group.enrollments_count || 0 }}
                            </div>
                        </div>

                    </div>

                </div>
<div class="card">

                    <div class="card-head card-head-row">

                        <div>

                            <div class="card-title">
                                Обучающиеся
                            </div>

                            <div class="text-xs text-slate-500 mt-1">
                                Сотрудники, зачисленные в группу
                            </div>

                        </div>


                        <button
                            @click="openAddPerson"
                            class="btn btn-primary btn-small"
                        >
                            + Добавить сотрудника
                        </button>

                    </div>


                    <div
                        v-if="group.enrollments?.length"
                        class="table-wrap"
                    >

                        <table class="table">

                            <thead class="thead">

                                <tr>

                                    <th class="th">
                                        ФИО
                                    </th>

                                    <th class="th">
                                        Организация
                                    </th>

                                    <th class="th">
                                        Должность
                                    </th>

                                    <th class="th">
                                        Статус обучения
                                    </th>

                                    <th class="actions-col"></th>

                                </tr>

                            </thead>


                            <tbody>

                                <tr
                                    v-for="enrollment in group.enrollments"
                                    :key="enrollment.id"
                                    class="row"
                                >

                                    <td class="cell cell-dark">
                                        {{ enrollment.person?.last_name }}
                                        {{ enrollment.person?.first_name }}
                                        {{ enrollment.person?.middle_name || '' }}
                                    </td>

                                    <td class="cell cell-muted">
                                        {{
                                            enrollment.person?.organization?.short_name
                                            ||
                                            enrollment.person?.organization?.full_name
                                            ||
                                            'Без организации'
                                        }}
                                    </td>

                                    <td class="cell cell-muted">
                                        {{ enrollment.person?.proffesion || '-' }}
                                    </td>

                                    <td class="cell">

                                        <select
                                            :value="enrollment.status"
                                            :disabled="updatingEnrollmentId === enrollment.id"
                                            @change="updateEnrollment(enrollment, $event.target.value)"
                                            class="enroll-status"
                                        >
                                            <option value="Зачислен">
                                                Зачислен
                                            </option>

                                            <option value="Обучается">
                                                Обучается
                                            </option>

                                            <option value="Прошел обучение">
                                                Прошел обучение
                                            </option>

                                            <option value="Отчислен">
                                                Отчислен
                                            </option>
                                        </select>

                                        <div
                                            v-if="enrollment.completion_date"
                                            class="small-meta"
                                        >
                                            Прохождение:
                                            {{ formatDate(enrollment.completion_date) }}
                                        </div>

                                        <div
                                            v-if="enrollment.next_training_date"
                                            class="small-meta small-meta-ok"
                                        >
                                            Следующее:
                                            {{ formatDate(enrollment.next_training_date) }}
                                        </div>

                                    </td>

                                    <td class="actions">

                                        <button
                                            @click="removePerson(enrollment.id)"
                                            class="remove-btn"
                                        >
                                            ×
                                        </button>

                                    </td>

                                </tr>

                            </tbody>

                        </table>

                    </div>


                    <div
                        v-else
                        class="empty"
                    >
                        В группе пока нет зачисленных сотрудников
                    </div>

                </div>
<div class="card">

                    <div class="card-head">
                        <div class="card-title">
                            Примечание
                        </div>
                    </div>

                    <div class="card-body text">

                        <span v-if="group.note">
                            {{ group.note }}
                        </span>

                        <span
                            v-else
                            class="text-slate-400"
                        >
                            Примечание отсутствует
                        </span>

                    </div>

                </div>

            </template>

        </div>
<div
            v-if="showAddPerson"
            class="overlay"
            @click.self="closeAddPerson"
        >

            <div class="modal modal-small">

                <div class="modal-head">

                    <div>

                        <div class="modal-title">
                            Добавить сотрудника
                        </div>

                        <div class="group-subtitle">
                            Зачисление сотрудника в группу
                        </div>

                    </div>


                    <button
                        @click="closeAddPerson"
                        :disabled="adding"
                        class="w-8 h-8 rounded-md text-slate-400 hover:bg-slate-100"
                    >
                        ×
                    </button>

                </div>


                <div class="modal-body">

                    <div class="requirement-box">
                        <div class="text-xs text-slate-500 mb-1">
                            Требование программы к образованию
                        </div>

                        <div
                            class="text-sm font-medium"
                            :class="requirementClass(group.program?.requirements)"
                        >
                            {{ group.program?.requirements || 'Не указано' }}
                        </div>
                    </div>

                    <label class="label">
                        Сотрудник
                    </label>

                    <select
                        v-model="selectedPerson"
                        @change="educationWarning = null"
                        :disabled="adding"
                        class="field select-field field-focus"
                    >

                        <option value="">
                            Выберите сотрудника
                        </option>

                        <option
                            v-for="person in people"
                            :key="person.id"
                            :value="person.id"
                        >
                            {{ person.last_name }}
                            {{ person.first_name }}
                            {{ person.middle_name || '' }}
                            -
                            {{
                                person.organization?.short_name
                                ||
                                'Без организации'
                            }}
                        </option>

                    </select>

                    <div
                        v-if="educationWarning"
                        class="warning-box"
                    >
                        <div class="warning-title">
                            Образование не соответствует требованиям программы
                        </div>

                        <div class="warning-text">
                            Для программы требуется:
                            <span class="font-medium">
                                {{ educationWarning.required_education }}
                            </span>
                        </div>

                        <div class="warning-confirm">
                            Точно зачислить этого сотрудника несмотря на предупреждение?
                        </div>

                        <div class="warning-note">
                            Продолжение зачисления не отменяет предупреждение.
                        </div>
                    </div>

                </div>


                <div class="modal-foot">

                    <button
                        @click="closeAddPerson"
                        :disabled="adding"
                        class="btn btn-light"
                    >
                        Отмена
                    </button>

                    <button
                        v-if="educationWarning"
                        @click="addPerson(true)"
                        :disabled="adding || !selectedPerson"
                        class="btn btn-primary"
                    >
                        {{ adding ? 'Зачисление...' : 'Да, зачислить' }}
                    </button>

                    <button
                        v-else
                        @click="addPerson()"
                        :disabled="adding || !selectedPerson"
                        class="btn btn-primary"
                    >
                        {{ adding ? 'Зачисление...' : 'Зачислить' }}
                    </button>

                </div>

            </div>

        </div>

    </AppLayout>
</template>