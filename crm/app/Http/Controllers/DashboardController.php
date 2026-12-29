<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('dashboard', [
            'fiscalValidated' => Setting::get('fiscal.validated') === '1',
            'companyMissing' => Setting::get('company.name') === null || Setting::get('company.tax_id') === null,
        ]);
    }
}
