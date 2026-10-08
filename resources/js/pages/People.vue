<script setup>
import { ref, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/people.css'

const people = ref([])
const organizations = ref([])

const loading = ref(true)
const saving = ref(false)

const searchText = ref('')
const statusFilter = ref('all')
const organizationFilter = ref('all')

const showCreateForm = ref(false)
const formError = ref('')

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

const openPerson = (id) => {
    window.location.href = `/people/${id}`
}

const loadPeople = async () => {
    loading.value = true

    try {
        const params = new URLSearchParams()

        if (searchText.value.trim()) {
            params.set('search', searchText.value.trim())
        }

        if (statusFilter.value !== 'all') {
            params.set('status', statusFilter.value)
        }

        if (organizationFilter.value !== 'all') {
            params.set(
                'organization_id',
                organizationFilter.value
            )
        }

        const query = params.toString()

        const response = await fetch(
            query
                ? `/api/people?${query}`
                : '/api/people'
        )

        if (!response.ok) {
            throw new Error('Ошибка загрузки сотрудников')
        }

        people.value = await response.json()

    } catch (error) {
        console.error(error)
        people.value = []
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

    } catch (error) {
        console.error(error)
    }
}

const personStatusClass = (status) => {
    return status === 'Активен'
        ? 'people-status-active'
        : 'people-status-fired'
}

const applyFilters = () => {
    loadPeople()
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

    if (organizationFilter.value !== 'all') {
        params.set(
            'organization_id',
            organizationFilter.value
        )
    }

    const query = params.toString()

    window.location.href = query
        ? `/api/people/export/xlsx?${query}`
        : '/api/people/export/xlsx'
}

const resetForm = () => {
    form.value = {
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

const createPerson = async () => {
    formError.value = ''

    if (
        !form.value.last_name.trim() ||
        !form.value.first_name.trim()
    ) {
        formError.value =
            'Укажите фамилию и имя сотрудника'

        return
    }

    if (
        form.value.status === 'Уволен' &&
        !form.value.dismissal_date
    ) {
        formError.value =
            'Для уволенного сотрудника укажите дату увольнения'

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

        const response = await fetch('/api/people', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        })

        const data = await response.json()

        if (!response.ok) {

            if (data.errors) {
                const firstError =
                    Object.values(data.errors)[0]

                formError.value = Array.isArray(firstError)
                    ? firstError[0]
                    : 'Проверьте введённые данные'
            } else {
                formError.value =
                    data.message ||
                    'Не удалось создать сотрудника'
            }

            return
        }

        showCreateForm.value = false
        resetForm()

        await loadPeople()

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
        loadPeople(),
        loadOrganizations(),
    ])
})
</script>

<template>
    <AppLayout>

        <div class="people-page">
<div class="people-head">

                <div>

                    <h1 class="people-title">
                        Сотрудники
                    </h1>

                    <p class="people-subtitle">
                        Список сотрудников и физических лиц
                    </p>

                </div>


                <div class="people-head-actions">
                    <button
                        @click="exportXlsx"
                        class="people-btn people-btn-light"
                    >
                        Скачать XLSX
                    </button>

                    <button
                        @click="openCreateForm"
                        class="people-btn people-btn-primary"
                    >
                        + Добавить сотрудника
                    </button>
                </div>

            </div>
<form
                class="people-filters"
                @submit.prevent="applyFilters"
            >

                <div class="people-filter-row">

                    <input
                        v-model="searchText"
                        type="text"
                        placeholder="Поиск по ФИО, телефону или должности..."
                        class="people-search"
                    >


                    <select
                        v-model="organizationFilter"
                        class="people-select people-select-org"
                    >

                        <option value="all">
                            Все организации
                        </option>

                        <option value="none">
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


                    <select
                        v-model="statusFilter"
                        class="people-select people-select-status"
                    >

                        <option value="all">
                            Все статусы
                        </option>

                        <option value="active">
                            Активные
                        </option>

                        <option value="fired">
                            Уволенные
                        </option>

                    </select>


                    <button
                        type="submit"
                        class="people-btn people-btn-light"
                    >
                        Найти
                    </button>

                </div>

            </form>
<div class="people-card">

                <div class="people-card-head">

                    <div class="people-name">
                        Все сотрудники
                    </div>

                    <div class="people-muted">
                        Найдено: {{ people.length }}
                    </div>

                </div>


                <table class="people-table">

                    <thead class="people-thead">

                        <tr>

                            <th class="people-th">
                                ФИО
                            </th>

                            <th class="people-th">
                                Организация
                            </th>

                            <th class="people-th">
                                Должность
                            </th>

                            <th class="people-th">
                                Телефон
                            </th>

                            <th class="people-th">
                                Статус
                            </th>

                            <th class="people-actions-col"></th>

                        </tr>

                    </thead>


                    <tbody>
<tr v-if="loading">

                            <td
                                colspan="6"
                                class="people-empty"
                            >
                                Загрузка сотрудников...
                            </td>

                        </tr>


                        <template v-else>
