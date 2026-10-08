<script setup>
import { ref, onMounted } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/person-card.css'

const page = usePage()

const person = ref(null)
const organizations = ref([])

const loading = ref(true)
const saving = ref(false)
const error = ref('')

const editMode = ref(false)

const showEducationForm = ref(false)
const educationSaving = ref(false)
const educationError = ref('')
const editingEducation = ref(null)
const educationFile = ref(null)

const educationForm = ref({
    education_level: '',
    institution_name: '',
    graduation_year: '',
    profession: '',
})

const form = ref({
    last_name: '',
    first_name: '',
    middle_name: '',
    birth_date: '',
    phone: '',
    email: '',
    organization_id: '',
    proffesion: '',
    status: 'Активен',
    dismissal_date: '',
})

const loadPerson = async () => {
    loading.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/people/${page.props.id}`
        )

        if (!response.ok) {
            throw new Error('Сотрудник не найден')
        }

        person.value = await response.json()

        fillForm()

    } catch (err) {
        console.error(err)
        error.value = 'Не удалось загрузить сотрудника'
    } finally {
        loading.value = false
    }
}

const loadOrganizations = async () => {
    try {
        const response = await fetch('/api/people-organizations')

        if (!response.ok) {
            throw new Error('Ошибка загрузки организаций')
        }

        organizations.value = await response.json()

    } catch (err) {
        console.error(err)
    }
}

const personStatusClass = (status) => {
    return status === 'Активен'
        ? 'person-status-active'
        : 'person-status-fired'
}

const enrollmentStatusClass = (status) => {
    if (status === 'Прошел обучение') return 'enroll-status-done'
    if (status === 'Отчислен') return 'enroll-status-fired'
    if (status === 'Обучается') return 'enroll-status-active'
    return 'enroll-status-default'
}

const formatDate = (date) => {
    if (!date) {
        return '-'
    }

    return String(date).slice(0, 10)
}

const getEducationDocumentUrl = (education) => {
    if (!education?.document_path) {
        return ''
    }

    const path = String(education.document_path)

    if (path.startsWith('http://') || path.startsWith('https://')) {
        return path
    }

    if (path.startsWith('/storage/')) {
        return path
    }

    return `/storage/${path.replace(/^\/+/, '')}`
}

const fillForm = () => {
    form.value = {
        last_name: person.value.last_name || '',
        first_name: person.value.first_name || '',
        middle_name: person.value.middle_name || '',
        birth_date: person.value.birth_date
            ? String(person.value.birth_date).slice(0, 10)
            : '',
        phone: person.value.phone || '',
        email: person.value.email || '',
        organization_id: person.value.organization_id || '',
        proffesion: person.value.proffesion || '',
        status: person.value.status || 'Активен',
        dismissal_date: person.value.dismissal_date
            ? String(person.value.dismissal_date).slice(0, 10)
            : '',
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

const savePerson = async () => {
    error.value = ''

    if (
        !form.value.last_name.trim() ||
        !form.value.first_name.trim()
    ) {
        error.value = 'Укажите фамилию и имя'
        return
    }

    if (
        form.value.status === 'Уволен' &&
        !form.value.dismissal_date
    ) {
        error.value = 'Укажите дату увольнения'
        return
    }

    saving.value = true

    try {
        const payload = {
            ...form.value,
            organization_id:
                form.value.organization_id || null,
            dismissal_date:
                form.value.status === 'Уволен'
                    ? form.value.dismissal_date
                    : null,
        }

        const response = await fetch(
            `/api/people/${page.props.id}`,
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
                    'Не удалось сохранить сотрудника'
            }

            return
        }

        person.value = data
        editMode.value = false

    } catch (err) {
        console.error(err)
        error.value = 'Ошибка соединения с сервером'
    } finally {
        saving.value = false
    }
}

const firePerson = async () => {
    const confirmed = confirm(
        `Уволить сотрудника ${person.value.last_name} ${person.value.first_name}?`
    )

    if (!confirmed) {
        return
    }

    saving.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/people/${page.props.id}`,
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
                data.message || 'Не удалось уволить сотрудника'
            )
        }

        await loadPerson()

    } catch (err) {
        console.error(err)
        error.value = err.message
    } finally {
        saving.value = false
    }
}

