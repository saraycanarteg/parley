<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Bandeja;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BandejaController extends Controller
{
    public function __construct(private readonly Bandeja $bandeja) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['conversaciones' => $this->bandeja->conversaciones($request->user())]);
    }
}
