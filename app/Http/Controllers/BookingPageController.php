<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BookingPageController extends Controller
{
    public function show($serviceId)
    {
        $service = Service::with('location')->findOrFail($serviceId);
        return Inertia::render('Booking/WeekCalendar', compact('service'));
    }
}