<tr
                                v-for="person in people"
                                :key="person.id"
                                class="people-row"
                            >
<td class="people-cell">

                                    <div class="people-name">
                                        {{ person.last_name }}
                                        {{ person.first_name }}
                                        {{ person.middle_name || '' }}
                                    </div>

                                </td>
<td class="people-cell people-cell-muted">

                                    {{
                                        person.organization?.short_name
                                        ||
                                        person.organization?.full_name
                                        ||
                                        'Без организации'
                                    }}

                                </td>
<td class="people-cell people-cell-muted">
                                    {{ person.proffesion || '-' }}
                                </td>
<td class="people-cell people-cell-muted">
                                    {{ person.phone || '-' }}
                                </td>
<td class="people-cell">

                                    <span
                                        :class="personStatusClass(person.status)"
                                        class="people-status"
                                    >
                                        {{ person.status }}
                                    </span>

                                </td>
<td class="people-actions">

                                    <button
                                        @click="openPerson(person.id)"
                                        class="people-more"
                                    >
                                        ⋮
                                    </button>

                                </td>

                            </tr>
<tr v-if="people.length === 0">

                                <td
                                    colspan="6"
                                    class="people-empty"
                                >
                                    Сотрудники не найдены
                                </td>

                            </tr>

                        </template>

                    </tbody>

                </table>
<div class="people-foot">

                    <div class="people-meta">
                        Показано 1-{{ people.length }}
                        из {{ people.length }}
                    </div>

                    <div class="people-pages">

                        <button
                            class="people-page-btn people-page-muted"
                        >
                            ←
                        </button>

                        <button
                            class="people-page-btn people-page-active"
                        >
                            1
                        </button>

                        <button
                            class="people-page-btn people-page-muted"
                        >
                            →
                        </button>

                    </div>

                </div>

            </div>

        </div>
<div
            v-if="showCreateForm"
            class="people-overlay"
            @click.self="closeCreateForm"
        >

            <div
                class="people-modal"
            >
<div class="people-modal-head">

                    <div>

                        <div class="people-modal-title">
                            Добавить сотрудника
                        </div>

                        <div class="people-subtitle">
                            Заполните данные сотрудника
                        </div>

                    </div>


                    <button
                        @click="closeCreateForm"
                        :disabled="saving"
                        class="people-close"
                    >
                        ×
                    </button>

                </div>
<div
                    v-if="formError"
                    class="people-form-error"
                >
                    {{ formError }}
                </div>
<div class="people-form-grid">

                    <div>

                        <label class="people-label">
                            Фамилия *
                        </label>

                        <input
                            v-model="form.last_name"
                            type="text"
                            class="people-field people-field-focus"
                        >

                    </div>


                    <div>

                        <label class="people-label">
                            Имя *
                        </label>

                        <input
                            v-model="form.first_name"
                            type="text"
                            class="people-field people-field-focus"
                        >

                    </div>


                    <div>

                        <label class="people-label">
                            Отчество
                        </label>

                        <input
                            v-model="form.middle_name"
                            type="text"
                            class="people-field people-field-focus"
                        >

                    </div>


                    <div>

                        <label class="people-label">
                            Дата рождения
                        </label>

                        <input
                            v-model="form.birth_date"
                            type="date"
                            class="people-field people-field-focus"
                        >

                    </div>


                    <div>

                        <label class="people-label">
                            Телефон
                        </label>

                        <input
                            v-model="form.phone"
                            type="text"
                            class="people-field people-field-focus"
                        >

                    </div>


                    <div>

                        <label class="people-label">
                            Email
                        </label>

                        <input
                            v-model="form.email"
                            type="email"
                            class="people-field people-field-focus"
                        >

                    </div>


                    <div>

                        <label class="people-label">
                            Организация
                        </label>

                        <select
                            v-model="form.organization_id"
                            class="people-field people-select-field"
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

                        <label class="people-label">
                            Должность
                        </label>

                        <input
                            v-model="form.proffesion"
                            type="text"
                            class="people-field people-field-focus"
                        >

                    </div>


                    <div>

                        <label class="people-label">
                            Статус
                        </label>

                        <select
                            v-model="form.status"
                            class="people-field people-select-field"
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

                        <label class="people-label">
                            Дата увольнения *
                        </label>

                        <input
                            v-model="form.dismissal_date"
                            type="date"
                            class="people-field people-field-focus"
                        >

                    </div>

                </div>
<div class="people-form-foot">

                    <button
                        @click="closeCreateForm"
                        :disabled="saving"
                        class="people-btn people-btn-light"
                    >
                        Отмена
                    </button>

                    <button
                        @click="createPerson"
                        :disabled="saving"
                        class="people-btn people-btn-primary"
                    >
                        {{ saving ? 'Создание...' : 'Создать сотрудника' }}
                    </button>

                </div>

            </div>

        </div>

    </AppLayout>
</template>