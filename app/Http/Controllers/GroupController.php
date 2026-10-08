<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Program;
use App\Models\Person;
use App\Models\Enrollment;
use Illuminate\Http\Request;

class GroupController extends Controller
{

    public function index(Request $request)
    {
        $query = Group::with('program')
            ->withCount('enrollments');

        // Поиск
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereRaw(
                    'group_name ILIKE ?',
                    ["%{$search}%"]
                )
                ->orWhereHas('program', function ($programQuery) use ($search) {
                    $programQuery->whereRaw(
                        'program_name ILIKE ?',
                        ["%{$search}%"]
                    );
                });
            });
        }

        // Фильтр по программе
        if ($request->filled('program_id')) {
            $query->where(
                'program_id',
                $request->program_id
            );
        }

        // Фильтр по статусу
        if ($request->filled('status')) {
            $query->where(
                'status',
                $request->status
            );
        }
        return response()->json(
            $query
                ->orderBy('id', 'desc')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'group_name' => 'required|string|max:255',
            'program_id' => 'required|exists:programs,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:Набор,Идет обучение,Завершена,Отменена',
            'note' => 'nullable|string',
        ]);
        $group = Group::create($data);
        return response()->json(
            Group::with('program')->find($group->id),
            201
        );
    }

    public function show($id)
    {
        $group = Group::with([
            'program',
            'enrollments.person.organization',
        ])
            ->withCount('enrollments')
            ->findOrFail($id);
        return response()->json($group);
    }

    public function update(Request $request, $id)
    {
        $group = Group::findOrFail($id);
        $data = $request->validate([
            'group_name' => 'required|string|max:255',
            'program_id' => 'required|exists:programs,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:Набор,Идет обучение,Завершена,Отменена',
            'note' => 'nullable|string',
        ]);
        $group->update($data);
        return response()->json(
            Group::with('program')
                ->withCount('enrollments')
                ->find($group->id)
        );
    }

    public function programs()
    {
        return response()->json(
            Program::where('status', 'Активна')
                ->orderBy('program_name')
                ->get([
                    'id',
                    'program_name',
                ])
        );
    }

    public function people()
    {
        return response()->json(
            Person::with('organization')
                ->where('status', 'Активен')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
        );
    }

    public function enroll(Request $request, $id)
    {
        $group = Group::findOrFail($id);
        $data = $request->validate([
            'person_id' => 'required|exists:people,id',
            'force' => 'nullable|boolean',
        ]);
        $person = Person::findOrFail($data['person_id']);
        $program = Program::findOrFail($group->program_id);
        // 1. Проверка увольнения
        if ($person->status !== 'Активен') {
            return response()->json([
                'message' => 'Уволенного сотрудника нельзя зачислить в группу',
            ], 422);
        }
        // 2. Проверка дублирования
        $exists = Enrollment::where('group_id', $group->id)
            ->where('person_id', $person->id)
            ->exists();
        if ($exists) {
            return response()->json([
                'message' => 'Сотрудник уже зачислен в эту группу',
            ], 422);
        }
        // 3. Проверка образования
        $educationRequirement = $program->requirements;

        // Дополнительная проверка не нужна, если программа не требует определённого образования.
        if (
            !empty($educationRequirement) &&
            $educationRequirement !== 'Не требуется'
        ) {
            $hasRequiredEducation = $person
                ->educations()
                ->where('education_level', $educationRequirement)
                ->exists();
            // Если образование не подходит, возвращаем предупреждение.
            // force=true позволяет пользователю подтвердить зачисление.
            if (!$hasRequiredEducation && !$request->boolean('force')) {
                return response()->json([
                    'message' => 'У сотрудника нет подтвержденного образования, требуемого программой.',
                    'education_warning' => true,
                    'required_education' => $educationRequirement,
                    'person' => [
                        'id' => $person->id,
                        'full_name' => trim(
                            $person->last_name . ' ' .
                            $person->first_name . ' ' .
                            ($person->middle_name ?? '')
                        ),
                    ],
                ], 422);
            }
        }
        // 4. Создание зачисления
        $enrollment = Enrollment::create([
            'person_id' => $person->id,
            'group_id' => $group->id,
            'program_id' => $group->program_id,
            'status' => 'Зачислен',
        ]);
        return response()->json(
            $enrollment->load('person.organization'),
            201
        );
    }

    public function updateEnrollment(Request $request, $id, $enrollmentId)
    {
        $group = Group::findOrFail($id);
        $enrollment = Enrollment::where('id', $enrollmentId)
            ->where('group_id', $group->id)
            ->firstOrFail();
        $data = $request->validate([
            'status' => 'required|in:Зачислен,Обучается,Прошел обучение,Отчислен',
            'certificate_number' => 'nullable|string|max:255',
            'note' => 'nullable|string',
        ]);
        $enrollment->status = $data['status'];
        $enrollment->certificate_number =
            $data['certificate_number'] ?? null;
        $enrollment->note =
            $data['note'] ?? null;
        if ($data['status'] === 'Прошел обучение') {
            $completionDate = now();
            $enrollment->completion_date = $completionDate;
            $program = Program::findOrFail(
                $enrollment->program_id
            );
            switch ($program->periodicity) {
                case '1 год':
                    $enrollment->next_training_date =
                        $completionDate->copy()->addYear();
                    break;
                case '3 года':
                    $enrollment->next_training_date =
                        $completionDate->copy()->addYears(3);
                    break;
                case '5 лет':
                    $enrollment->next_training_date =
                        $completionDate->copy()->addYears(5);
                    break;
                case 'Произвольный срок (в месяцах)':
                    $months = (int) $program->periodicity_months;
                    if ($months > 0) {
                        $enrollment->next_training_date =
                            $completionDate->copy()->addMonths($months);
                    } else {
                        $enrollment->next_training_date = null;
                    }
                    break;
                case 'Не требуется':
                default:
                    $enrollment->next_training_date = null;
                    break;
            }
        } else {
            $enrollment->completion_date = null;
            $enrollment->next_training_date = null;
        }
        $enrollment->save();
        return response()->json(
            $enrollment->load([
                'person.organization',
                'group',
                'program',
            ])
        );
    }

    public function unenroll($id, $enrollmentId)
    {
        $group = Group::findOrFail($id);
        $enrollment = Enrollment::where('id', $enrollmentId)
            ->where('group_id', $group->id)
            ->firstOrFail();
        $enrollment->status = 'Отчислен';
        $enrollment->save();
        return response()->json([
            'message' => 'Сотрудник исключён из группы',
        ]);
    }
}
