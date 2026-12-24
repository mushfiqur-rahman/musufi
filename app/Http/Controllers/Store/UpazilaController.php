<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Support\Geo;
use Illuminate\Http\JsonResponse;

class UpazilaController extends Controller
{
    /** A list of [id, name], because JSON objects do not keep the order of number keys. */
    public function __invoke(int $district, Geo $geo): JsonResponse
    {
        return response()->json($geo->upazilas($district)->map(fn (string $name, int $id) => [$id, $name])->values());
    }
}
