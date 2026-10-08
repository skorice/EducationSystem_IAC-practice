<script setup>
import AppLayout from '@/layouts/AppLayout.vue'
import '../../css/pages/welcome.css'
</script>

<template>
    <AppLayout>
<div class="dash-head">

            <div>
                <h1 class="dash-title">
                    Главная
                </h1>

                <p class="dash-subtitle">
                    Краткая информация по системе
                </p>
            </div>

            <div class="dash-date">
                4 октября 2026
            </div>

        </div>
<div class="dash-stats">

            <div class="dash-stat">
                <div class="dash-stat-label">
                    Организации
                </div>

                <div class="dash-title">
                    14
                </div>

                <div class="dash-stat-note dash-note-good">
                    +2 за последний месяц
                </div>
            </div>


            <div class="dash-stat">
                <div class="dash-stat-label">
                    Сотрудники
                </div>

                <div class="dash-title">
                    248
                </div>

                <div class="dash-stat-note">
                    231 активный
                </div>
            </div>


            <div class="dash-stat">
                <div class="dash-stat-label">
                    Группы обучения
                </div>

                <div class="dash-title">
                    12
                </div>

                <div class="dash-stat-note">
                    8 групп проходят обучение
                </div>
            </div>


            <div class="dash-stat">
                <div class="dash-stat-label">
                    Программы
                </div>

                <div class="dash-title">
                    8
                </div>

                <div class="dash-stat-note">
                    7 активных
                </div>
            </div>

        </div>
<div class="dash-content">
<div class="dash-list-card">

                <div class="dash-card-head">

                    <div>
                        <div class="dash-card-title">
                            Ближайшие окончания обучения
                        </div>

                        <div class="dash-card-subtitle">
                            Сотрудники, у которых заканчивается обучение
                        </div>
                    </div>

                    <a
                        href="/notifications"
                        class="dash-link"
                    >
                        Все уведомления
                    </a>

                </div>


                <table class="dash-table">

                    <thead class="dash-thead">

                        <tr>

                            <th class="dash-th">
                                Сотрудник
                            </th>

                            <th class="dash-th">
                                Организация
                            </th>

                            <th class="dash-th">
                                Программа
                            </th>

                            <th class="dash-th">
                                Дата
                            </th>

                            <th class="dash-th">
                                Статус
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <tr class="dash-row">

                            <td class="dash-cell dash-cell-dark">
                                Иванов Алексей
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                ООО Ромашка
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                Охрана труда
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                15.10.2026
                            </td>

                            <td class="dash-cell">
                                <span class="dash-badge dash-badge-soon">
                                    Скоро
                                </span>
                            </td>

                        </tr>


                        <tr class="dash-row">

                            <td class="dash-cell dash-cell-dark">
                                Петрова Мария
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                АО ТехноПром
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                Пожарная безопасность
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                20.10.2026
                            </td>

                            <td class="dash-cell">
                                <span class="dash-badge dash-badge-soon">
                                    Скоро
                                </span>
                            </td>

                        </tr>


                        <tr class="dash-row">

                            <td class="dash-cell dash-cell-dark">
                                Смирнов Дмитрий
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                ООО СтройКомплект
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                Электробезопасность
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                05.11.2026
                            </td>

                            <td class="dash-cell">
                                <span class="dash-badge dash-badge-ok">
                                    В срок
                                </span>
                            </td>

                        </tr>


                        <tr class="dash-row">

                            <td class="dash-cell dash-cell-dark">
                                Кузнецова Елена
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                ООО Вектор
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                Оказание первой помощи
                            </td>

                            <td class="dash-cell dash-cell-muted">
                                10.11.2026
                            </td>

                            <td class="dash-cell">
                                <span class="dash-badge dash-badge-ok">
                                    В срок
                                </span>
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>
<div class="dash-card">

                <div class="dash-card-head dash-card-head-static">

                    <div class="dash-card-title">
                        Требует внимания
                    </div>

                    <div class="dash-card-subtitle">
                        Состояние системы
                    </div>

                </div>


                <div class="dash-alerts">

                    <div class="dash-alert">

                        <div class="dash-alert-icon dash-alert-icon-red">
                            !
                        </div>

                        <div class="dash-alert-body">
                            <div class="dash-alert-title">
                                Заканчивается обучение
                            </div>

                            <div class="dash-alert-note">
                                в ближайшие 30 дней
                            </div>
                        </div>

                        <div class="dash-alert-count dash-count-red">
                            5
                        </div>

                    </div>


                    <div class="dash-alert">

                        <div class="dash-alert-icon dash-alert-icon-amber">
                            ↻
                        </div>

                        <div class="dash-alert-body">
                            <div class="dash-alert-title">
                                Требуется повторное обучение
                            </div>

                            <div class="dash-alert-note">
                                необходимо проверить
                            </div>
                        </div>

                        <div class="dash-alert-count dash-count-amber">
                            13
                        </div>

                    </div>


                    <div class="dash-alert">

                        <div class="dash-alert-icon dash-alert-icon-yellow">
                            ₽
                        </div>

                        <div class="dash-alert-body">
                            <div class="dash-alert-title">
                                Требуют проверки договоры
                            </div>

                            <div class="dash-alert-note">
                                есть незавершённые
                            </div>
                        </div>

                        <div class="dash-alert-count dash-count-amber">
                            2
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </AppLayout>
</template>