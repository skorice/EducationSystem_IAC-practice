<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Services\XlsxExportService;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function index(Request $request)
    {
        $query = Organization::query();

        // Поиск
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->whereRaw(
                    'full_name ILIKE ?',
                    ["%{$search}%"]
                )
                    ->orWhereRaw(
                        'short_name ILIKE ?',
                        ["%{$search}%"]
                    )
                    ->orWhereRaw(
                        'inn ILIKE ?',
                        ["%{$search}%"]
                    )
                    ->orWhereRaw(
                        'kpp ILIKE ?',
                        ["%{$search}%"]
                    )
                    ->orWhereRaw(
                        'phone ILIKE ?',
                        ["%{$search}%"]
                    )
                    ->orWhereRaw(
                        'email ILIKE ?',
                        ["%{$search}%"]
                    );
            });
        }

        // Фильтр по статусу
        if ($request->status === 'active') {
            $query->whereNull('deleted_at');
        }

        if ($request->status === 'deleted') {
            $query->whereNotNull('deleted_at');
        }

        return response()->json(
            $query->orderBy('id', 'desc')->get()
        );
    }

    /**
     * Выгрузка организаций в XLSX.
     * Учитывает текущие поиск и фильтр по статусу.
     */
    public function exportXlsx(
        Request $request,
        XlsxExportService $xlsx
    ) {
        $query = Organization::query();

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->whereRaw(
                    'full_name ILIKE ?',
                    ["%{$search}%"]
                )
                    ->orWhereRaw(
                        'short_name ILIKE ?',
                        ["%{$search}%"]
                    )
                    ->orWhereRaw(
                        'inn ILIKE ?',
                        ["%{$search}%"]
                    )
                    ->orWhereRaw(
                        'kpp ILIKE ?',
                        ["%{$search}%"]
                    )
                    ->orWhereRaw(
                        'phone ILIKE ?',
                        ["%{$search}%"]
                    )
                    ->orWhereRaw(
                        'email ILIKE ?',
                        ["%{$search}%"]
                    );
            });
        }

        if ($request->status === 'active') {
            $query->whereNull('deleted_at');
        }

        if ($request->status === 'deleted') {
            $query->whereNotNull('deleted_at');
        }

        $organizations = $query
            ->orderBy('id', 'desc')
            ->get();

        $headers = [
            'ID',
            'Полное наименование',
            'Краткое наименование',
            'ИНН',
            'КПП',
            'ОГРН',
            'Юридический адрес',
            'Фактический адрес',
            'Телефон',
            'Email',
            'Контактное лицо',
            'Должность контактного лица',
            'Примечание',
            'Статус',
        ];

        $rows = $organizations->map(function ($organization) {
            return [
                $organization->id,
                $organization->full_name,
                $organization->short_name,
                $organization->inn,
                $organization->kpp,
                $organization->ogrn,
                $organization->legal_address,
                $organization->actual_address,
                $organization->phone,
                $organization->email,
                $organization->contact_person,
                $organization->contact_person_position,
                $organization->note,
                $organization->deleted_at
                    ? 'Архив'
                    : 'Активна',
            ];
        })->values()->all();

        return $xlsx->download(
            'organizations.xlsx',
            $headers,
            $rows
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:255',
            'inn' => 'nullable|string|max:12|unique:organizations,inn',
            'kpp' => 'nullable|string|max:9',
            'ogrn' => 'nullable|string|max:15',
            'legal_address' => 'nullable|string',
            'actual_address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_person_position' => 'nullable|string|max:255',
            'note' => 'nullable|string',
        ]);

        $organization = Organization::create($data);

        return response()->json(
            $organization,
            201
        );
    }

    public function show($id)
    {
        $organization = Organization::with('people')->findOrFail($id);

        return response()->json($organization);
    }

    public function update(Request $request, $id)
    {
        $organization = Organization::findOrFail($id);

        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:255',
            'inn' => 'nullable|string|max:12|unique:organizations,inn,' . $organization->id,
            'kpp' => 'nullable|string|max:9',
            'ogrn' => 'nullable|string|max:15',
            'legal_address' => 'nullable|string',
            'actual_address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_person_position' => 'nullable|string|max:255',
            'note' => 'nullable|string',
        ]);

        $organization->update($data);

        return response()->json(
            Organization::with('people')->find($organization->id)
        );
    }

    public function destroy($id)
    {
        $organization = Organization::findOrFail($id);

        $organization->update([
            'deleted_at' => now(),
        ]);

        return response()->json([
            'message' => 'Организация архивирована',
        ]);
    }

    public function restore($id)
    {
        $organization = Organization::findOrFail($id);

        $organization->update([
            'deleted_at' => null,
        ]);

        return response()->json([
            'message' => 'Организация восстановлена',
            'organization' => Organization::with('people')->find($organization->id),
        ]);
    }
}
