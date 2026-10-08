<?php

namespace App\Http\Controllers;

use App\Models\Education;
use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EducationController extends Controller
{
    public function index($personId)
    {
        Person::findOrFail($personId);

        return response()->json(
            Education::where('person_id', $personId)
                ->orderByDesc('id')
                ->get()
        );
    }

    public function store(Request $request, $personId)
    {
        Person::findOrFail($personId);

        $data = $request->validate([
            'education_level' => 'required|string|in:Высшее,Средне-профессиональное,Среднее общее,Иное',
            'institution_name' => 'nullable|string|max:255',
            'graduation_year' => 'nullable|integer|min:1900|max:2100',
            'profession' => 'nullable|string|max:255',
            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $education = new Education();
        $education->person_id = $personId;
        $education->education_level = $data['education_level'];
        $education->institution_name = $data['institution_name'] ?? null;
        $education->graduation_year = $data['graduation_year'] ?? null;
        $education->profession = $data['profession'] ?? null;

        if ($request->hasFile('document')) {
            $education->document_path = $request->file('document')->store('educations', 'public');
        }

        $education->save();

        return response()->json($education, 201);
    }

    public function update(Request $request, $id)
    {
        $education = Education::findOrFail($id);

        $data = $request->validate([
            'education_level' => 'required|string|in:Высшее,Средне-профессиональное,Среднее общее,Иное',
            'institution_name' => 'nullable|string|max:255',
            'graduation_year' => 'nullable|integer|min:1900|max:2100',
            'profession' => 'nullable|string|max:255',
            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $education->education_level = $data['education_level'];
        $education->institution_name = $data['institution_name'] ?? null;
        $education->graduation_year = $data['graduation_year'] ?? null;
        $education->profession = $data['profession'] ?? null;

        if ($request->hasFile('document')) {
            if ($education->document_path) {
                Storage::disk('public')->delete($education->document_path);
            }

            $education->document_path = $request->file('document')->store('educations', 'public');
        }

        $education->save();

        return response()->json($education);
    }

    public function destroy($id)
    {
        $education = Education::findOrFail($id);

        if ($education->document_path) {
            Storage::disk('public')->delete($education->document_path);
        }

        $education->delete();

        return response()->json([
            'message' => 'Образование удалено',
        ]);
    }
}
