<script setup>
import { ref, onMounted, computed } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/contract-card.css'

const page = usePage()

const contract = ref(null)

const programs = ref([])
const organizations = ref([])
const people = ref([])
const groups = ref([])

const loading = ref(true)
const saving = ref(false)

const error = ref('')
const editMode = ref(false)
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


const customerTitle = computed(() => {
    if (!contract.value) {
        return '-'
    }

    if (contract.value.organization) {
        return (
            contract.value.organization.short_name ||
            contract.value.organization.full_name ||
            contract.value.customer_name ||
            '-'
        )
    }

    if (contract.value.person) {
        return [
            contract.value.person.last_name,
            contract.value.person.first_name,
            contract.value.person.middle_name,
        ]
            .filter(Boolean)
            .join(' ')
    }

    return contract.value.customer_name || '-'
})


const loadContract = async () => {
    loading.value = true
    error.value = ''

    try {
        const response = await fetch(
            `/api/contracts/${page.props.id}`,
            {
                headers: {
                    'Accept': 'application/json',
                },
            }
        )

        const text = await response.text()

        if (!response.ok) {
            throw new Error(
                `Ошибка API ${response.status}: ${text}`
            )
        }

        contract.value = JSON.parse(text)

        fillForm()

    } catch (err) {
        console.error(err)

        error.value =
            err.message ||
            'Не удалось загрузить договор'

    } finally {
        loading.value = false
    }
}


const loadReferences = async () => {
    try {
        const [
            programsResponse,
            organizationsResponse,
            peopleResponse,
            groupsResponse,
        ] = await Promise.all([
            fetch('/api/contract-programs'),
            fetch('/api/contract-organizations'),
            fetch('/api/contract-people'),
            fetch('/api/contract-groups'),
        ])

        if (
            !programsResponse.ok ||
            !organizationsResponse.ok ||
            !peopleResponse.ok ||
            !groupsResponse.ok
        ) {
            throw new Error(
                'Не удалось загрузить справочники'
            )
        }

        programs.value =
            await programsResponse.json()

        organizations.value =
            await organizationsResponse.json()

        people.value =
            await peopleResponse.json()

        groups.value =
            await groupsResponse.json()

    } catch (err) {
        console.error(err)
    }
}


const fillForm = () => {
    if (!contract.value) {
        return
    }

    form.value = {
        group_id: contract.value.group_id || '',
        organization_id: contract.value.organization_id || '',
        person_id: contract.value.person_id || '',
        customer_name: contract.value.customer_name || '',
        customer_inn: contract.value.customer_inn || '',
        customer_kpp: contract.value.customer_kpp || '',
        customer_ogrn: contract.value.customer_ogrn || '',
        customer_address: contract.value.customer_address || '',
        program_id: contract.value.program_id || '',
        cost_per_person:
            contract.value.cost_per_person || '',
        total_cost:
            contract.value.total_cost || '',
        contract_date: contract.value.contract_date
            ? String(contract.value.contract_date).slice(0, 10)
            : '',
        contract_number:
            contract.value.contract_number || '',
        document_path:
            contract.value.document_path || '',
        note: contract.value.note || '',
        status:
            contract.value.status || 'Проект',
    }

    if (contract.value.person_id) {
        customerType.value = 'person'
    } else {
        customerType.value = 'organization'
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


const calculateTotal = () => {
    if (!contract.value?.group_id) {
        return
    }

    const group =
        groups.value.find(
            item =>
                String(item.id) ===
                String(form.value.group_id)
        )

    if (!group) {
        return
    }

    const students =
        contract.value.group?.enrollments?.length || 0

    if (
        form.value.cost_per_person !== '' &&
        students > 0
    ) {
        form.value.total_cost =
            Number(form.value.cost_per_person) * students
    }
}


const saveContract = async () => {
    error.value = ''

    if (!form.value.contract_number.trim()) {
        error.value =
            'Укажите номер договора'
        return
    }

    if (!form.value.contract_date) {
        error.value =
            'Укажите дату договора'
        return
    }

    if (!form.value.customer_name.trim()) {
        error.value =
            'Укажите заказчика'
        return
    }

    if (!form.value.program_id) {
        error.value =
            'Выберите программу'
        return
    }

    if (
        form.value.cost_per_person === '' ||
        Number(form.value.cost_per_person) < 0
    ) {
        error.value =
            'Укажите стоимость за человека'
        return
    }

    if (
        form.value.total_cost === '' ||
        Number(form.value.total_cost) < 0
    ) {
        error.value =
            'Укажите общую сумму'
        return
    }

    if (
        customerType.value === 'organization' &&
        !form.value.organization_id
    ) {
        error.value =
            'Выберите организацию'
        return
    }

    if (
        customerType.value === 'person' &&
        !form.value.person_id
    ) {
        error.value =
            'Выберите физическое лицо'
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
            `/api/contracts/${page.props.id}`,
            {
                method: 'PUT',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },

                body: JSON.stringify(payload),
            }
        )

        const text =
            await response.text()

        let data = {}

        try {
            data = JSON.parse(text)
        } catch {
            data = {}
        }

        if (!response.ok) {
            throw new Error(
                data.message ||
                `Ошибка API ${response.status}`
            )
        }

        await loadContract()

        editMode.value = false

    } catch (err) {
        console.error(err)

        error.value =
            err.message ||
            'Не удалось сохранить договор'

    } finally {
        saving.value = false
    }
}



