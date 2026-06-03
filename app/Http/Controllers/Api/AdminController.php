<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard(): JsonResponse
    {
        return response()->json([
            'total_doctors' => Doctor::count(),
            'total_patients' => User::where('role', 'patient')->count(),
            'total_appointments' => Appointment::count(),
            'today_appointments' => Appointment::whereBetween('start_utc', [
                Carbon::today('UTC'),
                Carbon::tomorrow('UTC'),
            ])->count(),
        ]);
    }

    public function appointments(Request $request): JsonResponse
    {
        $query = Appointment::with(['doctor', 'patient'])->latest('start_utc');

        if ($request->boolean('today')) {
            $query->whereBetween('start_utc', [Carbon::today('UTC'), Carbon::tomorrow('UTC')]);
        }

        return response()->json($query->get());
    }
}
