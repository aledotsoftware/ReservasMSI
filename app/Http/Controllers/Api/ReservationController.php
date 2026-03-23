<?php

namespace App\Http\Controllers\Api;

use App\DTOs\ReservationDTO;
use App\Exceptions\ReservationUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Services\ReservationService;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService
    ) {}

    public function store(StoreReservationRequest $request)
    {
        try {
            $dto = ReservationDTO::fromArray($request->validated());
            $reservation = $this->reservationService->createReservation($dto);

            return response()->json([
                'message' => 'Tu mesa ya está confirmada.',
                'data' => $reservation->load('tables', 'location'),
                'meta' => [
                    'reservation_code' => $this->reservationService->reservationCode($reservation),
                ],
            ], 201);

        } catch (ReservationUnavailableException $e) {
            return response()->json([
                'message' => 'No se pudo completar la reserva',
                'error' => $e->getMessage(),
            ], 409); // Conflict
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Ocurrió un error inesperado',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
