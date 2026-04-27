<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function test()
    {
        return response()->json([
            'message' => 'Espace client OK'
        ]);
    }
}
