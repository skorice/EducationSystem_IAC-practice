<?php

namespace App\Http\Controllers;

use App\Models\Program;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    public function index(Request $request)
    {
        $query = Program::query();

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('program_name', 'ILIKE', "%{$search}%")
                    ->orWhere('description', 'ILIKE', "%{$search}%");
            });
        }

        if ($request->input('status') === 'active') {
            $query->where('status', 'Активна');
        } elseif ($request->input('status') === 'archive') {
            $query->where('status', 'Архив');
        }

        if ($request->filled('requirements')) {
            $query->where('requirements', $request->input('requirements'));
        }

        return response()->json($query->orderByDesc('id')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'program_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'requirements' => 'nullable|in:Не требуется,Средне-профессиональное,Высшее',
            'periodicity' => 'required|in:Не требуется,1 год,3 года,5 лет,Произвольный срок (в месяцах)',
            'periodicity_months' => 'required_if:periodicity,Произвольный срок (в месяцах)|nullable|integer|min:1',
            'duration' => 'nullable|integer|min:1',
            'status' => 'required|in:Активна,Архив',
            'notification_advance_days' => 'nullable|integer|min:1',
        ]);

        if ($data['periodicity'] !== 'Произвольный срок (в месяцах)') {
            $data['periodicity_months'] = null;
        }

        $data['notification_advance_days'] = (int) ($data['notification_advance_days'] ?? 60);

        $program = Program::create($data);

        return response()->json($program, 201);
    }

    public function show($id)
    {
        return response()->json(Program::with('groups')->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $program = Program::findOrFail($id);

        $data = $request->validate([
            'program_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'requirements' => 'nullable|in:Не требуется,Средне-профессиональное,Высшее',
            'periodicity' => 'required|in:Не требуется,1 год,3 года,5 лет,Произвольный срок (в месяцах)',
            'periodicity_months' => 'required_if:periodicity,Произвольный срок (в месяцах)|nullable|integer|min:1',
            'duration' => 'nullable|integer|min:1',
            'status' => 'required|in:Активна,Архив',
            'notification_advance_days' => 'sometimes|nullable|integer|min:1',
        ]);

        if ($data['periodicity'] !== 'Произвольный срок (в месяцах)') {
            $data['periodicity_months'] = null;
        }

        if (array_key_exists('notification_advance_days', $data)) {
            $data['notification_advance_days'] = (int) ($data['notification_advance_days'] ?? 60);
        }

        $program->update($data);

        return response()->json(Program::with('groups')->find($program->id));
    }

    public function destroy($id)
    {
        $program = Program::findOrFail($id);
        $program->update(['status' => 'Архив']);

        return response()->json(['message' => 'Программа архивирована']);
    }
}
