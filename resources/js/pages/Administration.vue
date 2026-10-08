<script setup>
import { ref, onMounted } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/administration.css'

const users = ref([])

const counts = ref({
    total: 0,
    admins: 0,
    methodists: 0,
})

const loading = ref(true)
const error = ref('')

const showForm = ref(false)
const editingUser = ref(null)
const saving = ref(false)
const formError = ref('')

const form = ref({
    full_name: '',
    login: '',
    password: '',
    role: 'Методист',
    status: 'Активен',
})


const loadUsers = async () => {
    loading.value = true
    error.value = ''

    try {
        const response = await fetch(
            '/api/administration',
            {
                headers: {
                    'Accept': 'application/json',
                },
            }
        )

        const data = await response.json()

        if (!response.ok) {
            throw new Error(
                data.message ||
                `Ошибка API ${response.status}`
            )
        }

        users.value = data.users || []

        counts.value = data.counts || {
            total: 0,
            admins: 0,
            methodists: 0,
        }

    } catch (err) {
        console.error(err)

        users.value = []

        error.value =
            err.message ||
            'Не удалось загрузить пользователей'

    } finally {
        loading.value = false
    }
}


const resetForm = () => {
    form.value = {
        full_name: '',
        login: '',
        password: '',
        role: 'Методист',
        status: 'Активен',
    }

    editingUser.value = null
    formError.value = ''
}


const openCreate = () => {
    resetForm()
    showForm.value = true
}


const openEdit = (user) => {
    editingUser.value = user

    form.value = {
        full_name: user.full_name || '',
        login: user.login || '',
        password: '',
        role: user.role || 'Методист',
        status: user.status || 'Активен',
    }

    formError.value = ''
    showForm.value = true
}


const closeForm = () => {
    if (saving.value) {
        return
    }

    showForm.value = false
    resetForm()
}


const saveUser = async () => {
    formError.value = ''

    if (!form.value.full_name.trim()) {
        formError.value = 'Укажите ФИО'
        return
    }

    if (!form.value.login.trim()) {
        formError.value = 'Укажите логин'
        return
    }

    if (
        !editingUser.value &&
        !form.value.password.trim()
    ) {
        formError.value = 'Укажите пароль'
        return
    }

    saving.value = true

    try {
        const url = editingUser.value
            ? `/api/administration/users/${editingUser.value.id}`
            : '/api/administration/users'

        const method = editingUser.value
            ? 'PUT'
            : 'POST'

        const payload = {
            full_name: form.value.full_name,
            login: form.value.login,
            role: form.value.role,
            status: form.value.status,
        }

        if (form.value.password.trim()) {
            payload.password =
                form.value.password
        }

        const response = await fetch(
            url,
            {
                method,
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
                        : 'Проверьте данные'
            } else {
                formError.value =
                    data.message ||
                    'Не удалось сохранить пользователя'
            }

            return
        }

        showForm.value = false
        resetForm()

        await loadUsers()

    } catch (err) {
        console.error(err)

        formError.value =
            err.message ||
            'Ошибка соединения с сервером'

    } finally {
        saving.value = false
    }
}


const toggleStatus = async (user) => {
    const action =
        user.status === 'Активен'
            ? 'заблокировать'
            : 'разблокировать'

    if (
        !confirm(
            `Вы уверены, что хотите ${action} пользователя "${user.login}"?`
        )
    ) {
        return
    }

    try {
        const response = await fetch(
            `/api/administration/users/${user.id}/toggle-status`,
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
                data.message ||
                'Не удалось изменить статус'
            )
        }

        await loadUsers()

    } catch (err) {
        console.error(err)

        alert(
            err.message ||
            'Ошибка изменения статуса'
        )
    }
}


const formatDate = (date) => {
    if (!date) {
        return '-'
    }

    const value = String(date)
        .replace('T', ' ')

    const parts = value.split(' ')

    if (parts.length < 2) {
        return value
    }

    const dateParts =
        parts[0].split('-')

    if (dateParts.length !== 3) {
        return value
    }

    return `${dateParts[2]}.${dateParts[1]}.${dateParts[0]} ${parts[1].slice(0, 5)}`
}


onMounted(() => {
    loadUsers()
})
</script>


<template>

    <AppLayout>

        <div class="page">
<div class="head">

                <div>

                    <h1 class="title">
                        Администрирование
                    </h1>

                    <p class="subtitle">
                        Пользователи и настройки доступа к системе
                    </p>

                </div>


                <button
                    @click="openCreate"
                    class="btn btn-main"
                >
                    + Добавить пользователя
                </button>

            </div>
