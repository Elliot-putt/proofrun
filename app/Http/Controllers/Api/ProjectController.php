<?php

namespace App\Http\Controllers\Api;

use App\Data\Projects\ProjectListItemData;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => ProjectListItemData::collect($request->user()->projects()->withCount('runs')->latest('id')->get()),
        ]);
    }
}
