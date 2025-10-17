<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class BookingController extends Controller
{
    /**
     * Показать страницу бронирования с календарём недели
     */
public function show(Service $service)
{
    $service->load('location'); // <— добавь эту строку

    // далее всё как у тебя
    $start = now()->startOfWeek()->addDay();
    if (now()->dayOfWeek === 0) {
        $start->subWeek();
    }
    $end = now()->endOfWeek()->subDay();

    $bookings = Booking::whereHas('service', function ($query) use ($service) {
            $query->where('location_id', $service->location_id);
        })
        ->whereBetween('date_start', [$start, $end])
        ->get(['id', 'date_start', 'date_finish']);

    $weekData = [];
    foreach ($bookings as $booking) {
        $date = \Carbon\Carbon::parse($booking->date_start)->format('Y-m-d');
        $weekData[$date][] = $booking;
    }

    return Inertia::render('Booking/WeekCalendar', [
        'service' => $service,
        'weekData' => $weekData
    ]);
}

    /**
     * Создать новую бронь
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|exists:services,id',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|string',
            'username' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
        ]);

        $validator->after(function ($validator) use ($request) {
            $service = Service::findOrFail($request->service_id);
            $datetimeStr = $request->date . ' ' . $request->time;

            // Проверка формата времени (HH:MM)
            if (!preg_match('/^\d{2}:\d{2}$/', $request->time)) {
                $validator->errors()->add('time', 'Неверный формат времени (ожидается ЧЧ:ММ).');
                return;
            }

            $timeParts = explode(':', $request->time);
            $hours = (int) $timeParts[0];
            $minutes = (int) $timeParts[1];

            // Проверка: время кратно 30 минутам
            if ($minutes !== 0 && $minutes !== 30) {
                $validator->errors()->add('time', 'Время должно быть кратно 30 минутам (например, 10:00, 10:30).');
            }

            // Проверка: не воскресенье
            $date = Carbon::createFromFormat('Y-m-d', $request->date);
            if ($date->isSunday()) {
                $validator->errors()->add('date', 'Бронирование в воскресенье запрещено.');
            }

            // Проверка: время в диапазоне 10:00–19:30
            if ($hours < 10 || $hours >= 20) {
                $validator->errors()->add('time', 'Бронирование доступно только с 10:00 до 19:30.');
            }

            // Расчёт конца слота
            $start = Carbon::createFromFormat('Y-m-d H:i', $datetimeStr);
            $end = $start->copy()->addMinutes($service->time + 30);

            // Проверка: слот не выходит за 20:30
            if ($end->hour > 20 || ($end->hour === 20 && $end->minute > 30)) {
                $validator->errors()->add('time', 'Слот выходит за пределы рабочего времени (до 20:30).');
            }

            // Проверка пересечений по площадке
            $conflict = Booking::whereHas('service', function ($q) use ($service) {
                    $q->where('location_id', $service->location_id);
                })
                ->where('date_start', '<', $end)
                ->where('date_finish', '>', $start)
                ->exists();

            if ($conflict) {
                $validator->errors()->add('time', 'Этот слот уже занят.');
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $service = Service::findOrFail($request->service_id);
        $start = Carbon::createFromFormat('Y-m-d H:i', $request->date . ' ' . $request->time);
        $end = $start->copy()->addMinutes($service->time + 30);

        // Защита от race condition
        DB::transaction(function () use ($service, $start, $end, $request) {
            $guest = Guest::create([
                'username' => $request->username,
                'phone' => $request->phone,
            ]);

            Booking::create([
                'service_id' => $service->id,
                'guest_id' => $guest->id,
                'date_start' => $start,
                'date_finish' => $end,
            ]);
        });

        return to_route('home')->with('success', 'Бронирование успешно создано!');
    }
}