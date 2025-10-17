<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Service;
use App\Models\Guest;
use App\Models\Booking;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class BookingSeeder extends Seeder
{
    public function run()
    {
        // 1. Локации
        $forest = Location::create(['name' => 'Лесная тропа']);
        $mountain = Location::create(['name' => 'Горный парк']);

        // 2. Услуги
        $quad30 = Service::create(['location_id' => $forest->id, 'name' => 'Поездка на квадроцикле', 'time' => 30]);
        $quad60 = Service::create(['location_id' => $forest->id, 'name' => 'Поездка на квадроцикле', 'time' => 60]);
        $enduro60 = Service::create(['location_id' => $mountain->id, 'name' => 'Тур на эндуро', 'time' => 60]);
        $enduro120 = Service::create(['location_id' => $mountain->id, 'name' => 'Тур на эндуро', 'time' => 120]);

        // 3. Вспомогательная функция для создания брони
        $createBooking = function ($service, $day, $hour, $minute = 0) {
            $start = Carbon::create(2025, 10, $day, $hour, $minute);
            $end = (clone $start)->addMinutes($service->time + 30);

            $guest = Guest::create([
                'username' => 'Клиент ' . $start->format('d.m H:i'),
                'phone' => '+79991234567'
            ]);

            Booking::create([
                'service_id' => $service->id,
                'guest_id' => $guest->id,
                'date_start' => $start,
                'date_finish' => $end,
            ]);
        };

        // 4. Занятые слоты из ТЗ

        // Поездка на квадроцикле 30 минут
        $createBooking($quad30, 16, 13, 0);  // 16.10 в 13:00
        $createBooking($quad30, 16, 16, 0);  // 16.10 в 16:00
        $createBooking($quad30, 17, 10, 0);  // 17.10 в 10:00
        $createBooking($quad30, 17, 11, 0);  // 17.10 в 11:00
        $createBooking($quad30, 17, 13, 0);  // 17.10 в 13:00
        $createBooking($quad30, 17, 18, 0);  // 17.10 в 18:00

        // Поездка на квадроцикле 60 минут
        $createBooking($quad60, 16, 10, 0);  // 16.10 в 10:00

        // Тур на эндуро 60 минут
        $createBooking($enduro60, 16, 10, 0);   // 16.10 в 10:00
        $createBooking($enduro60, 16, 11, 30);  // 16.10 в 11:30
        $createBooking($enduro60, 16, 18, 30);  // 16.10 в 18:30

        // Тур на эндуро 120 минут
        $createBooking($enduro120, 17, 14, 0);  // 17.10 в 14:00
    }
}