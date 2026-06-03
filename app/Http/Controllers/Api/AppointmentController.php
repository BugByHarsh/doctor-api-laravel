<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AppointmentController extends Controller
{
    private const SLOT_MINUTES = 30;

    public function slots(Request $request): JsonResponse
    {
        $data = $request->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'timezone' => ['required', 'timezone'],
        ]);

        $doctor = Doctor::findOrFail($data['doctor_id']);
        $doctorTimezone = $this->normalizeTimezone($doctor->timezone);
        $patientStart = Carbon::createFromFormat('Y-m-d H:i:s', $data['date'].' 00:00:00', $data['timezone']);
        $patientEnd = $patientStart->copy()->endOfDay();
        $utcStart = $patientStart->copy()->utc();
        $utcEnd = $patientEnd->copy()->utc();

        $booked = Appointment::where('doctor_id', $doctor->id)
            ->where('status', 'booked')
            ->whereBetween('start_utc', [$utcStart, $utcEnd])
            ->pluck('start_utc')
            ->map(fn ($date) => Carbon::parse($date)->utc()->format('Y-m-d H:i:s'))
            ->all();

        $slots = [];
        $doctorFirstDate = $patientStart->copy()->timezone($doctorTimezone)->subDay()->toDateString();
        $doctorLastDate = $patientEnd->copy()->timezone($doctorTimezone)->addDay()->toDateString();

        foreach (CarbonPeriod::create($doctorFirstDate, $doctorLastDate) as $day) {
            $start = Carbon::createFromFormat('Y-m-d H:i', $day->toDateString().' '.substr($doctor->working_start, 0, 5), $doctorTimezone);
            $end = Carbon::createFromFormat('Y-m-d H:i', $day->toDateString().' '.substr($doctor->working_end, 0, 5), $doctorTimezone);

            while ($start->copy()->addMinutes(self::SLOT_MINUTES)->lte($end)) {
                $slotUtc = $start->copy()->utc();
                $key = $slotUtc->format('Y-m-d H:i:s');

                if ($slotUtc->betweenIncluded($utcStart, $utcEnd) && ! in_array($key, $booked, true)) {
                    $slots[] = $slotUtc->copy()->timezone($data['timezone'])->toIso8601String();
                }

                $start->addMinutes(self::SLOT_MINUTES);
            }
        }

        sort($slots);

        return response()->json($slots);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
            'slot_start_local' => ['required', 'date'],
            'timezone' => ['required', 'timezone'],
        ]);

        $startUtc = Carbon::parse($data['slot_start_local'], $data['timezone'])->utc();
        $endUtc = $startUtc->copy()->addMinutes(self::SLOT_MINUTES);

        $exists = Appointment::where('doctor_id', $data['doctor_id'])
            ->where('status', 'booked')
            ->where('start_utc', $startUtc)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'This slot is already booked'], 409);
        }

        $appointment = Appointment::create([
            'doctor_id' => $data['doctor_id'],
            'patient_id' => $request->user()->id,
            'start_utc' => $startUtc,
            'end_utc' => $endUtc,
            'patient_timezone' => $data['timezone'],
            'status' => 'booked',
        ])->load(['doctor', 'patient']);

        $this->sendAppointmentEmails($appointment, 'booked');

        return response()->json($this->formatAppointment($appointment), 201);
    }

    public function myAppointments(Request $request): JsonResponse
    {
        return response()->json(
            Appointment::with('doctor')
                ->where('patient_id', $request->user()->id)
                ->latest('start_utc')
                ->get()
                ->map(fn (Appointment $appointment) => $this->formatAppointment($appointment))
        );
    }

    public function cancel(Request $request, Appointment $appointment): JsonResponse
    {
        abort_unless($appointment->patient_id === $request->user()->id, 403);

        $appointment->update(['status' => 'cancelled']);
        $appointment->load(['doctor', 'patient']);
        $this->sendAppointmentEmails($appointment, 'cancelled');

        return response()->json(['message' => 'Appointment cancelled']);
    }

    private function formatAppointment(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'doctor' => $appointment->doctor,
            'patient' => $appointment->patient,
            'start_utc' => $appointment->start_utc->toIso8601String(),
            'start_local' => $appointment->start_utc->copy()->timezone($appointment->patient_timezone)->toIso8601String(),
            'patient_timezone' => $appointment->patient_timezone,
            'status' => $appointment->status,
        ];
    }

    private function sendAppointmentEmails(Appointment $appointment, string $action): void
    {
        $localStart = $appointment->start_utc
            ->copy()
            ->timezone($appointment->patient_timezone)
            ->format('Y-m-d H:i T');

        $subject = "Appointment {$action}";
        $body = "Appointment {$action}.\n\nDoctor: {$appointment->doctor->name}\nPatient: {$appointment->patient->name}\nTime: {$localStart}";
        $recipients = User::where('role', 'admin')->pluck('email')->push($appointment->patient->email)->unique();

        foreach ($recipients as $email) {
            Mail::raw($body, fn ($message) => $message->to($email)->subject($subject));
        }
    }

    private function normalizeTimezone(string $timezone): string
    {
        $aliases = [
            'delhi' => 'Asia/Kolkata',
            'new delhi' => 'Asia/Kolkata',
            'india' => 'Asia/Kolkata',
            'kolkata' => 'Asia/Kolkata',
            'colombo' => 'Asia/Colombo',
            'sri lanka' => 'Asia/Colombo',
        ];

        $key = strtolower(trim($timezone));

        if (isset($aliases[$key])) {
            return $aliases[$key];
        }

        return in_array($timezone, DateTimeZone::listIdentifiers(), true) ? $timezone : 'UTC';
    }
}
