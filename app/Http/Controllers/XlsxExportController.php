<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Group;
use App\Models\Enrollment;
use App\Services\XlsxExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class XlsxExportController extends Controller
{
    public function __construct(
        protected XlsxExportService $xlsx
    ) {
    }

    // Экспорт сотрудников.
    public function people(Request $request)
    {
        $query = Person::query()
            ->with('organization');
        // Поиск
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('last_name', 'ilike', "%{$search}%")
                    ->orWhere('first_name', 'ilike', "%{$search}%")
                    ->orWhere('middle_name', 'ilike', "%{$search}%")
                    ->orWhere('phone', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('proffesion', 'ilike', "%{$search}%")
                    ->orWhereHas('organization', function ($organizationQuery) use ($search) {
                        $organizationQuery
                            ->where('full_name', 'ilike', "%{$search}%")
                            ->orWhere('short_name', 'ilike', "%{$search}%");
                    });
            });
        }

        // Статус
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        } else {
            // Уволенные по умолчанию скрыты.
            $query->where('status', 'Активен');
        }

        // Организация
        if (
            $request->filled('organization_id') &&
            $request->input('organization_id') !== 'all'
        ) {
            $query->where(
                'organization_id',
                $request->input('organization_id')
            );
        }
        $people = $query
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
        $headers = [
            'ID',
            'Фамилия',
            'Имя',
            'Отчество',
            'Дата рождения',
            'Телефон',
            'Email',
            'Организация',
            'Должность',
            'Статус',
            'Дата увольнения',
        ];
        $rows = [];
        foreach ($people as $person) {
            $rows[] = [
                $person->id,
                $person->last_name,
                $person->first_name,
                $person->middle_name,
                $person->birth_date
                    ? Carbon::parse($person->birth_date)->format('d.m.Y')
                    : '',
                $person->phone,
                $person->email,
                $person->organization?->full_name
                    ?? $person->organization?->short_name
                    ?? '',
                $person->proffesion,
                $person->status,
                $person->dismissal_date
                    ? Carbon::parse($person->dismissal_date)->format('d.m.Y')
                    : '',
            ];
        }
        return $this->xlsx->download(
            'people.xlsx',
            $headers,
            $rows
        );
    }

    // Экспорт групп обучения.
    public function groups(Request $request)
    {
        $query = Group::query()
            ->with('program');
        // Поиск
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('group_name', 'ilike', "%{$search}%")
                    ->orWhere('note', 'ilike', "%{$search}%")
                    ->orWhereHas('program', function ($programQuery) use ($search) {
                        $programQuery->where(
                            'program_name',
                            'ilike',
                            "%{$search}%"
                        );
                    });
            });
        }

        // Статус
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        // Программа
        if (
            $request->filled('program_id') &&
            $request->input('program_id') !== 'all'
        ) {
            $query->where(
                'program_id',
                $request->input('program_id')
            );
        }
        $groups = $query
            ->withCount('enrollments')
            ->orderByDesc('start_date')
            ->get();
        $headers = [
            'ID',
            'Название группы',
            'Программа обучения',
            'Дата начала',
            'Дата окончания',
            'Статус',
            'Количество обучающихся',
            'Примечание',
        ];
        $rows = [];
        foreach ($groups as $group) {
            $rows[] = [
                $group->id,
                $group->group_name,
                $group->program?->program_name ?? '',
                $group->start_date
                    ? Carbon::parse($group->start_date)->format('d.m.Y')
                    : '',
                $group->end_date
                    ? Carbon::parse($group->end_date)->format('d.m.Y')
                    : '',
                $group->status,
                $group->enrollments_count,
                $group->note,
            ];
        }
        return $this->xlsx->download(
            'groups.xlsx',
            $headers,
            $rows
        );
    }

    // Экспорт обучающихся конкретной группы.
    public function groupPeople(int $id)
    {
        $group = Group::with('program')->findOrFail($id);
        $enrollments = Enrollment::query()
            ->with([
                'person.organization',
            ])
            ->where('group_id', $group->id)
            ->orderBy('id')
            ->get();
        $headers = [
            'ID записи',
            'ФИО',
            'Организация',
            'Должность',
            'Статус обучения',
            'Дата начала',
            'Дата окончания',
            'Дата прохождения',
            'Дата следующего обучения',
            'Номер удостоверения / сертификата',
            'Примечание',
        ];
        $rows = [];
        foreach ($enrollments as $enrollment) {
            $person = $enrollment->person;
            if (!$person) {
                continue;
            }
            $fullName = trim(
                $person->last_name . ' ' .
                $person->first_name . ' ' .
                ($person->middle_name ?? '')
            );
            $rows[] = [
                $enrollment->id,
                $fullName,
                $person->organization?->full_name
                    ?? $person->organization?->short_name
                    ?? '',
                $person->proffesion,
                $enrollment->status,
                $group->start_date
                    ? Carbon::parse($group->start_date)->format('d.m.Y')
                    : '',
                $group->end_date
                    ? Carbon::parse($group->end_date)->format('d.m.Y')
                    : '',
                $enrollment->completion_date
                    ? Carbon::parse($enrollment->completion_date)->format('d.m.Y')
                    : '',
                $enrollment->next_training_date
                    ? Carbon::parse($enrollment->next_training_date)->format('d.m.Y')
                    : '',
                $enrollment->certificate_number,
                $enrollment->note,
            ];
        }
        $filename = 'group_' . $group->id . '_people.xlsx';
        return $this->xlsx->download(
            $filename,
            $headers,
            $rows
        );
    }

    // Экспорт уведомлений о повторном обучении.
    public function notifications(Request $request)
    {
        $today = Carbon::today();
        $enrollments = Enrollment::query()
            ->with([
                'person.organization',
                'program',
                'group',
            ])
            ->where('status', 'Прошел обучение')
            ->whereNotNull('next_training_date')
            ->whereHas('person', function ($q) {
                $q->where('status', 'Активен');
            })
            ->get();
        $notifications = [];
        foreach ($enrollments as $enrollment) {
            if (!$enrollment->person || !$enrollment->program) {
                continue;
            }
            $nextDate = Carbon::parse(
                $enrollment->next_training_date
            );
            // Порог уведомления
            $advanceDays = (int) (
                $enrollment->program->notification_advance_days
                ?? 60
            );
            $limitDate = $today->copy()->addDays($advanceDays);
            // Если срок ещё слишком далеко - пропускаем.
            if ($nextDate->startOfDay()->gt($limitDate->startOfDay())) {
                continue;
            }
            // Поиск
            $person = $enrollment->person;
            $fullName = trim(
                $person->last_name . ' ' .
                $person->first_name . ' ' .
                ($person->middle_name ?? '')
            );
            $organization = $person->organization?->full_name
                ?? $person->organization?->short_name
                ?? '';
            $programName = $enrollment->program->program_name ?? '';
            if ($request->filled('search')) {
                $search = mb_strtolower(
                    trim($request->input('search'))
                );
                $searchable = mb_strtolower(
                    $fullName . ' ' .
                    $organization . ' ' .
                    $programName
                );
                if (!str_contains($searchable, $search)) {
                    continue;
                }
            }
            // Количество дней до / после срока.
            $days = $today->copy()->startOfDay()
                ->diffInDays(
                    $nextDate->copy()->startOfDay(),
                    false
                );
            // Цветовая индикация
            if ($days < 60) {
                $color = 'red';
            } elseif ($days >= 60 && $days <= 90) {
                $color = 'yellow';
            } elseif ($days > 120) {
                $color = 'green';
            } else {
                $color = 'neutral';
            }
            // Фильтр по цвету / статусу уведомления
            if (
                $request->filled('status') &&
                $request->input('status') !== 'all'
            ) {
                $status = $request->input('status');
                $statusMap = [
                    'red' => 'red',
                    'yellow' => 'yellow',
                    'green' => 'green',
                    'neutral' => 'neutral',
                    'Просрочено' => 'red',
                    'Красный' => 'red',
                    'Желтый' => 'yellow',
                    'Жёлтый' => 'yellow',
                    'Зеленый' => 'green',
                    'Зелёный' => 'green',
                ];
                if (
                    isset($statusMap[$status]) &&
                    $color !== $statusMap[$status]
                ) {
                    continue;
                }
            }
            $notifications[] = [
                'full_name' => $fullName,
                'organization' => $organization,
                'program' => $programName,
                'last_completion_date' => $enrollment->completion_date
                    ? Carbon::parse(
                        $enrollment->completion_date
                    )->format('d.m.Y')
                    : '',
                'next_training_date' => $nextDate->format('d.m.Y'),
                'days' => $days,
                'color' => $color,
            ];
        }

        // Сортировка по дате повторного обучения.
        usort(
            $notifications,
            function ($a, $b) {
                return Carbon::createFromFormat(
                    'd.m.Y',
                    $a['next_training_date']
                )->timestamp
                    <=>
                Carbon::createFromFormat(
                    'd.m.Y',
                    $b['next_training_date']
                )->timestamp;
            }
        );
        $headers = [
            'ФИО сотрудника',
            'Организация',
            'Программа обучения',
            'Дата последнего прохождения',
            'Дата следующего обучения',
            'Дни до / после срока',
            'Цвет',
        ];
        $rows = [];
        foreach ($notifications as $notification) {
            $rows[] = [
                $notification['full_name'],
                $notification['organization'],
                $notification['program'],
                $notification['last_completion_date'],
                $notification['next_training_date'],
                $notification['days'],
                $notification['color'],
            ];
        }
        return $this->xlsx->download(
            'notifications.xlsx',
            $headers,
            $rows
        );
    }
}