const contractStatusClass = (status) => {
    if (status === 'Заключен') return 'status-ok'
    if (status === 'Расторгнут') return 'status-danger'
    return 'status-pending'
}

const customerTypeClass = (type) => {
    return customerType.value === type
        ? 'type-active'
        : 'type-default'
}

const goBack = () => {
    router.visit('/contracts')
}


onMounted(async () => {
    await Promise.all([
        loadContract(),
        loadReferences(),
    ])
})
</script>


<template>

    <AppLayout>
<div
            v-if="loading"
            class="contract-loading"
        >
            Загрузка договора...
        </div>
<div
            v-else-if="error && !contract"
            class="contract-error-box"
        >

            <div class="contract-error-text">
                {{ error }}
            </div>

            <button
                @click="goBack"
                class="contract-back-link"
            >
                ← Вернуться к договорам
            </button>

        </div>
<div
            v-else-if="contract"
            class="contract-page"
        >
<div>

                <button
                    @click="goBack"
                    class="contract-back"
                >
                    ← Договоры
                </button>


                <div class="contract-head">

                    <div>

                        <h1 class="contract-title">
                            Договор
                            {{ contract.contract_number }}
                        </h1>

                        <p class="contract-subtitle">
                            {{ customerTitle }}
                        </p>

                    </div>

                    <div
                        v-if="!editMode"
                        class="contract-actions"
                    >
                        <a
                            :href="`/api/contracts/${contract.id}/docx`"
                            class="contract-btn contract-btn-light"
                        >
                            DOCX
                        </a>

                        <a
                            :href="`/api/contracts/${contract.id}/pdf`"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="contract-btn contract-btn-light"
                        >
                            PDF
                        </a>

                        <button
                            @click="startEdit"
                            class="contract-btn contract-btn-primary"
                        >
                            Редактировать
                        </button>
                    </div>

                </div>

            </div>
<div
                v-if="error"
                class="contract-error"
            >
                {{ error }}
            </div>
<div
                v-if="editMode"
                class="contract-card"
            >

                <div class="contract-card-head">

                    <div class="contract-card-title">
                        Редактирование договора
                    </div>

                </div>


                <div class="contract-form-grid">
<div>

                        <label class="contract-label">
                            Номер договора *
                        </label>

                        <input
                            v-model="form.contract_number"
                            type="text"
                            class="contract-field contract-field-focus"
                        >

                    </div>
<div>

                        <label class="contract-label">
                            Дата договора *
                        </label>

                        <input
                            v-model="form.contract_date"
                            type="date"
                            class="contract-field contract-field-focus"
                        >

                    </div>
<div class="contract-span2">

                        <label class="contract-label contract-label-group">
                            Тип заказчика
                        </label>

                        <div class="contract-type-row">

                            <button
                                type="button"
                                @click="customerType = 'organization'"
                                :class="customerTypeClass('organization')"
                                class="contract-type-btn"
                            >
                                Организация
                            </button>


                            <button
                                type="button"
                                @click="customerType = 'person'"
                                :class="customerTypeClass('person')"
                                class="contract-type-btn"
                            >
                                Физическое лицо
                            </button>

                        </div>


                        <select
                            v-if="customerType === 'organization'"
                            v-model="form.organization_id"
                            @change="selectOrganization"
                            class="contract-field contract-select"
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
                            class="contract-field contract-select"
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
<div class="contract-span2">

                        <label class="contract-label">
                            Заказчик *
                        </label>

                        <input
                            v-model="form.customer_name"
                            type="text"
                            class="contract-field"
                        >

                    </div>
