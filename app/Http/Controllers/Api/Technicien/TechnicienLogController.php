<?php

namespace App\Http\Controllers\Api\Technicien;

use App\Http\Controllers\Controller;
use App\Models\TechnicienLog;

class TechnicienLogController extends Controller
{
    // ADMIN : voir les logs d’un technicien
    public function index($technicien_id)
    {
        return TechnicienLog::where('technicien_id', $technicien_id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    // TECHNICIEN : voir ses propres logs
    public function me()
    {
        $technicien = auth()->user()->technicien;

        return TechnicienLog::where('technicien_id', $technicien->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
