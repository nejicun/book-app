<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\Service;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    // Получить доступные слоты на дату для услуги
    public function getSlots(Request $request): JsonResponse
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'date' => 'required|date_format:Y-m-d',
        ]);

        $service = Service::findOrFail($request->service_id);
        $date = Carbon::createFromFormat('Y-m-d', $request->date)->startOfDay();

        // Воскресенье — нельзя
        if ($date->isSunday()) {
            return response()->json([]);
        }

        // Генерируем все возможные слоты с 10:00 до 20:00 с шагом 1.5 часа
        $start = $date->copy()->setTime(10, 0); // 10:00
        $end = $date->copy()->setTime(20, 0);   // 20:00

        $slots = [];
        $current = $start->copy();

        while ($current->lt($end)) {
            $slotEnd = $current->copy()->addMinutes($service->time + 30);
            // Последний слот должен укладываться до 20:30
            if ($slotEnd->gt($date->copy()->setTime(20, 30))) {
                break;
            }
            $slots[] = $current->format('H:i');
            $current->addMinutes(90); // +1.5 часа
        }

        // Получаем занятые слоты
        $bookings = Booking::where('service_id', $service->id)
            ->whereDate('date_start', $date)
            ->get(['date_start', 'date_finish']);

        $busySlots = [];
        foreach ($bookings as $booking) {
            $busySlots[] = Carbon::parse($booking->date_start)->format('H:i');
        }

        // Фильтруем свободные слоты
        $available = array_diff($slots, $busySlots);

        return response()->json(array_values($available));
    }

    // Создать бронь
    public function getFullSlots(Request $request)
{
    $request->validate(['service_id' => 'required|exists:services,id']);
    $service = Service::findOrFail($request->service_id);

    // Получаем все брони на текущую неделю для ВСЕХ услуг на той же площадке
    $startOfWeek = now()->startOfWeek()->addDay(); // пн
    $endOfWeek = now()->endOfWeek()->subDay();     // сб

    $bookings = Booking::whereHas('service', function ($q) use ($service) {
            $q->where('location_id', $service->location_id);
        })
        ->whereBetween('date_start', [$startOfWeek, $endOfWeek])
        ->get(['id', 'date_start', 'date_finish']);

    // Группируем по дате
    $grouped = [];
    foreach ($bookings as $b) {
        $date = $b->date_start->format('Y-m-d');
        $grouped[$date][] = $b;
    }

    return response()->json($grouped);
}
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required',
            'username' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
        ]);

        $service = Service::findOrFail($request->service_id);
        $datetime = Carbon::createFromFormat('Y-m-d H:i', $request->date . ' ' . $request->time);

   
        if ($datetime->isSunday()) {
            throw ValidationException::withMessages(['date' => 'Бронирование в воскресенье запрещено.']);
        }
        if ($datetime->hour < 10 || $datetime->hour >= 20) {
            throw ValidationException::withMessages(['time' => 'Бронирование доступно только с 10:00 до 20:00.']);
        }

        $start = $datetime;
        $end = $start->copy()->addMinutes($service->time + 30);


        $bookingId = DB::transaction(function () use ($service, $start, $end, $request) {
     
            $conflict = Booking::whereHas('service', function ($query) use ($service) {
                $query->where('location_id', $service->location_id);
            })
                ->where('date_start', '<', $end)
                ->where('date_finish', '>', $start)
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages(['time' => 'Этот слот уже занят.']);
            }

            // Создаём гостя
            $guest = Guest::create([
                'username' => $request->username,
                'phone' => $request->phone,
            ]);

            // Создаём бронь
            $booking = Booking::create([
                'service_id' => $service->id,
                'guest_id' => $guest->id,
                'date_start' => $start,
                'date_finish' => $end,
            ]);

            return $booking->id;
        });

        return response()->json([
            'success' => true,
            'booking_id' => $bookingId,
        ]);
    }
}