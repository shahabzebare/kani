<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Actions\FindEverywhere;

final readonly class SearchController
{
    public function __invoke(Request $request, FindEverywhere $findEverywhere): JsonResponse
    {
        return response()->json($findEverywhere->handle($request->string('search')->value()));
    }
}
