<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        if ($search === '') {
            return response()->json([]);
        }

        $like = "%{$search}%";
        $results = collect();

        // Организации
        $organizations = DB::table('organizations')
            ->where(function ($query) use ($like) {
                $query->where('full_name', 'ILIKE', $like)
                    ->orWhere('short_name', 'ILIKE', $like)
                    ->orWhere('inn', 'ILIKE', $like)
                    ->orWhere('kpp', 'ILIKE', $like)
                    ->orWhere('phone', 'ILIKE', $like)
                    ->orWhere('email', 'ILIKE', $like);
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'full_name', 'short_name', 'inn', 'phone']);

        foreach ($organizations as $organization) {
            $results->push([
                'type' => 'organization',
                'type_name' => 'Организация',
                'id' => $organization->id,
                'title' => $organization->full_name,
                'subtitle' => $organization->short_name
                    ?: ($organization->inn ? 'ИНН ' . $organization->inn : null),
                'url' => '/organizations/' . $organization->id,
            ]);
        }

        // Сотрудники
        $people = DB::table('people as p')
            ->leftJoin('organizations as o', 'o.id', '=', 'p.organization_id')
            ->where(function ($query) use ($like) {
                $query->where('p.last_name', 'ILIKE', $like)
                    ->orWhere('p.first_name', 'ILIKE', $like)
                    ->orWhere('p.middle_name', 'ILIKE', $like)
                    ->orWhere('p.phone', 'ILIKE', $like)
                    ->orWhere('p.email', 'ILIKE', $like)
                    ->orWhere('p.proffesion', 'ILIKE', $like)
                    ->orWhere('o.full_name', 'ILIKE', $like)
                    ->orWhere('o.short_name', 'ILIKE', $like);
            })
            ->orderByDesc('p.id')
            ->limit(5)
            ->get([
                'p.id',
                'p.last_name',
                'p.first_name',
                'p.middle_name',
                'p.proffesion',
                'o.short_name as organization_name',
                'o.full_name as organization_full_name',
            ]);

        foreach ($people as $person) {
            $fullName = trim($person->last_name . ' ' . $person->first_name . ' ' . ($person->middle_name ?? ''));

            $results->push([
                'type' => 'person',
                'type_name' => 'Сотрудник',
                'id' => $person->id,
                'title' => $fullName,
                'subtitle' => $person->proffesion
                    ?: ($person->organization_name ?: $person->organization_full_name),
                'url' => '/people/' . $person->id,
            ]);
        }

        // Программы
        $programs = DB::table('programs')
            ->where(function ($query) use ($like) {
                $query->where('program_name', 'ILIKE', $like)
                    ->orWhere('description', 'ILIKE', $like);
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'program_name', 'description']);

        foreach ($programs as $program) {
            $results->push([
                'type' => 'program',
                'type_name' => 'Программа',
                'id' => $program->id,
                'title' => $program->program_name,
                'subtitle' => $program->description ?: null,
                'url' => '/programs/' . $program->id,
            ]);
        }

        // Группы
        $groups = DB::table('groups as g')
            ->leftJoin('programs as p', 'p.id', '=', 'g.program_id')
            ->where(function ($query) use ($like) {
                $query->where('g.group_name', 'ILIKE', $like)
                    ->orWhere('p.program_name', 'ILIKE', $like);
            })
            ->orderByDesc('g.id')
            ->limit(5)
            ->get(['g.id', 'g.group_name', 'g.status', 'p.program_name']);

        foreach ($groups as $group) {
            $results->push([
                'type' => 'group',
                'type_name' => 'Группа',
                'id' => $group->id,
                'title' => $group->group_name,
                'subtitle' => $group->program_name ?: null,
                'url' => '/groups/' . $group->id,
            ]);
        }

        // Договоры
        $contracts = DB::table('contracts')
            ->where(function ($query) use ($like) {
                $query->where('contract_number', 'ILIKE', $like)
                    ->orWhere('customer_name', 'ILIKE', $like);
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'contract_number', 'customer_name', 'status']);

        foreach ($contracts as $contract) {
            $results->push([
                'type' => 'contract',
                'type_name' => 'Договор',
                'id' => $contract->id,
                'title' => $contract->contract_number,
                'subtitle' => $contract->customer_name,
                'url' => '/contracts/' . $contract->id,
            ]);
        }

        return response()->json($results->take(15)->values());
    }
}
