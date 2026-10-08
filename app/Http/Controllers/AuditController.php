<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('audit_logs as a')

            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')

            ->leftJoin('organizations as org', function ($join) {
                $join->on('org.id', '=', 'a.entity_id')
                    ->whereRaw('LOWER(a.entity_type) = ?', ['organization']);
            })

            ->leftJoin('people as pe', function ($join) {
                $join->on('pe.id', '=', 'a.entity_id')
                    ->whereRaw('LOWER(a.entity_type) = ?', ['person']);
            })

            ->leftJoin('programs as pr', function ($join) {
                $join->on('pr.id', '=', 'a.entity_id')
                    ->whereRaw('LOWER(a.entity_type) = ?', ['program']);
            })

            ->leftJoin('groups as gr', function ($join) {
                $join->on('gr.id', '=', 'a.entity_id')
                    ->whereRaw('LOWER(a.entity_type) = ?', ['group']);
            })

            ->leftJoin('contracts as co', function ($join) {
                $join->on('co.id', '=', 'a.entity_id')
                    ->whereRaw('LOWER(a.entity_type) = ?', ['contract']);
            })

            ->leftJoin('educations as ed', function ($join) {
                $join->on('ed.id', '=', 'a.entity_id')
                    ->whereRaw('LOWER(a.entity_type) = ?', ['education']);
            })

            ->leftJoin('enrollments as en', function ($join) {
                $join->on('en.id', '=', 'a.entity_id')
                    ->whereRaw('LOWER(a.entity_type) = ?', ['enrollment']);
            })

            ->leftJoin('users as target_user', function ($join) {
                $join->on('target_user.id', '=', 'a.entity_id')
                    ->whereIn(DB::raw('LOWER(a.entity_type)'), ['user', 'account']);
            })

            ->select([
                'a.id',
                'a.created_at',

                'u.login as user_login',
                'u.full_name as user_name',

                DB::raw('LOWER(a.entity_type) as entity_type'),
                'a.entity_id',
                'a.action',

                'org.full_name as organization_name',
                'org.short_name as organization_short_name',

                'pe.last_name as person_last_name',
                'pe.first_name as person_first_name',
                'pe.middle_name as person_middle_name',

                'pr.program_name',

                'gr.group_name',

                'co.contract_number',

                'ed.institution_name as education_institution',
                'ed.profession as education_profession',

                'target_user.login as target_user_login',
                'target_user.full_name as target_user_name',
            ]);

        // Поиск

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('u.login', 'ILIKE', "%{$search}%")
                    ->orWhere('u.full_name', 'ILIKE', "%{$search}%")

                    ->orWhere('a.entity_type', 'ILIKE', "%{$search}%")

                    ->orWhere('a.action', 'ILIKE', "%{$search}%")

                    ->orWhereRaw(
                        'CAST(a.entity_id AS TEXT) ILIKE ?',
                        ["%{$search}%"]
                    )

                    ->orWhere('org.full_name', 'ILIKE', "%{$search}%")
                    ->orWhere('org.short_name', 'ILIKE', "%{$search}%")

                    ->orWhere('pe.last_name', 'ILIKE', "%{$search}%")
                    ->orWhere('pe.first_name', 'ILIKE', "%{$search}%")
                    ->orWhere('pe.middle_name', 'ILIKE', "%{$search}%")

                    ->orWhere('pr.program_name', 'ILIKE', "%{$search}%")

                    ->orWhere('gr.group_name', 'ILIKE', "%{$search}%")

                    ->orWhere('co.contract_number', 'ILIKE', "%{$search}%")

                    ->orWhere('target_user.login', 'ILIKE', "%{$search}%")
                    ->orWhere('target_user.full_name', 'ILIKE', "%{$search}%");
            });
        }

        // Фильтр по типу действия

        if ($request->filled('action')) {
            switch ($request->action) {
                case 'create':
                    $query->where(function ($q) {
                        $q->where('a.action', 'ILIKE', 'Создани%')
                            ->orWhere('a.action', 'ILIKE', 'Создан%')
                            ->orWhere('a.action', 'ILIKE', 'Добавлен%');
                    });
                    break;

                case 'update':
                    $query->where(function ($q) {
                        $q->where('a.action', 'ILIKE', 'Изменени%')
                            ->orWhere('a.action', 'ILIKE', 'Изменен%')
                            ->orWhere('a.action', 'ILIKE', 'Обновлен%')
                            ->orWhere('a.action', 'ILIKE', 'Обновлени%');
                    });
                    break;

                case 'delete':
                    $query->where(function ($q) {
                        $q->where('a.action', 'ILIKE', 'Удалени%')
                            ->orWhere('a.action', 'ILIKE', 'Удален%');
                    });
                    break;

                case 'archive':
                    $query->where('a.action', 'ILIKE', 'Архив%');
                    break;

                case 'block':
                    $query->where(function ($q) {
                        $q->where('a.action', 'ILIKE', 'Заблок%')
                            ->orWhere('a.action', 'ILIKE', 'Блокиров%');
                    });
                    break;
            }
        }

        // Фильтр по сущности

        if ($request->filled('entity_type')) {
            $query->whereRaw(
                'LOWER(a.entity_type) = LOWER(?)',
                [$request->entity_type]
            );
        }

        // Сортировка

        $logs = $query
            ->orderByDesc('a.created_at')
            ->orderByDesc('a.id')
            ->get();

        // Нормализуем данные для Vue

        $logs = $logs->map(function ($log) {
            $entityNames = [
                'organization' => 'Организация',
                'person' => 'Сотрудник',
                'program' => 'Программа',
                'group' => 'Группа',
                'enrollment' => 'Обучение',
                'education' => 'Образование',
                'contract' => 'Договор',
                'user' => 'Учетная запись',
                'account' => 'Учетная запись',
            ];

            $type = strtolower((string) $log->entity_type);

            $entityName = $entityNames[$type] ?? ($log->entity_type ?: '-');

            $recordName = '#' . $log->entity_id;

            if ($type === 'organization') {
                $recordName =
                    $log->organization_short_name
                    ?: $log->organization_name
                    ?: '#' . $log->entity_id;
            }

            if ($type === 'person') {
                $recordName = trim(
                    $log->person_last_name . ' ' .
                    $log->person_first_name . ' ' .
                    ($log->person_middle_name ?? '')
                );

                if (!$recordName) {
                    $recordName = '#' . $log->entity_id;
                }
            }

            if ($type === 'program') {
                $recordName =
                    $log->program_name
                    ?: '#' . $log->entity_id;
            }

            if ($type === 'group') {
                $recordName =
                    $log->group_name
                    ?: '#' . $log->entity_id;
            }

            if ($type === 'contract') {
                $recordName =
                    $log->contract_number
                    ?: '#' . $log->entity_id;
            }

            if ($type === 'education') {
                $recordName =
                    $log->education_institution
                    ?: $log->education_profession
                    ?: '#' . $log->entity_id;
            }

            if ($type === 'user' || $type === 'account') {
                $recordName =
                    $log->target_user_login
                    ?: $log->target_user_name
                    ?: '#' . $log->entity_id;
            }

            return [
                'id' => $log->id,
                'created_at' => $log->created_at,
                'user_login' => $log->user_login,
                'user_name' => $log->user_name,
                'entity_type' => $type,
                'entity_name' => $entityName,
                'entity_id' => $log->entity_id,
                'record_name' => $recordName,
                'action' => $log->action,
            ];
        })->values();

        return response()->json($logs);
    }
}
