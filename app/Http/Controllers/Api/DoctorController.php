<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DoctorController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Doctor::orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $doctor = Doctor::create($this->validated($request));

        return response()->json($doctor, 201);
    }

    public function update(Request $request, Doctor $doctor): JsonResponse
    {
        $doctor->update($this->validated($request, $doctor));

        return response()->json($doctor);
    }

    public function destroy(Doctor $doctor): JsonResponse
    {
        $doctor->delete();

        return response()->json(['message' => 'Doctor deleted']);
    }

    private function validated(Request $request, ?Doctor $doctor = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'specialization' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('doctors', 'email')->ignore($doctor)],
            'phone' => ['nullable', 'string', 'max:30'],
            'timezone' => ['required', 'timezone'],
            'working_start' => ['required', 'date_format:H:i'],
            'working_end' => ['required', 'date_format:H:i', 'after:working_start'],
        ]);
    }
}
