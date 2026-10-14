<?php

namespace App\Http\Controllers\Api\Integration;

use App\Http\Controllers\Controller;
use App\Http\Resources\Integration\AccountingBranchResource;
use App\Http\Resources\Integration\AccountingServiceResource;
use App\Models\Branch;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AccountingMasterDataController extends Controller
{
    public function branches(Request $request): AnonymousResourceCollection
    {
        $branches = Branch::query()
            ->orderBy('id')
            ->paginate($this->perPage($request));

        return AccountingBranchResource::collection($branches);
    }

    public function services(Request $request): AnonymousResourceCollection
    {
        $services = Service::query()
            ->orderBy('id')
            ->paginate($this->perPage($request));

        return AccountingServiceResource::collection($services);
    }

    private function perPage(Request $request): int
    {
        return max(1, min(100, $request->integer('per_page', 50)));
    }
}
