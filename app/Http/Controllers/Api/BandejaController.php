<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Bandeja;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BandejaController extends Controller
{
    public function __construct(private readonly Bandeja $bandeja) {}

    /** GET /api/conversaciones: los chats del usuario, del más reciente al más antiguo. */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['conversaciones' => $this->bandeja->conversaciones($request->user())]);
    }
}
