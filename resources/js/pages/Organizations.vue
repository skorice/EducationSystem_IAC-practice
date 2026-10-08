<script setup>
import { ref, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/organization.css'

const organizations = ref([])
const loading = ref(true)

const searchText = ref('')
const statusFilter = ref('all')

const showCreateForm = ref(false)
const saving = ref(false)
const formError = ref('')

const form = ref({
    full_name: '',
    short_name: '',
    inn: '',
    kpp: '',
    ogrn: '',
    legal_address: '',
    actual_address: '',
    phone: '',
    email: '',
    contact_person: '',
    contact_position: '',
    note: '',
})

const openOrganization = (id) => {
    router.visit(`/organizations/${id}`)
}

const loadOrganizations = async () => {
    loading.value = true

    try {
        const params = new URLSearchParams()

        if (searchText.value.trim()) {
            params.set('search', searchText.value.trim())
        }

        if (statusFilter.value !== 'all') {
            params.set('status', statusFilter.value)
        }

        const queryString = params.toString()

        const url = queryString
            ? `/api/organizations?${queryString}`
            : '/api/organizations'

        const response = await fetch(url)

        if (!response.ok) {
            throw new Error('Ошибка загрузки организаций')
        }

        organizations.value = await response.json()
    } catch (error) {
        console.error(error)
        organizations.value = []
    } finally {
        loading.value = false
    }
}

const applyFilters = () => {
    loadOrganizations()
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

    const queryString = params.toString()

    window.location.href = queryString
        ? `/api/organizations/export/xlsx?${queryString}`
        : '/api/organizations/export/xlsx'
}

const resetForm = () => {
    form.value = {
        full_name: '',
        short_name: '',
        inn: '',
        kpp: '',
        ogrn: '',
        legal_address: '',
        actual_address: '',
        phone: '',
        email: '',
        contact_person: '',
        contact_position: '',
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

const createOrganization = async () => {
    formError.value = ''

    if (!form.value.full_name.trim()) {
        formError.value = 'Укажите полное название организации'
        return
    }

    saving.value = true

    try {
        const response = await fetch('/api/organizations', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify(form.value),
        })

        const data = await response.json()

        if (!response.ok) {
            if (data.errors) {
                const firstError = Object.values(data.errors)[0]

                if (Array.isArray(firstError)) {
                    formError.value = firstError[0]
                } else {
                    formError.value = 'Проверьте введённые данные'
                }
            } else {
                formError.value =
                    data.message || 'Не удалось создать организацию'
            }

            return
        }

        showCreateForm.value = false
        resetForm()

        await loadOrganizations()

    } catch (error) {
        console.error(error)
        formError.value = 'Ошибка соединения с сервером'
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    loadOrganizations()
})
</script>

<template>
    <AppLayout>

        <div class="org-page">
<div class="org-head">

                <div>
                    <h1 class="org-title">
                        Организации
                    </h1>

                    <p class="org-subtitle">
                        Список организаций и заказчиков обучения
                    </p>
                </div>

                <div class="org-head-actions">
                    <button
                        @click="exportXlsx"
                        class="org-btn org-btn-light"
                    >
                        Скачать XLSX
                    </button>

                    <button
                        @click="openCreateForm"
                        class="org-btn org-btn-primary"
                    >
                        + Добавить организацию
                    </button>
                </div>

            </div>
<form
                class="org-filters"
                @submit.prevent="applyFilters"
            >

                <div class="org-filter-row">

                    <div class="org-search-wrap">

                        <input
                            v-model="searchText"
                            type="text"
                            placeholder="Поиск по названию, ИНН или телефону..."
                            class="org-search"
                        >

                    </div>


                    <select
                        v-model="statusFilter"
                        class="org-select"
                    >
                        <option value="all">
                            Все организации
                        </option>

                        <option value="active">
                            Активные
                        </option>

                        <option value="deleted">
                            Удалённые
                        </option>
                    </select>


                    <button
                        type="submit"
                        class="org-btn org-btn-light"
                    >
                        Найти
                    </button>

                </div>

            </form>
<div class="org-card">

                <div class="org-card-head">

                    <div class="org-name">
                        Все организации
                    </div>

                    <div class="org-muted">
                        Найдено: {{ organizations.length }}
                    </div>

                </div>


                <table class="org-table">

                    <thead class="org-thead">

                        <tr>

                            <th class="org-th">
                                Организация
                            </th>

                            <th class="org-th">
                                ИНН / КПП
                            </th>

                            <th class="org-th">
                                Контакты
                            </th>

                            <th class="org-actions-col"></th>

                        </tr>

                    </thead>


                    <tbody>
<tr v-if="loading">

                            <td
                                colspan="4"
                                class="org-empty"
                            >
                                Загрузка организаций...
                            </td>

                        </tr>


                        <template v-else>
<tr
                                v-for="organization in organizations"
                                :key="organization.id"
                                class="org-row"
                            >
<td class="org-cell">

                                    <div class="org-name">
                                        {{ organization.full_name }}
                                    </div>

                                    <div
                                        v-if="organization.short_name"
                                        class="org-muted"
                                    >
                                        {{ organization.short_name }}
                                    </div>

                                    <div
                                        v-if="organization.deleted_at"
                                        class="org-archived"
                                    >
                                        Архивирована
                                    </div>

                                </td>
<td class="org-cell">

                                    <div class="org-value">
                                        {{ organization.inn || '-' }}
                                    </div>

                                    <div
                                        v-if="organization.kpp"
                                        class="org-muted"
                                    >
                                        КПП {{ organization.kpp }}
                                    </div>

                                </td>
<td class="org-cell">

                                    <div
                                        v-if="organization.phone"
                                        class="org-value"
                                    >
                                        {{ organization.phone }}
                                    </div>

                                    <div
                                        v-if="organization.email"
                                        class="org-muted"
                                    >
                                        {{ organization.email }}
                                    </div>

                                    <div
                                        v-if="!organization.phone && !organization.email"
                                        class="org-muted-value"
                                    >
                                        -
                                    </div>

                                </td>
<td class="org-actions">

                                    <button
                                        @click="openOrganization(organization.id)"
                                        class="org-more"
                                    >
                                        ⋮
                                    </button>

                                </td>

                            </tr>
<tr v-if="organizations.length === 0">

                                <td
                                    colspan="4"
                                    class="org-empty"
                                >
                                    Организации не найдены
                                </td>

                            </tr>

                        </template>

                    </tbody>

                </table>
<div class="org-foot">

                    <div class="org-meta">
                        Показано 1-{{ organizations.length }}
                        из {{ organizations.length }}
                    </div>

                    <div class="org-pages">

                        <button
                            class="org-page-btn org-page-muted"
                        >
                            ←
                        </button>

                        <button
                            class="org-page-btn org-page-active"
                        >
                            1
                        </button>

                        <button
                            class="org-page-btn org-page-muted"
                        >
                            →
                        </button>

                    </div>

                </div>

            </div>

        </div>
<div
            v-if="showCreateForm"
            class="org-overlay"
            @click.self="closeCreateForm"
        >

            <div
                class="org-modal"
            >
<div class="org-modal-head">

                    <div>
                        <div class="org-modal-title">
                            Добавить организацию
                        </div>

                        <div class="org-subtitle">
                            Заполните данные организации
                        </div>
                    </div>

                    <button
                        @click="closeCreateForm"
                        :disabled="saving"
                        class="org-close"
                    >
                        ×
                    </button>

                </div>
<div
                    v-if="formError"
                    class="org-form-error"
                >
                    {{ formError }}
                </div>
<div class="org-form-grid">
<div class="org-span-2">

                        <label class="org-label">
                            Полное название *
                        </label>

                        <input
                            v-model="form.full_name"
                            type="text"
                            placeholder="ООО «Название организации»"
                            class="org-field org-field-focus"
                        >

                    </div>
<div>

                        <label class="org-label">
                            Краткое название
                        </label>

                        <input
                            v-model="form.short_name"
                            type="text"
                            class="org-field org-field-focus"
                        >

                    </div>
<div>

                        <label class="org-label">
                            ИНН
                        </label>

                        <input
                            v-model="form.inn"
                            type="text"
                            class="org-field org-field-focus"
                        >

                    </div>
<div>

                        <label class="org-label">
                            КПП
                        </label>

                        <input
                            v-model="form.kpp"
                            type="text"
                            class="org-field org-field-focus"
                        >

                    </div>
<div>

                        <label class="org-label">
                            ОГРН
                        </label>

                        <input
                            v-model="form.ogrn"
                            type="text"
                            class="org-field org-field-focus"
                        >

                    </div>
<div>

                        <label class="org-label">
                            Телефон
                        </label>

                        <input
                            v-model="form.phone"
                            type="text"
                            placeholder="+7..."
                            class="org-field org-field-focus"
                        >

                    </div>
<div>

                        <label class="org-label">
                            Email
                        </label>

                        <input
                            v-model="form.email"
                            type="email"
                            placeholder="mail@example.ru"
                            class="org-field org-field-focus"
                        >

                    </div>
<div>

                        <label class="org-label">
                            Контактное лицо
                        </label>

                        <input
                            v-model="form.contact_person"
                            type="text"
                            class="org-field org-field-focus"
                        >

                    </div>
<div>

                        <label class="org-label">
                            Должность
                        </label>

                        <input
                            v-model="form.contact_position"
                            type="text"
                            class="org-field org-field-focus"
                        >

                    </div>
<div class="org-span-2">

                        <label class="org-label">
                            Юридический адрес
                        </label>

                        <textarea
                            v-model="form.legal_address"
                            rows="2"
                            class="org-field org-textarea"
                        ></textarea>

                    </div>
<div class="org-span-2">

                        <label class="org-label">
                            Фактический адрес
                        </label>

                        <textarea
                            v-model="form.actual_address"
                            rows="2"
                            class="org-field org-textarea"
                        ></textarea>

                    </div>
<div class="org-span-2">

                        <label class="org-label">
                            Примечание
                        </label>

                        <textarea
                            v-model="form.note"
                            rows="3"
                            class="org-field org-textarea"
                        ></textarea>

                    </div>

                </div>
<div class="org-form-foot">

                    <button
                        @click="closeCreateForm"
                        :disabled="saving"
                        class="org-btn org-btn-light"
                    >
                        Отмена
                    </button>

                    <button
                        @click="createOrganization"
                        :disabled="saving"
                        class="org-btn org-btn-primary"
                    >
                        {{ saving ? 'Создание...' : 'Создать организацию' }}
                    </button>

                </div>

            </div>

        </div>

    </AppLayout>
</template>