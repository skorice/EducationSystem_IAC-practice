<script setup>
import { ref, onMounted } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/contracts.css'

const contracts = ref([])
const programs = ref([])
const organizations = ref([])
const people = ref([])
const groups = ref([])

const loading = ref(true)
const saving = ref(false)

const loadError = ref('')

const searchText = ref('')
const programFilter = ref('all')
const statusFilter = ref('all')

const showCreateForm = ref(false)
const formError = ref('')

const customerType = ref('organization')

const form = ref({
    group_id: '',
    organization_id: '',
    person_id: '',
    customer_name: '',
    customer_inn: '',
    customer_kpp: '',
    customer_ogrn: '',
    customer_address: '',
    program_id: '',
    cost_per_person: '',
    total_cost: '',
    contract_date: '',
    contract_number: '',
    document_path: '',
    note: '',
    status: 'Проект',
})

const openContract = (id) => {
    window.location.href = `/contracts/${id}`
}


const loadContracts = async () => {
    loading.value = true
    loadError.value = ''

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

        const url = query
            ? `/api/contracts?${query}`
            : '/api/contracts'

        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json',
            },
        })

        const responseText = await response.text()

        if (!response.ok) {
            throw new Error(
                `Ошибка API ${response.status}: ${responseText}`
            )
        }

        try {
            contracts.value = JSON.parse(responseText)
        } catch {
            throw new Error(
                'API вернул некорректный JSON'
            )
        }

        if (!Array.isArray(contracts.value)) {
            throw new Error(
                'API /api/contracts должен возвращать массив'
            )
        }

    } catch (error) {
        console.error('Ошибка загрузки договоров:', error)

        contracts.value = []

        loadError.value =
            error.message ||
            'Ошибка загрузки договоров'

    } finally {
        loading.value = false
    }
}


const loadReferences = async () => {
    try {
        const responses = await Promise.all([
            fetch('/api/contract-programs', {
                headers: {
                    'Accept': 'application/json',
                },
            }),

            fetch('/api/contract-organizations', {
                headers: {
                    'Accept': 'application/json',
                },
            }),

            fetch('/api/contract-people', {
                headers: {
                    'Accept': 'application/json',
                },
            }),

            fetch('/api/contract-groups', {
                headers: {
                    'Accept': 'application/json',
                },
            }),
        ])

        for (const response of responses) {
            if (!response.ok) {
                throw new Error(
                    `Ошибка загрузки справочника: ${response.status}`
                )
            }
        }

        programs.value =
            await responses[0].json()

        organizations.value =
            await responses[1].json()

        people.value =
            await responses[2].json()

        groups.value =
            await responses[3].json()

    } catch (error) {
        console.error(
            'Ошибка загрузки справочников:',
            error
        )
    }
}


const applyFilters = () => {
    loadContracts()
}


const resetForm = () => {
    form.value = {
        group_id: '',
        organization_id: '',
        person_id: '',
        customer_name: '',
        customer_inn: '',
        customer_kpp: '',
        customer_ogrn: '',
        customer_address: '',
        program_id: '',
        cost_per_person: '',
        total_cost: '',
        contract_date: '',
        contract_number: '',
        document_path: '',
        note: '',
        status: 'Проект',
    }

    customerType.value = 'organization'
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


const selectOrganization = () => {
    form.value.person_id = ''

    const organization =
        organizations.value.find(
            item =>
                String(item.id) ===
                String(form.value.organization_id)
        )

    if (!organization) {
        return
    }

    form.value.customer_name =
        organization.full_name || ''

    form.value.customer_inn =
        organization.inn || ''

    form.value.customer_kpp =
        organization.kpp || ''

    form.value.customer_ogrn =
        organization.ogrn || ''

    form.value.customer_address =
        organization.legal_address || ''
}


const selectPerson = () => {
    form.value.organization_id = ''

    const person =
        people.value.find(
            item =>
                String(item.id) ===
                String(form.value.person_id)
        )

    if (!person) {
        return
    }

    form.value.customer_name = [
        person.last_name,
        person.first_name,
        person.middle_name,
    ]
        .filter(Boolean)
        .join(' ')

    form.value.customer_inn = ''
    form.value.customer_kpp = ''
    form.value.customer_ogrn = ''
    form.value.customer_address = ''
}


const selectProgram = () => {
    const program =
        programs.value.find(
            item =>
                String(item.id) ===
                String(form.value.program_id)
        )

    if (!program) {
        return
    }

    form.value.cost_per_person =
        program.price || ''
}


const selectGroup = () => {
    const group =
        groups.value.find(
            item =>
                String(item.id) ===
                String(form.value.group_id)
        )

    if (!group) {
        return
    }

    form.value.program_id =
        group.program_id

    selectProgram()
}


const createContract = async () => {
    formError.value = ''

    if (!form.value.contract_number.trim()) {
        formError.value =
            'Укажите номер договора'
        return
    }

    if (!form.value.contract_date) {
        formError.value =
            'Укажите дату договора'
        return
    }

    if (!form.value.program_id) {
        formError.value =
            'Выберите программу'
        return
    }

    if (!form.value.customer_name.trim()) {
        formError.value =
            'Укажите заказчика'
        return
    }

    if (
        form.value.cost_per_person === '' ||
        Number(form.value.cost_per_person) < 0
    ) {
        formError.value =
            'Укажите стоимость обучения'
        return
    }

    if (
        form.value.total_cost === '' ||
        Number(form.value.total_cost) < 0
    ) {
        formError.value =
            'Укажите общую сумму договора'
        return
    }

    saving.value = true

    try {
        const payload = {
            ...form.value,

            group_id:
                form.value.group_id || null,

            organization_id:
                customerType.value === 'organization'
                    ? form.value.organization_id || null
                    : null,

            person_id:
                customerType.value === 'person'
                    ? form.value.person_id || null
                    : null,

            cost_per_person:
                Number(form.value.cost_per_person),

            total_cost:
                Number(form.value.total_cost),
        }

        const response = await fetch(
            '/api/contracts',
            {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },

                body: JSON.stringify(payload),
            }
        )

        const responseText =
            await response.text()

        let data = {}

        try {
            data = JSON.parse(responseText)
        } catch {
            data = {
                message:
                    'Сервер вернул некорректный ответ',
            }
        }

        if (!response.ok) {
            formError.value =
                data.message ||
                `Ошибка API ${response.status}`

            return
        }

        showCreateForm.value = false
        resetForm()

        await loadContracts()

    } catch (error) {
        console.error(
            'Ошибка создания договора:',
            error
        )

        formError.value =
            error.message ||
            'Ошибка соединения с сервером'

    } finally {
        saving.value = false
    }
}