const resetEducationForm = () => {
    educationForm.value = {
        education_level: '',
        institution_name: '',
        graduation_year: '',
        profession: '',
    }

    educationFile.value = null
    editingEducation.value = null
    educationError.value = ''
}

const openEducationForm = (education = null) => {
    educationError.value = ''
    editingEducation.value = education

    if (education) {
        educationForm.value = {
            education_level: education.education_level || '',
            institution_name: education.institution_name || '',
            graduation_year: education.graduation_year || '',
            profession: education.profession || '',
        }
    } else {
        resetEducationForm()
    }

    educationFile.value = null
    showEducationForm.value = true
}

const closeEducationForm = () => {
    if (educationSaving.value) {
        return
    }

    showEducationForm.value = false
    resetEducationForm()
}

const onEducationFileChange = (event) => {
    educationFile.value = event.target.files?.[0] || null
}

const saveEducation = async () => {
    educationError.value = ''

    if (!educationForm.value.education_level) {
        educationError.value = 'Выберите уровень образования'
        return
    }

    educationSaving.value = true

    try {
        const data = new FormData()

        data.append(
            'education_level',
            educationForm.value.education_level
        )

        data.append(
            'institution_name',
            educationForm.value.institution_name || ''
        )

        data.append(
            'graduation_year',
            educationForm.value.graduation_year || ''
        )

        data.append(
            'profession',
            educationForm.value.profession || ''
        )

        if (educationFile.value) {
            data.append('document', educationFile.value)
        }

        const url = editingEducation.value
            ? `/api/educations/${editingEducation.value.id}`
            : `/api/people/${page.props.id}/educations`

        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
            },
            body: data,
        })

        const result = await response.json()

        if (!response.ok) {
            if (result.errors) {
                const firstError = Object.values(result.errors)[0]
                educationError.value = Array.isArray(firstError)
                    ? firstError[0]
                    : 'Проверьте введённые данные'
            } else {
                educationError.value =
                    result.message || 'Не удалось сохранить образование'
            }

            return
        }

        showEducationForm.value = false
        resetEducationForm()
        await loadPerson()

    } catch (err) {
        console.error(err)
        educationError.value = 'Ошибка соединения с сервером'
    } finally {
        educationSaving.value = false
    }
}

const deleteEducation = async (education) => {
    const confirmed = confirm(
        'Удалить эту запись об образовании?'
    )

    if (!confirmed) {
        return
    }

    educationError.value = ''

    try {
        const response = await fetch(
            `/api/educations/${education.id}`,
            {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                },
            }
        )

        const result = await response.json()

        if (!response.ok) {
            throw new Error(
                result.message || 'Не удалось удалить образование'
            )
        }

        await loadPerson()

    } catch (err) {
        console.error(err)
        educationError.value = err.message
    }
}

const goBack = () => {
    router.visit('/people')
}

onMounted(async () => {
    await Promise.all([
        loadPerson(),
        loadOrganizations(),
    ])
})
</script>

<template>
    <AppLayout>
<div
            v-if="loading"
            class="person-loading"
        >
            Загрузка сотрудника...
        </div>
<div
            v-else-if="error && !person"
            class="person-error-box"
        >

            <div class="person-error-text">
                {{ error }}
            </div>

            <button
                @click="goBack"
                class="person-back-link"
            >
                ← Вернуться к сотрудникам
            </button>

        </div>
<div
            v-else-if="person"
            class="person-page"
        >
<div>

                <button
                    @click="goBack"
                    class="person-back"
                >
                    ← Сотрудники
                </button>


                <div class="person-head">

                    <div>

                        <h1 class="person-title">
                            {{ person.last_name }}
                            {{ person.first_name }}
                            {{ person.middle_name || '' }}
                        </h1>

                        <div class="person-status-row">

                            <span
                                :class="personStatusClass(person.status)"
                                class="person-status"
                            >
                                {{ person.status }}
                            </span>

                            <span class="person-subtitle">
                                {{ person.proffesion || 'Должность не указана' }}
                            </span>

                        </div>

                    </div>
<div
                        v-if="!editMode"
                        class="person-actions"
                    >

                        <button
                            @click="startEdit"
                            class="person-btn person-btn-primary"
                        >
                            Редактировать
                        </button>

                        <button
                            v-if="person.status === 'Активен'"
                            @click="firePerson"
                            :disabled="saving"
                            class="person-btn person-btn-danger"
                        >
                            {{ saving ? 'Обработка...' : 'Уволить' }}
                        </button>

                    </div>

                </div>

            </div>
