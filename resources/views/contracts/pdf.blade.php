<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">

    <title>
        Договор {{ $contract->contract_number }}
    </title>

    <style>
        @page {
            size: A4;
            margin: 20mm;
        }

        body {
            font-family: Arial, sans-serif;
            color: #111827;
            font-size: 12pt;
            line-height: 1.45;
        }

        h1 {
            text-align: center;
            font-size: 20pt;
            margin: 0 0 8px;
        }

        .number {
            text-align: center;
            font-weight: bold;
            font-size: 14pt;
            margin-bottom: 20px;
        }

        .date {
            text-align: right;
            margin-bottom: 24px;
        }

        h2 {
            font-size: 14pt;
            margin-top: 22px;
            margin-bottom: 8px;
        }

        .line {
            margin: 5px 0;
        }

        .label {
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #999;
            padding: 7px;
            text-align: left;
        }

        .total {
            font-weight: bold;
            font-size: 13pt;
            margin-top: 10px;
        }

        .signatures {
            margin-top: 70px;
        }

        .print-button {
            position: fixed;
            right: 20px;
            top: 20px;
            padding: 10px 16px;
            background: #0b4a3f;
            color: white;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
        }

        @media print {
            .print-button {
                display: none;
            }
        }
    </style>
</head>

<body>

<button
    class="print-button"
    onclick="window.print()"
>
    Сохранить / печать
</button>

<h1>ДОГОВОР НА ОБУЧЕНИЕ</h1>

<div class="number">
    № {{ $contract->contract_number }}
</div>

<div class="date">
    Дата формирования:
    {{ \Carbon\Carbon::parse($contract->contract_date)->format('d.m.Y') }}
</div>

<h2>1. ЗАКАЗЧИК</h2>

<div class="line">
    <span class="label">Наименование:</span>
    {{ $contract->customer_name ?: '-' }}
</div>

<div class="line">
    <span class="label">ИНН:</span>
    {{ $contract->customer_inn ?: '-' }}
</div>

<div class="line">
    <span class="label">КПП:</span>
    {{ $contract->customer_kpp ?: '-' }}
</div>

<div class="line">
    <span class="label">ОГРН:</span>
    {{ $contract->customer_ogrn ?: '-' }}
</div>

<div class="line">
    <span class="label">Адрес:</span>
    {{ $contract->customer_address ?: '-' }}
</div>

<h2>2. ОБУЧЕНИЕ</h2>

<div class="line">
    <span class="label">Программа:</span>
    {{ $contract->program?->program_name ?: '-' }}
</div>

<div class="line">
    <span class="label">Группа:</span>
    {{ $contract->group?->group_name ?: '-' }}
</div>

<div class="line">
    <span class="label">Стоимость одного обучающегося:</span>
    {{ number_format((float) $contract->cost_per_person, 2, ',', ' ') }}
    руб.
</div>

<div class="line">
    <span class="label">Количество обучающихся:</span>
    {{ $contract->group?->enrollments?->count() ?? 0 }}
</div>

<div class="total">
    Общая стоимость:
    {{ number_format((float) $contract->total_cost, 2, ',', ' ') }}
    руб.
</div>

<h2>3. ОБУЧАЮЩИЕСЯ</h2>

@php
    $students = $contract->group?->enrollments ?? collect();
@endphp

@if ($students->isEmpty())

    <p>Обучающиеся отсутствуют.</p>

@else

<table>
    <thead>
        <tr>
            <th style="width: 7%;">№</th>
            <th style="width: 53%;">ФИО</th>
            <th style="width: 40%;">Должность</th>
        </tr>
    </thead>

    <tbody>

        @foreach ($students as $index => $enrollment)

            @php
                $person = $enrollment->person;

                $fio = collect([
                    $person?->last_name,
                    $person?->first_name,
                    $person?->middle_name,
                ])
                    ->filter()
                    ->join(' ');
            @endphp

            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $fio ?: '-' }}</td>
                <td>{{ $person?->proffesion ?: '-' }}</td>
            </tr>

        @endforeach

    </tbody>
</table>

@endif

<h2>4. ПРИМЕЧАНИЕ</h2>

<div>
    {{ $contract->note ?: 'Примечание отсутствует.' }}
</div>

<div class="signatures">
    Заказчик: __________________________
    <br><br>
    Исполнитель: __________________________
</div>

<script>
    window.addEventListener('load', () => {
        setTimeout(() => {
            window.print()
        }, 300)
    })
</script>

</body>
</html>
