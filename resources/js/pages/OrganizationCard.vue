<script setup>
import { ref, onMounted } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/organization-card.css'

const page = usePage()

const organization = ref(null)
const loading = ref(true)
const saving = ref(false)
const archiving = ref(false)

const error = ref('')
const editMode = ref(false)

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
    contact_person_position: '',
    note: '',
})

const loadOrganization = async () => {
    loading.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/organizations/${page.props.id}`
        )

        if (!response.ok) {
            throw new Error('Организация не найдена')
        }

        organization.value = await response.json()

        fillForm()

    } catch (err) {
        console.error(err)
        error.value = 'Не удалось загрузить данные организации'
    } finally {
        loading.value = false
    }
}

const fillForm = () => {
    form.value = {
        full_name: organization.value.full_name || '',
        short_name: organization.value.short_name || '',
        inn: organization.value.inn || '',
        kpp: organization.value.kpp || '',
        ogrn: organization.value.ogrn || '',
        legal_address: organization.value.legal_address || '',
        actual_address: organization.value.actual_address || '',
        phone: organization.value.phone || '',
        email: organization.value.email || '',
        contact_person: organization.value.contact_person || '',
        contact_position: organization.value.contact_person_position || '',
        note: organization.value.note || '',
    }
}

const statusClass = (deleted) => {
    return deleted ? 'org-card-status-archived' : 'org-card-status-active'
}

const startEdit = () => {
    fillForm()
    editMode.value = true
}

const cancelEdit = () => {
    fillForm()
    editMode.value = false
}

const saveOrganization = async () => {
    saving.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/organizations/${page.props.id}`,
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
            throw new Error(
                data.message || 'Ошибка сохранения организации'
            )
        }

        organization.value = data
        editMode.value = false

    } catch (err) {
        console.error(err)
        error.value = err.message
    } finally {
        saving.value = false
    }
}

const archiveOrganization = async () => {
    const confirmed = confirm(
        'Архивировать эту организацию? Она исчезнет из списка активных организаций.'
    )

    if (!confirmed) {
        return
    }

    archiving.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/organizations/${page.props.id}`,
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
                data.message || 'Ошибка архивирования'
            )
        }

        await loadOrganization()

    } catch (err) {
        console.error(err)
        error.value = err.message
    } finally {
        archiving.value = false
    }
}

const restoreOrganization = async () => {
    const confirmed = confirm(
        'Восстановить эту организацию? Она снова появится среди активных организаций.'
    )

    if (!confirmed) {
        return
    }

    archiving.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/organizations/${page.props.id}/restore`,
            {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                },
            }
        )

        const data = await response.json()

        if (!response.ok) {
            throw new Error(
                data.message || 'Ошибка восстановления'
            )
        }

        await loadOrganization()

    } catch (err) {
        console.error(err)
        error.value = err.message
    } finally {
        archiving.value = false
    }
}

const goBack = () => {
    router.visit('/organizations')
}

const openPerson = (id) => {
    router.visit(`/people/${id}`)
}

onMounted(() => {
    loadOrganization()
})
</script>

<template>
    <AppLayout>
<div
            v-if="loading"
            class="org-card-loading"
        >
            Загрузка организации...
        </div>
<div
            v-else-if="error && !organization"
            class="org-card-error-box"
        >

            <div class="org-card-error-text">
                {{ error }}
            </div>

            <button
                @click="goBack"
                class="org-card-back-link"
            >
                ← Вернуться к организациям
            </button>

        </div>
<div
            v-else-if="organization"
            class="org-card-page"
        >
<div>

                <button
                    @click="goBack"
                    class="org-card-back"
                >
                    ← Организации
                </button>


                <div class="org-card-head">

                    <div>

                        <h1 class="org-card-title">
                            {{ organization.full_name }}
                        </h1>

                        <p
                            v-if="organization.short_name"
                            class="org-card-subtitle"
                        >
                            {{ organization.short_name }}
                        </p>

                    </div>


                    <div
                        v-if="!editMode"
                        class="org-card-actions"
                    >

                        <button
                            @click="startEdit"
                            class="org-card-btn org-card-btn-primary"
                        >
                            Редактировать
                        </button>

                        <button
                            v-if="!organization.deleted_at"
                            @click="archiveOrganization"
                            :disabled="archiving"
                            class="org-card-btn org-card-btn-danger"
                        >
                            {{ archiving ? 'Архивирование...' : 'Архивировать' }}
                        </button>

                        <button
                            v-else
                            @click="restoreOrganization"
                            :disabled="archiving"
                            class="org-card-btn org-card-btn-restore"
                        >
                            {{ archiving ? 'Восстановление...' : 'Восстановить' }}
                        </button>

                    </div>

                </div>

            </div>