const formatDate = (date) => {
    if (!date) {
        return '-'
    }

    const value = String(date).slice(0, 10)

    const parts = value.split('-')

    if (parts.length !== 3) {
        return value
    }

    return `${parts[2]}.${parts[1]}.${parts[0]}`
}


const statusClass = (status) => {
    if (status === 'Заключен') return 'status-ok'
    if (status === 'Расторгнут') return 'status-danger'
    return 'status-pending'
}

const customerTypeClass = (type) => {
    return customerType.value === type
        ? 'type-active'
        : 'type-default'
}

const formatMoney = (value) => {
    const number = Number(value)

    if (Number.isNaN(number)) {
        return '0'
    }

    return number.toLocaleString('ru-RU', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    })
}


onMounted(async () => {
    await Promise.all([
        loadContracts(),
        loadReferences(),
    ])
})
</script>


<template>

    <AppLayout>

        <div class="page">
<div class="head">

                <div>

                    <h1 class="title">
                        Договоры
                    </h1>

                    <p class="subtitle">
                        Договоры на обучение и связанные с ними группы
                    </p>

                </div>


                <button
                    @click="openCreateForm"
                    class="btn btn-primary"
                >
                    + Создать договор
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
                        placeholder="Поиск по номеру или заказчику..."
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

                        <option value="Проект">
                            Проект
                        </option>

                        <option value="Заключен">
                            Заключен
                        </option>

                        <option value="Расторгнут">
                            Расторгнут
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
                v-if="loadError"
                class="error"
            >
                {{ loadError }}
            </div>
<div class="card">

                <div class="card-head">

                    <div class="card-title">
                        Список договоров
                    </div>

                    <div class="card-subtitle">
                        Найдено: {{ contracts.length }}
                    </div>

                </div>


                <table class="table">

                    <thead class="thead">

                        <tr>

                            <th class="th">
                                Договор
                            </th>

                            <th class="th">
                                Заказчик
                            </th>

                            <th class="th">
                                Программа
                            </th>

                            <th class="th">
                                Группа
                            </th>

                            <th class="text-center font-medium px-5 py-3">
                                Обучающихся
                            </th>

                            <th class="th">
                                Сумма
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
                                colspan="8"
                                class="empty"
                            >
                                Загрузка договоров...
                            </td>

                        </tr>
<tr v-else-if="loadError">

                            <td
                                colspan="8"
                                class="empty empty-error"
                            >
                                Не удалось загрузить договоры
                            </td>

                        </tr>


                        <template v-else>
<tr
                                v-for="contract in contracts"
                                :key="contract.id"
                                class="row"
                            >
<td class="cell">

                                    <div class="card-title">
                                        {{ contract.contract_number }}
                                    </div>

                                    <div class="card-subtitle">
                                        {{ formatDate(contract.contract_date) }}
                                    </div>

                                </td>
<td class="cell cell-muted">
                                    {{ contract.customer_name || '-' }}
                                </td>
<td class="cell cell-muted">
                                    {{ contract.program_name || '-' }}
                                </td>
<td class="cell cell-muted">
                                    {{ contract.group_name || '-' }}
                                </td>
<td class="cell cell-center">

                                    <span
                                        class="count"
                                    >
                                        {{ contract.students_count || 0 }}
                                    </span>

                                </td>
<td class="cell cell-value">

                                    {{ formatMoney(contract.total_cost) }}
                                    ₽

                                </td>