<div
                v-if="error"
                class="person-error"
            >
                {{ error }}
            </div>
<div
                v-if="editMode"
                class="person-card"
            >

                <div class="person-card-head">
                    <div class="person-card-title">
                        Редактирование сотрудника
                    </div>
                </div>


                <div class="person-form-grid">

                    <div>

                        <label class="person-label">
                            Фамилия *
                        </label>

                        <input
                            v-model="form.last_name"
                            type="text"
                            class="person-field"
                        >

                    </div>


                    <div>

                        <label class="person-label">
                            Имя *
                        </label>

                        <input
                            v-model="form.first_name"
                            type="text"
                            class="person-field"
                        >

                    </div>


                    <div>

                        <label class="person-label">
                            Отчество
                        </label>

                        <input
                            v-model="form.middle_name"
                            type="text"
                            class="person-field"
                        >

                    </div>


                    <div>

                        <label class="person-label">
                            Дата рождения
                        </label>

                        <input
                            v-model="form.birth_date"
                            type="date"
                            class="person-field"
                        >

                    </div>


                    <div>

                        <label class="person-label">
                            Телефон
                        </label>

                        <input
                            v-model="form.phone"
                            type="text"
                            class="person-field"
                        >

                    </div>


                    <div>

                        <label class="person-label">
                            Email
                        </label>

                        <input
                            v-model="form.email"
                            type="email"
                            class="person-field"
                        >

                    </div>


                    <div>

                        <label class="person-label">
                            Организация
                        </label>

                        <select
                            v-model="form.organization_id"
                            class="person-field person-select"
                        >

                            <option value="">
                                Без организации
                            </option>

                            <option
                                v-for="organization in organizations"
                                :key="organization.id"
                                :value="organization.id"
                            >
                                {{
                                    organization.short_name
                                    ||
                                    organization.full_name
                                }}
                            </option>

                        </select>

                    </div>


                    <div>

                        <label class="person-label">
                            Должность
                        </label>

                        <input
                            v-model="form.proffesion"
                            type="text"
                            class="person-field"
                        >

                    </div>


                    <div>

                        <label class="person-label">
                            Статус
                        </label>

                        <select
                            v-model="form.status"
                            class="person-field person-select"
                        >

                            <option value="Активен">
                                Активен
                            </option>

                            <option value="Уволен">
                                Уволен
                            </option>

                        </select>

                    </div>


                    <div v-if="form.status === 'Уволен'">

                        <label class="person-label">
                            Дата увольнения *
                        </label>

                        <input
                            v-model="form.dismissal_date"
                            type="date"
                            class="person-field"
                        >

                    </div>

                </div>


                <div class="person-form-foot">

                    <button
                        @click="cancelEdit"
                        :disabled="saving"
                        class="person-btn person-btn-light"
                    >
                        Отмена
                    </button>

                    <button
                        @click="savePerson"
                        :disabled="saving"
                        class="person-btn person-btn-primary"
                    >
                        {{ saving ? 'Сохранение...' : 'Сохранить' }}
                    </button>

                </div>

            </div>
<template v-else>
<div class="person-card">

                    <div class="person-card-head">
                        <div class="person-card-title">
                            Основная информация
                        </div>
                    </div>


                    <div class="person-info-grid">

                        <div>
                            <div class="person-meta-label">
                                Фамилия
                            </div>

                            <div class="person-value">
                                {{ person.last_name }}
                            </div>
                        </div>


                        <div>
                            <div class="person-meta-label">
                                Имя
                            </div>

                            <div class="person-value">
                                {{ person.first_name }}
                            </div>
                        </div>


                        <div>
                            <div class="person-meta-label">
                                Отчество
                            </div>

                            <div class="person-value">
                                {{ person.middle_name || '-' }}
                            </div>
                        </div>


                        <div>
                            <div class="person-meta-label">
                                Дата рождения
                            </div>

                            <div class="person-value">
                                {{
                                    person.birth_date
                                        ? String(person.birth_date).slice(0, 10)
                                        : '-'
                                }}
                            </div>
                        </div>


                        <div>
                            <div class="person-meta-label">
                                Должность
                            </div>

                            <div class="person-value">
                                {{ person.proffesion || '-' }}
                            </div>
                        </div>


                        <div>
                            <div class="person-meta-label">
                                Организация
                            </div>

                            <div class="person-value">
                                {{
                                    person.organization?.short_name
                                    ||
                                    person.organization?.full_name
                                    ||
                                    'Без организации'
                                }}
                            </div>
                        </div>

                    </div>

                </div>
