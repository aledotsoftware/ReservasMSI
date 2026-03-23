<?php

namespace App\Http\Requests;

use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Validator;

class StoreReservationRequest extends FormRequest
{
    private const STRICT_EMAIL_REGEX = '/^(?=.{6,254}$)(?=.{1,64}@)[a-z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/i';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
            'date' => trim((string) $this->input('date')),
            'time' => trim((string) $this->input('time')),
            'people_count' => is_numeric($this->input('people_count'))
                ? (int) $this->input('people_count')
                : $this->input('people_count'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'people_count' => ['required', 'integer', 'min:1', 'max:20'],
            'email' => ['required', 'string', 'max:254', 'email', 'regex:'.self::STRICT_EMAIL_REGEX],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => 'Ingresá un correo electrónico válido.',
            'email.regex' => 'Ingresá un correo electrónico válido.',
            'email.max' => 'El correo electrónico es demasiado largo.',
            'people_count.max' => 'La cantidad máxima permitida es 20 personas por solicitud.',
            'people_count.min' => 'La reserva debe incluir al menos 1 persona.',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param  Validator  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $date = $this->input('date');
            $time = $this->input('time');

            if (! $date || ! $time) {
                return;
            }

            try {
                $timezone = config('app.reservation_timezone');
                $reservationDateTime = app(ReservationService::class)->normalizeRequestedDateTime($date, $time);
                $now = Carbon::now($timezone);
                $selectedDate = Carbon::createFromFormat('Y-m-d', $date, $timezone);

                // 1. Minimum X minutes in advance
                $bufferMinutes = (int) config('app.last_call_buffer', 15);
                if ($reservationDateTime->isBefore($now->copy()->addMinutes($bufferMinutes))) {
                    $validator->errors()->add('time', "La reserva debe realizarse con al menos {$bufferMinutes} minutos de anticipación.");
                }

                // 2. Validate Allowed Schedules AND Closing Time Control
                // L-V: 10-24h, Sáb: 22-02h, Dom: 12-16h
                // Note: The reservation end time (+2 hours) cannot exceed the closing time for that shift.
                $dayOfWeek = $selectedDate->dayOfWeek; // 0 = Sunday, 1 = Monday ... 6 = Saturday
                $endDateTime = $reservationDateTime->copy()->addHours(2);

                $isValidSchedule = false;

                if ($dayOfWeek >= 1 && $dayOfWeek <= 5) { // Monday to Friday (10:00 - 24:00)
                    // The limit is midnight (00:00 of the next day)
                    // So start >= 10:00 and end <= 24:00. End time 00:00 on the NEXT day is valid.
                    $shiftStart = $reservationDateTime->copy()->setTime(10, 0, 0);
                    $shiftEnd = $reservationDateTime->copy()->addDay()->setTime(0, 0, 0); // 24:00

                    if ($reservationDateTime->greaterThanOrEqualTo($shiftStart) && $endDateTime->lessThanOrEqualTo($shiftEnd)) {
                        $isValidSchedule = true;
                    }
                } elseif ($dayOfWeek === 6) { // Saturday (22:00 - 02:00 Sun)
                    $shiftStart = $selectedDate->copy()->setTime(22, 0, 0);
                    $shiftEnd = $selectedDate->copy()->addDay()->setTime(2, 0, 0); // Sunday 02:00

                    if ($reservationDateTime->greaterThanOrEqualTo($shiftStart) && $endDateTime->lessThanOrEqualTo($shiftEnd)) {
                        $isValidSchedule = true;
                    }
                } elseif ($dayOfWeek === 0) { // Sunday
                    // Two possible valid shifts for Sunday start:
                    // 1) Saturday late night shift continues (00:00 - 02:00)
                    $satShiftStart = $reservationDateTime->copy()->subDay()->setTime(22, 0, 0);
                    $satShiftEnd = $reservationDateTime->copy()->setTime(2, 0, 0);

                    if ($reservationDateTime->greaterThanOrEqualTo($satShiftStart) && $endDateTime->lessThanOrEqualTo($satShiftEnd)) {
                        $isValidSchedule = true;
                    }
                    // 2) Sunday day shift (12:00 - 16:00)
                    else {
                        $sunShiftStart = $reservationDateTime->copy()->setTime(12, 0, 0);
                        $sunShiftEnd = $reservationDateTime->copy()->setTime(16, 0, 0);

                        if ($reservationDateTime->greaterThanOrEqualTo($sunShiftStart) && $endDateTime->lessThanOrEqualTo($sunShiftEnd)) {
                            $isValidSchedule = true;
                        }
                    }
                }

                if (! $isValidSchedule) {
                    $validator->errors()->add('time', 'El horario excede la hora de cierre o no está permitido.');
                }

                // 3. Holidays validation
                $allowHolidays = config('app.allow_feriados', false);
                $allowHolidays = filter_var($allowHolidays, FILTER_VALIDATE_BOOLEAN);

                if (! $allowHolidays && $this->isHoliday($reservationDateTime)) {
                    $validator->errors()->add('date', 'No se permiten reservas en días feriados.');
                }

            } catch (\Exception $e) {
                // Date parsing failed, handled by basic rules
            }
        });
    }

    private function isHoliday(Carbon $date): bool
    {
        $holidays = collect(Cache::get('demo_settings.holiday_dates', Cache::get('demo_settings', [])['holiday_dates'] ?? []))
            ->filter()
            ->map(fn ($value) => Carbon::parse($value, config('app.reservation_timezone'))->format('Y-m-d'))
            ->all();

        return in_array($date->format('Y-m-d'), $holidays, true);
    }
}