<td class="cell">

                                    <span
                                        :class="statusClass(contract.status)"
                                        class="status"
                                    >
                                        {{ contract.status || '-' }}
                                    </span>

                                </td>
<td class="actions">

                                    <button
                                        @click="openContract(contract.id)"
                                        class="more"
                                    >
                                        ⋮
                                    </button>

                                </td>

                            </tr>
<tr v-if="contracts.length === 0">

                                <td
                                    colspan="8"
                                    class="empty"
                                >
                                    Договоры не найдены
                                </td>

                            </tr>

                        </template>

                    </tbody>

                </table>
<div class="foot">

                    <div class="meta">
                        Показано
                        {{ contracts.length > 0 ? 1 : 0 }}
                        -{{ contracts.length }}
                        из {{ contracts.length }}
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
                            Создать договор
                        </div>

                        <div class="subtitle">
                            Заполните реквизиты договора
                        </div>

                    </div>


                    <button
                        @click="closeCreateForm"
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
<div>

                        <label class="label">
                            Номер договора *
                        </label>

                        <input
                            v-model="form.contract_number"
                            type="text"
                            placeholder="Д-2026-004"
                            class="field field-focus"
                        >

                    </div>
<div>

                        <label class="label">
                            Дата договора *
                        </label>

                        <input
                            v-model="form.contract_date"
                            type="date"
                            class="field field-focus"
                        >

                    </div>
<div class="span-2">

                        <label class="block text-xs text-slate-500 mb-2">
                            Тип заказчика
                        </label>

                        <div class="type-row">

                            <button
                                type="button"
                                @click="customerType = 'organization'"
                                :class="customerTypeClass('organization')"
                                class="type-btn"
                            >
                                Организация
                            </button>


                            <button
                                type="button"
                                @click="customerType = 'person'"
                                :class="customerTypeClass('person')"
                                class="type-btn"
                            >
                                Физическое лицо
                            </button>

                        </div>
<select
                            v-if="customerType === 'organization'"
                            v-model="form.organization_id"
                            @change="selectOrganization"
                            class="field select-field"
                        >

                            <option value="">
                                Выберите организацию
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
                            v-else
                            v-model="form.person_id"
                            @change="selectPerson"
                            class="field select-field"
                        >

                            <option value="">
                                Выберите физическое лицо
                            </option>

                            <option
                                v-for="person in people"
                                :key="person.id"
                                :value="person.id"
                            >
                                {{ person.last_name }}
                                {{ person.first_name }}
                                {{ person.middle_name || '' }}
                            </option>

                        </select>

                    </div>
<div class="span-2">

                        <label class="label">
                            Заказчик *
                        </label>

                        <input
                            v-model="form.customer_name"
                            type="text"
                            class="field field-focus"
                        >

                    </div>
<div>

                        <label class="label">
                            ИНН
                        </label>

                        <input
                            v-model="form.customer_inn"
                            type="text"
                            class="field"
                        >

                    </div>
<div>

                        <label class="label">
                            КПП
                        </label>

                        <input
                            v-model="form.customer_kpp"
                            type="text"
                            class="field"
                        >

                    </div>
<div>

                        <label class="label">
                            ОГРН
                        </label>

                        <input
                            v-model="form.customer_ogrn"
                            type="text"
                            class="field"
                        >

                    </div>
<div>

                        <label class="label">
                            Программа *
                        </label>

                        <select
                            v-model="form.program_id"
                            @change="selectProgram"
                            class="field select-field"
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
                            Группа
                        </label>

                        <select
                            v-model="form.group_id"
                            @change="selectGroup"
                            class="field select-field"
                        >

                            <option value="">
                                Без группы
                            </option>

                            <option
                                v-for="group in groups"
                                :key="group.id"
                                :value="group.id"
                            >
                                {{ group.group_name }}
                            </option>

                        </select>

                    </div>
<div>

                        <label class="label">
                            Стоимость за человека *
                        </label>

                        <input
                            v-model="form.cost_per_person"
                            type="number"
                            min="0"
                            step="0.01"
                            class="field"
                        >

                    </div>
<div>

                        <label class="label">
                            Общая сумма *
                        </label>

                        <input
                            v-model="form.total_cost"
                            type="number"
                            min="0"
                            step="0.01"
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

                            <option value="Проект">
                                Проект
                            </option>

                            <option value="Заключен">
                                Заключен
                            </option>

                            <option value="Расторгнут">
                                Расторгнут
                            </option>

                        </select>

                    </div>
<div class="span-2">

                        <label class="label">
                            Адрес заказчика
                        </label>

                        <textarea
                            v-model="form.customer_address"
                            rows="2"
                            class="field textarea"
                        ></textarea>

                    </div>
<div class="span-2">

                        <label class="label">
                            Примечание
                        </label>

                        <textarea
                            v-model="form.note"
                            rows="3"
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
                        @click="createContract"
                        :disabled="saving"
                        class="btn btn-primary"
                    >
                        {{ saving ? 'Создание...' : 'Создать договор' }}
                    </button>

                </div>

            </div>

        </div>

    </AppLayout>
</template>