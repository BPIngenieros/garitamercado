<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerLookupRequest;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;

class CustomerLookupController extends Controller
{
    public function __invoke(CustomerLookupRequest $request): JsonResponse
    {
        $document = strtoupper($request->validated('document'));
        $name = $request->validated('name');
        $customer = $name === null
            ? Customer::where('document', $document)->first()
            : Customer::firstOrCreate(['document' => $document], ['name' => $name]);

        return response()->json([
            'customer' => $customer?->is_active ? $customer->only(['id', 'name', 'document']) : null,
            'unavailable' => $customer !== null && ! $customer->is_active,
        ])->header('Cache-Control', 'no-store');
    }
}