<div>

                        <label class="contract-label">
                            ИНН
                        </label>

                        <input
                            v-model="form.customer_inn"
                            type="text"
                            class="contract-field"
                        >

                    </div>
<div>

                        <label class="contract-label">
                            КПП
                        </label>

                        <input
                            v-model="form.customer_kpp"
                            type="text"
                            class="contract-field"
                        >

                    </div>
<div>

                        <label class="contract-label">
                            ОГРН
                        </label>

                        <input
                            v-model="form.customer_ogrn"
                            type="text"
                            class="contract-field"
                        >

                    </div>
<div>

                        <label class="contract-label">
                            Программа *
                        </label>

                        <select
                            v-model="form.program_id"
                            @change="selectProgram"
                            class="contract-field contract-select"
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

                        <label class="contract-label">
                            Группа
                        </label>

                        <select
                            v-model="form.group_id"
                            @change="selectGroup"
                            class="contract-field contract-select"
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

                        <label class="contract-label">
                            Стоимость за человека *
                        </label>

                        <input
                            v-model="form.cost_per_person"
                            type="number"
                            min="0"
                            step="0.01"
                            @input="calculateTotal"
                            class="contract-field"
                        >

                    </div>
<div>

                        <label class="contract-label">
                            Общая сумма *
                        </label>

                        <input
                            v-model="form.total_cost"
                            type="number"
                            min="0"
                            step="0.01"
                            class="contract-field"
                        >

                    </div>
<div>

                        <label class="contract-label">
                            Статус
                        </label>

                        <select
                            v-model="form.status"
                            class="contract-field contract-select"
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
<div class="contract-span2">

                        <label class="contract-label">
                            Адрес заказчика
                        </label>

                        <textarea
                            v-model="form.customer_address"
                            rows="2"
                            class="contract-field contract-textarea"
                        ></textarea>

                    </div>
<div class="contract-span2">

                        <label class="contract-label">
                            Примечание
                        </label>

                        <textarea
                            v-model="form.note"
                            rows="3"
                            class="contract-field contract-textarea"
                        ></textarea>

                    </div>

                </div>


                <div class="contract-form-foot">

                    <button
                        @click="cancelEdit"
                        :disabled="saving"
                        class="contract-btn contract-btn-light"
                    >
                        Отмена
                    </button>


                    <button
                        @click="saveContract"
                        :disabled="saving"
                        class="contract-btn contract-btn-primary"
                    >
                        {{ saving ? 'Сохранение...' : 'Сохранить' }}
                    </button>

                </div>

            </div>
<template v-else>
<div class="contract-card">

                    <div class="contract-card-head">

                        <div class="contract-card-title">
                            Реквизиты договора
                        </div>

                    </div>


                    <div class="contract-info-grid">

                        <div>

                            <div class="contract-meta-label">
                                Номер договора
                            </div>

                            <div class="contract-value">
                                {{ contract.contract_number }}
                            </div>

                        </div>


                        <div>

                            <div class="contract-meta-label">
                                Дата договора
                            </div>

                            <div class="contract-value">
                                {{ formatDate(contract.contract_date) }}
                            </div>

                        </div>


                        <div>

                            <div class="contract-meta-label">
                                Статус
                            </div>

                            <span
                                :class="contractStatusClass(contract.status)"
                                class="contract-status"
                            >
                                {{ contract.status }}
                            </span>

                        </div>

                    </div>

                </div>
<div class="contract-card">

                    <div class="contract-card-head">

                        <div class="contract-card-title">
                            Заказчик
                        </div>

                    </div>


                    <div class="contract-info-grid">

                        <div class="col-span-3">

                            <div class="contract-meta-label">
                                Наименование
                            </div>

                            <div class="contract-value">
                                {{ contract.customer_name || '-' }}
                            </div>

                        </div>


                        <div>

                            <div class="contract-meta-label">
                                ИНН
                            </div>

                            <div class="contract-value">
                                {{ contract.customer_inn || '-' }}
                            </div>

                        </div>


                        <div>

                            <div class="contract-meta-label">
                                КПП
                            </div>

                            <div class="contract-value">
                                {{ contract.customer_kpp || '-' }}
                            </div>

                        </div>


                        <div>

                            <div class="contract-meta-label">
                                ОГРН
                            </div>

                            <div class="contract-value">
                                {{ contract.customer_ogrn || '-' }}
                            </div>

                        </div>


                        <div class="col-span-3">

                            <div class="contract-meta-label">
                                Адрес
                            </div>

                            <div class="contract-value">
                                {{ contract.customer_address || '-' }}
                            </div>

                        </div>

                    </div>

                </div>
