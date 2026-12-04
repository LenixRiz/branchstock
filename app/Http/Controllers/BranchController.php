<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBranchRequest;
use App\Http\Resources\BranchResource;
use App\Models\Branch;

class BranchController extends Controller
{
    public function store(StoreBranchRequest $request): BranchResource
    {
        $validated = $request->validated();

        $branch = Branch::create($validated);

        return new BranchResource($branch);
    }
}