<div
                v-if="error"
                class="org-card-error"
            >
                {{ error }}
            </div>
<template v-if="editMode">

                <div class="org-card-card">

                    <div class="org-card-card-head">
                        <div class="org-card-card-title">
                            Редактирование организации
                        </div>
                    </div>


                    <div class="org-card-form-grid">

                        <div>
                            <label class="org-card-label">
                                Полное название *
                            </label>

                            <input
                                v-model="form.full_name"
                                type="text"
                                class="org-card-field org-card-field-focus"
                            >
                        </div>


                        <div>
                            <label class="org-card-label">
                                Краткое название
                            </label>

                            <input
                                v-model="form.short_name"
                                type="text"
                                class="org-card-field org-card-field-focus"
                            >
                        </div>


                        <div>
                            <label class="org-card-label">
                                ИНН
                            </label>

                            <input
                                v-model="form.inn"
                                type="text"
                                class="org-card-field org-card-field-focus"
                            >
                        </div>


                        <div>
                            <label class="org-card-label">
                                КПП
                            </label>

                            <input
                                v-model="form.kpp"
                                type="text"
                                class="org-card-field org-card-field-focus"
                            >
                        </div>


                        <div>
                            <label class="org-card-label">
                                ОГРН
                            </label>

                            <input
                                v-model="form.ogrn"
                                type="text"
                                class="org-card-field org-card-field-focus"
                            >
                        </div>


                        <div>
                            <label class="org-card-label">
                                Телефон
                            </label>

                            <input
                                v-model="form.phone"
                                type="text"
                                class="org-card-field org-card-field-focus"
                            >
                        </div>


                        <div>
                            <label class="org-card-label">
                                Email
                            </label>

                            <input
                                v-model="form.email"
                                type="email"
                                class="org-card-field org-card-field-focus"
                            >
                        </div>


                        <div>
                            <label class="org-card-label">
                                Контактное лицо
                            </label>

                            <input
                                v-model="form.contact_person"
                                type="text"
                                class="org-card-field org-card-field-focus"
                            >
                        </div>


                        <div>
                            <label class="org-card-label">
                                Должность
                            </label>

                            <input
                                v-model="form.contact_person_position"
                                type="text"
                                class="org-card-field org-card-field-focus"
                            >
                        </div>


                        <div class="org-card-span-2">
                            <label class="org-card-label">
                                Юридический адрес
                            </label>

                            <textarea
                                v-model="form.legal_address"
                                rows="2"
                                class="org-card-field org-card-textarea"
                            ></textarea>
                        </div>


                        <div class="org-card-span-2">
                            <label class="org-card-label">
                                Фактический адрес
                            </label>

                            <textarea
                                v-model="form.actual_address"
                                rows="2"
                                class="org-card-field org-card-textarea"
                            ></textarea>
                        </div>


                        <div class="org-card-span-2">
                            <label class="org-card-label">
                                Примечание
                            </label>

                            <textarea
                                v-model="form.note"
                                rows="3"
                                class="org-card-field org-card-textarea"
                            ></textarea>
                        </div>

                    </div>


                    <div class="org-card-form-foot">

                        <button
                            @click="cancelEdit"
                            class="org-card-btn org-card-btn-light"
                        >
                            Отмена
                        </button>

                        <button
                            @click="saveOrganization"
                            :disabled="saving"
                            class="org-card-btn org-card-btn-primary"
                        >
                            {{ saving ? 'Сохранение...' : 'Сохранить' }}
                        </button>

                    </div>

                </div>

            </template>
<template v-else>
<div class="org-card-card">

                    <div class="org-card-card-head">
                        <div class="org-card-card-title">
                            Реквизиты
                        </div>
                    </div>

                    <div class="org-card-info-grid">

                        <div>
                            <div class="org-card-meta-label">
                                Полное название
                            </div>

                            <div class="org-card-value">
                                {{ organization.full_name || '-' }}
                            </div>
                        </div>


                        <div>
                            <div class="org-card-meta-label">
                                Краткое название
                            </div>

                            <div class="org-card-value">
                                {{ organization.short_name || '-' }}
                            </div>
                        </div>


                        <div>
                            <div class="org-card-meta-label">
                                ИНН
                            </div>

                            <div class="org-card-value">
                                {{ organization.inn || '-' }}
                            </div>
                        </div>


                        <div>
                            <div class="org-card-meta-label">
                                КПП
                            </div>

                            <div class="org-card-value">
                                {{ organization.kpp || '-' }}
                            </div>
                        </div>


                        <div>
                            <div class="org-card-meta-label">
                                ОГРН
                            </div>

                            <div class="org-card-value">
                                {{ organization.ogrn || '-' }}
                            </div>
                        </div>

                    </div>

                </div>