<div class="person-card">

                    <div class="person-card-head">
                        <div class="person-card-title">
                            Контактные данные
                        </div>
                    </div>


                    <div class="person-two-grid">

                        <div>
                            <div class="person-meta-label">
                                Телефон
                            </div>

                            <div class="person-value">
                                {{ person.phone || '-' }}
                            </div>
                        </div>


                        <div>
                            <div class="person-meta-label">
                                Email
                            </div>

                            <div class="person-value">
                                {{ person.email || '-' }}
                            </div>
                        </div>

                    </div>

                </div>
<div class="person-card">

                    <div class="person-card-head">
                        <div class="person-card-title">
                            Статус
                        </div>
                    </div>


                    <div class="person-two-grid">

                        <div>
                            <div class="person-meta-label">
                                Текущий статус
                            </div>

                            <span
                                :class="personStatusClass(person.status)"
                                class="person-status"
                            >
                                {{ person.status }}
                            </span>
                        </div>


                        <div>
                            <div class="person-meta-label">
                                Дата увольнения
                            </div>

                            <div class="person-value">
                                {{
                                    person.dismissal_date
                                        ? String(person.dismissal_date).slice(0, 10)
                                        : '-'
                                }}
                            </div>
                        </div>

                    </div>

                </div>
<div class="person-card">

                    <div class="person-card-head person-card-head-wide">

                        <div>
                            <div class="person-card-title">
                                Образование
                            </div>

                            <div class="person-meta">
                                Сведения об образовании сотрудника
                            </div>
                        </div>

                        <div class="person-inline">
                            <div class="person-subtitle">
                                {{ person.educations?.length || 0 }}
                            </div>

                            <button
                                @click="openEducationForm()"
                                class="person-btn person-btn-small person-btn-primary"
                            >
                                + Добавить образование
                            </button>
                        </div>

                    </div>

                    <div
                        v-if="showEducationForm"
                        class="person-upload-head"
                    >

                        <div class="person-upload-title">
                            {{ editingEducation ? 'Редактирование образования' : 'Новое образование' }}
                        </div>

                        <div
                            v-if="educationError"
                            class="person-form-error"
                        >
                            {{ educationError }}
                        </div>

                        <div class="person-education-grid">

                            <div>
                                <label class="person-label">
                                    Уровень образования *
                                </label>

                                <select
                                    v-model="educationForm.education_level"
                                    class="person-field person-select"
                                >
                                    <option value="">
                                        Выберите уровень
                                    </option>
                                    <option value="Высшее">
                                        Высшее
                                    </option>
                                    <option value="Средне-профессиональное">
                                        Средне-профессиональное
                                    </option>
                                    <option value="Среднее общее">
                                        Среднее общее
                                    </option>
                                    <option value="Иное">
                                        Иное
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="person-label">
                                    Учебное заведение
                                </label>

                                <input
                                    v-model="educationForm.institution_name"
                                    type="text"
                                    class="person-field"
                                >
                            </div>

                            <div>
                                <label class="person-label">
                                    Год окончания
                                </label>

                                <input
                                    v-model="educationForm.graduation_year"
                                    type="number"
                                    min="1900"
                                    max="2100"
                                    class="person-field"
                                >
                            </div>

                            <div>
                                <label class="person-label">
                                    Специальность / направление
                                </label>

                                <input
                                    v-model="educationForm.profession"
                                    type="text"
                                    class="person-field"
                                >
                            </div>

                            <div class="person-span-2">
                                <label class="person-label">
                                    Документ об образовании
                                </label>

                                <input
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    @change="onEducationFileChange"
                                    class="person-field person-file"
                                >

                                <div class="person-help">
                                    PDF, JPG или PNG, до 10 МБ
                                </div>
                            </div>

                        </div>

                        <div class="person-modal-actions">
                            <button
                                @click="closeEducationForm"
                                :disabled="educationSaving"
                                class="person-btn person-btn-light"
                            >
                                Отмена
                            </button>

                            <button
                                @click="saveEducation"
                                :disabled="educationSaving"
                                class="person-btn person-btn-primary"
                            >
                                {{ educationSaving ? 'Сохранение...' : 'Сохранить' }}
                            </button>
                        </div>

                    </div>

                    <div
                        v-if="person.educations?.length"
                        class="person-table-wrap"
                    >

                        <table class="person-table">

                            <thead class="person-thead">
                                <tr>
                                    <th class="person-th">
                                        Уровень
                                    </th>
                                    <th class="person-th">
                                        Учебное заведение
                                    </th>
                                    <th class="person-th">
                                        Год окончания
                                    </th>
                                    <th class="person-th">
                                        Специальность
                                    </th>
                                    <th class="person-th">
                                        Документ
                                    </th>
                                    <th class="person-th person-th-right">
                                        Действия
                                    </th>
                                </tr>
                            </thead>

                            <tbody>

                                <tr
                                    v-for="education in person.educations"
                                    :key="education.id"
                                    class="person-row"
                                >
                                    <td class="person-cell person-cell-dark">
                                        {{ education.education_level }}
                                    </td>

                                    <td class="person-cell person-cell-muted">
                                        {{ education.institution_name || '-' }}
                                    </td>

                                    <td class="person-cell person-cell-muted">
                                        {{ education.graduation_year || '-' }}
                                    </td>

                                    <td class="person-cell person-cell-muted">
                                        {{ education.profession || '-' }}
                                    </td>

                                    <td class="person-cell">
                                        <a
                                            v-if="education.document_path"
                                            :href="getEducationDocumentUrl(education)"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="person-back-link"
                                        >
                                            Открыть
                                        </a>

                                        <span
                                            v-else
                                            class="person-muted"
                                        >
                                            Нет документа
                                        </span>
                                    </td>

                                    <td class="person-actions">
                                        <div class="person-row-actions">
                                            <button
                                                @click="openEducationForm(education)"
                                                class="person-back-link"
                                            >
                                                Изменить
                                            </button>

                                            <button
                                                @click="deleteEducation(education)"
                                                class="person-delete-link"
                                            >
                                                Удалить
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                            </tbody>

                        </table>

                    </div>

                    <div
                        v-else
                        class="person-empty"
                    >
                        Сведения об образовании отсутствуют
                    </div>

                </div>
