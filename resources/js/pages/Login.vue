<script setup>
import { useForm } from '@inertiajs/vue3'
import '../../css/pages/login.css'

const form = useForm({
    login: '',
    password: '',
})

const submit = () => {
    form.post('/login')
}
</script>

<template>
    <div class="login-page">
        <div class="login-wrap">
            <div class="login-heading">
                <h1 class="login-title">
                    Система учета
                </h1>

                <p class="login-subtitle">
                    обучающихся
                </p>
            </div>

            <div class="login-card">
                <div class="login-card-head">
                    <h2 class="login-card-title">
                        Вход в систему
                    </h2>

                    <p class="login-card-subtitle">
                        Введите логин и пароль
                    </p>
                </div>

                <form
                    @submit.prevent="submit"
                    class="login-form"
                >
                    <div class="login-field">
                        <label class="login-label">
                            Логин
                        </label>

                        <input
                            v-model="form.login"
                            type="text"
                            autocomplete="username"
                            placeholder="Введите логин"
                            class="login-input"
                        >

                        <div
                            v-if="form.errors.login"
                            class="login-error"
                        >
                            {{ form.errors.login }}
                        </div>
                    </div>

                    <div class="login-field">
                        <label class="login-label">
                            Пароль
                        </label>

                        <input
                            v-model="form.password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Введите пароль"
                            class="login-input"
                        >

                        <div
                            v-if="form.errors.password"
                            class="login-error"
                        >
                            {{ form.errors.password }}
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="login-submit"
                    >
                        {{
                            form.processing
                                ? 'Вход...'
                                : 'Войти'
                        }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>