<div
                v-if="error"
                class="alert"
            >
                {{ error }}
            </div>
<div class="card">

                <div class="card-head">

                    <div class="card-title">
                        Пользователи системы
                    </div>

                    <div class="muted">
                        Управление учётными записями и ролями
                    </div>

                </div>


                <table class="table">

                    <thead class="thead">

                        <tr>

                            <th class="th">
                                Логин
                            </th>

                            <th class="th">
                                Роль
                            </th>

                            <th class="th">
                                Последний вход
                            </th>

                            <th class="th">
                                Статус
                            </th>

                            <th class="th th-right">
                                Действия
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <tr v-if="loading">

                            <td
                                colspan="5"
                                class="empty"
                            >
                                Загрузка пользователей...
                            </td>

                        </tr>


                        <tr v-else-if="users.length === 0">

                            <td
                                colspan="5"
                                class="empty"
                            >
                                Пользователи не найдены
                            </td>

                        </tr>


                        <tr
                            v-for="user in users"
                            :key="user.id"
                            class="row"
                        >

                            <td class="cell">

                                <div class="card-title">
                                    {{ user.login }}
                                </div>

                                <div
                                    v-if="user.full_name"
                                    class="muted"
                                >
                                    {{ user.full_name }}
                                </div>

                            </td>


                            <td class="cell text-muted">
                                {{ user.role }}
                            </td>


                            <td class="cell text-muted">
                                {{ formatDate(user.last_login_at) }}
                            </td>


                            <td class="cell">

                                <span
                                    :class="user.status === 'Активен' ? 'status-active' : 'status-blocked'"
                                    class="status"
                                >
                                    {{ user.status }}
                                </span>

                            </td>


                            <td class="cell cell-right">

                                <button
                                    @click="openEdit(user)"
                                    class="action-edit"
                                >
                                    Изменить
                                </button>


                                <button
                                    @click="toggleStatus(user)"
                                    class="action-status"
                                >
                                    {{
                                        user.status === 'Активен'
                                            ? 'Заблокировать'
                                            : 'Разблокировать'
                                    }}
                                </button>

                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </div>
<div
            v-if="showForm"
            class="modal"
            @click.self="closeForm"
        >

            <div class="modal-box">

                <div class="modal-head">

                    <div>

                        <div class="modal-title">
                            {{
                                editingUser
                                    ? 'Редактирование пользователя'
                                    : 'Добавить пользователя'
                            }}
                        </div>

                        <div class="subtitle">
                            Учётная запись и права доступа
                        </div>

                    </div>


                    <button
                        @click="closeForm"
                        :disabled="saving"
                        class="close"
                    >
                        ×
                    </button>

                </div>


                <div
                    v-if="formError"
                    class="alert modal-alert"
                >
                    {{ formError }}
                </div>


                <div class="form">
<div>

                        <label class="label">
                            ФИО *
                        </label>

                        <input
                            v-model="form.full_name"
                            type="text"
                            class="input"
                        >

                    </div>
<div>

                        <label class="label">
                            Логин *
                        </label>

                        <input
                            v-model="form.login"
                            type="text"
                            class="input"
                        >

                    </div>
<div>

                        <label class="label">
                            {{
                                editingUser
                                    ? 'Новый пароль'
                                    : 'Пароль *'
                            }}
                        </label>

                        <input
                            v-model="form.password"
                            type="password"
                            class="input"
                        >

                    </div>
<div>

                        <label class="label">
                            Роль
                        </label>

                        <select
                            v-model="form.role"
                            class="select"
                        >

                            <option value="Администратор">
                                Администратор
                            </option>

                            <option value="Методист">
                                Методист
                            </option>

                        </select>

                    </div>
<div>

                        <label class="label">
                            Статус
                        </label>

                        <select
                            v-model="form.status"
                            class="select"
                        >

                            <option value="Активен">
                                Активен
                            </option>

                            <option value="Заблокирован">
                                Заблокирован
                            </option>

                        </select>

                    </div>

                </div>


                <div class="modal-foot">

                    <button
                        @click="closeForm"
                        :disabled="saving"
                        class="btn btn-cancel"
                    >
                        Отмена
                    </button>


                    <button
                        @click="saveUser"
                        :disabled="saving"
                        class="btn btn-main" :class="{ loading: saving }"
                    >
                        {{
                            saving
                                ? 'Сохранение...'
                                : 'Сохранить'
                        }}
                    </button>

                </div>

            </div>

        </div>

    </AppLayout>
</template>