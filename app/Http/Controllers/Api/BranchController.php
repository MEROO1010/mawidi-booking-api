<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BranchResource;
use App\Models\Branch;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BranchController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return BranchResource::collection(
            Branch::where('is_active', true)->orderBy('name')->get()
        );
    }

    public function show(Branch $branch): BranchResource
    {
        return new BranchResource($branch);
    }
}
