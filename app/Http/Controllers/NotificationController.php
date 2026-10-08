<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();

        $query = Enrollment::with([
            'person.organization',
            'program',
        ])
            ->where('status', 'Прошел обучение')
            ->whereNotNull('next_training_date')
            ->whereHas('person', function ($q) {
                $q->where('status', 'Активен');
            });

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->whereHas('person', function ($personQuery) use ($search) {
                    $personQuery
                        ->whereRaw('last_name ILIKE ?', ["%{$search}%"])
                        ->orWhereRaw('first_name ILIKE ?', ["%{$search}%"])
                        ->orWhereRaw('middle_name ILIKE ?', ["%{$search}%"]);
                })
                    ->orWhereHas('program', function ($programQuery) use ($search) {
                        $programQuery->whereRaw('program_name ILIKE ?', ["%{$search}%"]);
                    })
                    ->orWhereHas('person.organization', function ($organizationQuery) use ($search) {
                        $organizationQuery
                            ->whereRaw('full_name ILIKE ?', ["%{$search}%"])
                            ->orWhereRaw('short_name ILIKE ?', ["%{$search}%"]);
                    });
            });
        }

        $enrollments = $query->get();

        $notifications = $enrollments
            ->map(function ($enrollment) use ($today) {
                $nextDate = Carbon::parse($enrollment->next_training_date)->startOfDay();
                $days = $today->diffInDays($nextDate, false);

                // У каждой программы свой порог уведомления, по умолчанию 60 дней.
                $advanceDays = (int) ($enrollment->program?->notification_advance_days ?? 60);
                $status = $days < 0 ? 'Просрочено' : 'Скоро обучение';

                if ($days < 60) {
                    $color = 'red';
                } elseif ($days <= 90) {
                    $color = 'yellow';
                } elseif ($days > 120) {
                    $color = 'green';
                } else {
                    $color = 'neutral';
                }

                return [
                    'id' => $enrollment->id,
                    'person_id' => $enrollment->person_id,
                    'person' => $enrollment->person
                        ? trim(
                            $enrollment->person->last_name . ' ' .
                            $enrollment->person->first_name . ' ' .
                            ($enrollment->person->middle_name ?? '')
                        )
                        : '-',
                    'organization' =>
                        $enrollment->person?->organization?->short_name
                        ?? $enrollment->person?->organization?->full_name
                        ?? 'Без организации',
                    'program' => $enrollment->program?->program_name ?? '-',
                    'lastTraining' => $enrollment->completion_date
                        ? Carbon::parse($enrollment->completion_date)->format('d.m.Y')
                        : '-',
                    'nextTraining' => $nextDate->format('d.m.Y'),
                    'days' => $days,
                    'status' => $status,
                    'color' => $color,
                    'advanceDays' => $advanceDays,
                ];
            })
            ->filter(fn ($item) => $item['days'] <= $item['advanceDays'])
            ->sortBy(fn ($item) => [
                $item['status'] === 'Просрочено' ? 0 : 1,
                $item['days'],
            ])
            ->values();

        $status = $request->input('status');

        if ($status === 'overdue') {
            $notifications = $notifications->where('status', 'Просрочено')->values();
        } elseif ($status === 'soon') {
            $notifications = $notifications->where('status', 'Скоро обучение')->values();
        }

        $allForCounters = $enrollments
            ->map(function ($enrollment) use ($today) {
                if (!$enrollment->next_training_date) {
                    return null;
                }

                $nextDate = Carbon::parse($enrollment->next_training_date)->startOfDay();
                $days = $today->diffInDays($nextDate, false);
                $advanceDays = (int) ($enrollment->program?->notification_advance_days ?? 60);

                if ($days > $advanceDays) {
                    return null;
                }

                return $days < 0 ? 'Просрочено' : 'Скоро обучение';
            })
            ->filter();

        return response()->json([
            'notifications' => $notifications,
            'counts' => [
                'total' => $allForCounters->count(),
                'overdue' => $allForCounters->filter(fn ($status) => $status === 'Просрочено')->count(),
                'soon' => $allForCounters->filter(fn ($status) => $status === 'Скоро обучение')->count(),
            ],
        ]);
    }
}
