<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        $services = Service::with('location')->get();
        return Inertia::render('Home', compact('services'));
    }
}