<div class="person-card">

                    <div class="person-card-head">

                        <div class="person-card-title">
                            История обучения
                        </div>

                        <div class="person-meta">
                            Программы, которые проходил сотрудник
                        </div>

                    </div>

                    <div
                        v-if="person.enrollments?.length"
                        class="person-table-wrap"
                    >

                        <table class="person-table">

                            <thead class="person-thead">

                                <tr>
                                    <th class="person-th">
                                        Программа
                                    </th>

                                    <th class="person-th">
                                        Группа
                                    </th>

                                    <th class="person-th">
                                        Дата начала
                                    </th>

                                    <th class="person-th">
                                        Дата прохождения
                                    </th>

                                    <th class="person-th">
                                        Статус
                                    </th>

                                    <th class="person-th">
                                        Следующее обучение
                                    </th>
                                </tr>

                            </thead>

                            <tbody>

                                <tr
                                    v-for="enrollment in person.enrollments"
                                    :key="enrollment.id"
                                    class="person-row"
                                >

                                    <td class="person-cell person-cell-dark">
                                        {{ enrollment.program?.program_name || '-' }}
                                    </td>

                                    <td class="person-cell person-cell-muted">
                                        {{ enrollment.group?.group_name || '-' }}
                                    </td>

                                    <td class="person-cell person-cell-muted">
                                        {{ formatDate(enrollment.group?.start_date) }}
                                    </td>

                                    <td class="person-cell person-cell-muted">
                                        {{ formatDate(enrollment.completion_date) }}
                                    </td>

                                    <td class="person-cell">
                                        <span
                                            :class="enrollmentStatusClass(enrollment.status)"
                                            class="person-status"
                                        >
                                            {{ enrollment.status }}
                                        </span>
                                    </td>

                                    <td class="person-cell person-cell-muted">
                                        {{ formatDate(enrollment.next_training_date) }}
                                    </td>

                                </tr>

                            </tbody>

                        </table>

                    </div>

                    <div
                        v-else
                        class="person-empty"
                    >
                        История обучения отсутствует
                    </div>

                </div>

            </template>

        </div>

    </AppLayout>
</template>