<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::where('role', 'patient')->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(AuthController::patientRules());
        $data['role'] = 'patient';

        $patient = User::create($data);

        return response()->json($patient, 201);
    }

    public function update(Request $request, User $patient): JsonResponse
    {
        abort_unless($patient->role === 'patient', 404);

        $data = $request->validate(AuthController::patientRules($patient));
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $patient->update($data);

        return response()->json($patient);
    }

    public function destroy(User $patient): JsonResponse
    {
        abort_unless($patient->role === 'patient', 404);
        $patient->delete();

        return response()->json(['message' => 'Patient deleted']);
    }
}
