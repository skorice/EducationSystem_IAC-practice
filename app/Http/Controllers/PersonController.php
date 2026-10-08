<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Organization;
use App\Models\Person;
use Illuminate\Http\Request;

class PersonController extends Controller
{
    public function index(Request $request)
    {
        $query = Person::with('organization');

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->whereRaw('last_name ILIKE ?', ["%{$search}%"])
                    ->orWhereRaw('first_name ILIKE ?', ["%{$search}%"])
                    ->orWhereRaw('middle_name ILIKE ?', ["%{$search}%"])
                    ->orWhereRaw('phone ILIKE ?', ["%{$search}%"])
                    ->orWhereRaw('email ILIKE ?', ["%{$search}%"])
                    ->orWhereRaw('proffesion ILIKE ?', ["%{$search}%"]);
            });
        }

        if ($request->input('status') === 'active') {
            $query->where('status', 'Активен');
        } elseif ($request->input('status') === 'fired') {
            $query->where('status', 'Уволен');
        }

        if ($request->filled('organization_id')) {
            if ($request->input('organization_id') === 'none') {
                $query->whereNull('organization_id');
            } else {
                $query->where('organization_id', $request->input('organization_id'));
            }
        }

        return response()->json($query->orderByDesc('id')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'last_name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'organization_id' => 'nullable|exists:organizations,id',
            'proffesion' => 'nullable|string|max:255',
            'status' => 'required|in:Активен,Уволен',
            'dismissal_date' => 'nullable|date|required_if:status,Уволен',
        ]);

        if ($data['status'] === 'Активен') {
            $data['dismissal_date'] = null;
        }

        $person = Person::create($data);

        return response()->json(
            Person::with('organization')->find($person->id),
            201
        );
    }

    public function show($id)
    {
        $person = Person::with(['organization', 'educations'])->findOrFail($id);

        $enrollments = Enrollment::with(['group', 'program'])
            ->where('person_id', $person->id)
            ->orderByDesc('id')
            ->get();

        $person->setRelation('enrollments', $enrollments);

        return response()->json($person);
    }

    public function update(Request $request, $id)
    {
        $person = Person::findOrFail($id);

        $data = $request->validate([
            'last_name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'organization_id' => 'nullable|exists:organizations,id',
            'proffesion' => 'nullable|string|max:255',
            'status' => 'required|in:Активен,Уволен',
            'dismissal_date' => 'nullable|date|required_if:status,Уволен',
        ]);

        if ($data['status'] === 'Активен') {
            $data['dismissal_date'] = null;
        }

        $person->update($data);

        return response()->json(Person::with('organization')->find($person->id));
    }

    public function destroy($id)
    {
        $person = Person::findOrFail($id);
        $person->update([
            'status' => 'Уволен',
            'dismissal_date' => now()->toDateString(),
        ]);

        return response()->json(['message' => 'Сотрудник уволен']);
    }

    public function organizations()
    {
        return response()->json(
            Organization::whereNull('deleted_at')
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'short_name'])
        );
    }
}