<div class="org-card-extra-grid">

                    <div class="org-card-card">

                        <div class="org-card-card-head">
                            <div class="org-card-card-title">
                                Адреса
                            </div>
                        </div>

                        <div class="org-card-stack">

                            <div>
                                <div class="org-card-meta-label">
                                    Юридический адрес
                                </div>

                                <div class="org-card-value">
                                    {{ organization.legal_address || '-' }}
                                </div>
                            </div>


                            <div>
                                <div class="org-card-meta-label">
                                    Фактический адрес
                                </div>

                                <div class="org-card-value">
                                    {{ organization.actual_address || '-' }}
                                </div>
                            </div>

                        </div>

                    </div>


                    <div class="org-card-card">

                        <div class="org-card-card-head">
                            <div class="org-card-card-title">
                                Контакты
                            </div>
                        </div>

                        <div class="org-card-stack">

                            <div>
                                <div class="org-card-meta-label">
                                    Телефон
                                </div>

                                <div class="org-card-value">
                                    {{ organization.phone || '-' }}
                                </div>
                            </div>


                            <div>
                                <div class="org-card-meta-label">
                                    Email
                                </div>

                                <div class="org-card-value">
                                    {{ organization.email || '-' }}
                                </div>
                            </div>

                        </div>

                    </div>

                </div>
<div class="org-card-card">

                    <div class="org-card-card-head">
                        <div class="org-card-card-title">
                            Контактное лицо
                        </div>
                    </div>

                    <div class="org-card-info2">

                        <div>
                            <div class="org-card-meta-label">
                                ФИО
                            </div>

                            <div class="org-card-value">
                                {{ organization.contact_person || '-' }}
                            </div>
                        </div>


                        <div>
                            <div class="org-card-meta-label">
                                Должность
                            </div>

                            <div class="org-card-value">
                                {{ organization.contact_person_position || '-' }}
                            </div>
                        </div>

                    </div>

                </div>
<div class="org-card-card">

                    <div class="org-card-card-head org-card-card-head-row">

                        <div>

                            <div class="org-card-card-title">
                                Сотрудники
                            </div>

                            <div class="text-xs text-slate-500 mt-1">
                                Сотрудники организации
                            </div>

                        </div>

                        <div class="org-card-meta">
                            {{ organization.people?.length || 0 }}
                        </div>

                    </div>


                    <div
                        v-if="organization.people?.length"
                        class="org-card-table-wrap"
                    >

                        <table class="org-card-table">

                            <thead class="org-card-thead">

                                <tr>

                                    <th class="org-card-th">
                                        ФИО
                                    </th>

                                    <th class="org-card-th">
                                        Должность
                                    </th>

                                    <th class="org-card-th">
                                        Телефон
                                    </th>

                                    <th class="org-card-th">
                                        Email
                                    </th>

                                    <th class="org-card-th">
                                        Статус
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                                <tr
                                    v-for="person in organization.people"
                                    :key="person.id"
                                    @click="openPerson(person.id)"
                                    class="org-card-row-link"
                                >

                                    <td class="org-card-cell org-card-cell-dark">
                                        <div class="org-card-strong">
                                            {{ person.last_name }}
                                            {{ person.first_name }}
                                            {{ person.middle_name || '' }}
                                        </div>
                                    </td>

                                    <td class="org-card-cell org-card-cell-muted">
                                        {{ person.proffesion || '-' }}
                                    </td>

                                    <td class="org-card-cell org-card-cell-muted">
                                        {{ person.phone || '-' }}
                                    </td>

                                    <td class="org-card-cell org-card-cell-muted">
                                        {{ person.email || '-' }}
                                    </td>

                                    <td class="org-card-cell">
                                        <span
                                            class="org-card-person-status"
                                        >
                                            {{ person.status }}
                                        </span>
                                    </td>

                                </tr>

                            </tbody>

                        </table>

                    </div>


                    <div
                        v-else
                        class="org-card-empty"
                    >
                        У этой организации пока нет сотрудников
                    </div>

                </div>
<div class="org-card-card">

                    <div class="org-card-card-head">
                        <div class="org-card-card-title">
                            Примечание
                        </div>
                    </div>

                    <div class="org-card-note">
                        {{ organization.note || 'Примечание отсутствует' }}
                    </div>

                </div>

            </template>

        </div>

    </AppLayout>
</template>