<div class="contract-card">

                    <div class="contract-card-head">

                        <div class="contract-card-title">
                            Обучение
                        </div>

                    </div>


                    <div class="contract-info-grid">

                        <div>

                            <div class="contract-meta-label">
                                Программа
                            </div>

                            <div class="contract-value">
                                {{ contract.program?.program_name || '-' }}
                            </div>

                        </div>


                        <div>

                            <div class="contract-meta-label">
                                Группа
                            </div>

                            <div class="contract-value">
                                {{ contract.group?.group_name || '-' }}
                            </div>

                        </div>


                        <div>

                            <div class="contract-meta-label">
                                Стоимость за человека
                            </div>

                            <div class="contract-value">
                                {{ formatMoney(contract.cost_per_person) }} ₽
                            </div>

                        </div>


                        <div>

                            <div class="contract-meta-label">
                                Общая сумма
                            </div>

                            <div class="contract-value contract-value-strong">
                                {{ formatMoney(contract.total_cost) }} ₽
                            </div>

                        </div>


                        <div>

                            <div class="contract-meta-label">
                                Количество обучающихся
                            </div>

                            <div class="contract-value">
                                {{ contract.group?.enrollments?.length || 0 }}
                            </div>

                        </div>

                    </div>

                </div>
<div class="contract-card">

                    <div class="contract-card-head contract-card-head-row">

                        <div>

                            <div class="contract-card-title">
                                Обучающиеся
                            </div>

                            <div class="text-xs text-slate-500 mt-1">
                                Сотрудники, связанные с группой договора
                            </div>

                        </div>


                        <div class="contract-meta">
                            {{ contract.group?.enrollments?.length || 0 }}
                        </div>

                    </div>


                    <div
                        v-if="contract.group?.enrollments?.length"
                        class="contract-table-wrap"
                    >

                        <table class="contract-table">

                            <thead class="contract-thead">

                                <tr>

                                    <th class="contract-th">
                                        ФИО
                                    </th>

                                    <th class="contract-th">
                                        Организация
                                    </th>

                                    <th class="contract-th">
                                        Статус обучения
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                                <tr
                                    v-for="enrollment in contract.group.enrollments"
                                    :key="enrollment.id"
                                    class="contract-row"
                                >

                                    <td class="contract-cell contract-cell-dark">

                                        <a
                                            :href="`/people/${enrollment.person?.id}`"
                                            class="contract-person-link"
                                        >
                                            {{ enrollment.person?.last_name }}
                                            {{ enrollment.person?.first_name }}
                                            {{ enrollment.person?.middle_name || '' }}
                                        </a>

                                    </td>


                                    <td class="contract-cell contract-cell-muted">

                                        {{
                                            enrollment.person?.organization?.short_name
                                            ||
                                            enrollment.person?.organization?.full_name
                                            ||
                                            'Без организации'
                                        }}

                                    </td>


                                    <td class="px-5 py-4">

                                        <span class="contract-status-muted">
                                            {{ enrollment.status }}
                                        </span>

                                    </td>

                                </tr>

                            </tbody>

                        </table>

                    </div>


                    <div
                        v-else
                        class="contract-empty"
                    >
                        В группе пока нет обучающихся
                    </div>

                </div>
<div class="contract-card">

                    <div class="contract-card-head">

                        <div class="contract-card-title">
                            Документ
                        </div>

                    </div>


                    <div class="contract-card-body">

                        <div
                            v-if="contract.document_path"
                            class="contract-doc"
                        >
                            {{ contract.document_path }}
                        </div>

                        <div
                            v-else
                            class="contract-muted"
                        >
                            Документ не прикреплён
                        </div>

                    </div>

                </div>
<div class="contract-card">

                    <div class="contract-card-head">

                        <div class="contract-card-title">
                            Примечание
                        </div>

                    </div>


                    <div class="contract-note">

                        <span v-if="contract.note">
                            {{ contract.note }}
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

    </AppLayout>
</template>