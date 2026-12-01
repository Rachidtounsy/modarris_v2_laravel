<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardService;

/** «لوحتي»: عد تنازلي للمباراة + إحصاءات الأسئلة + تقدم المحاور */
class DashboardController extends Controller
{
    public function index()
    {
        $u = auth_user();
        $exams = next_exams(3, $u['specialty'] ?? null);
        return view('dashboard.index', DashboardService::build($u) + [
            'exams' => $exams,
            'canPractice' => can_practice(),
            'price' => price_for(),
            'wa' => activation_link(),
        ]);
    }
}
