<?php

namespace App\Http\Controllers;

use App\Services\AddressMapperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AddressMapperController extends Controller
{
    private AddressMapperService $addressMapperService;

    public function __construct(AddressMapperService $addressMapperService)
    {
        $this->addressMapperService = $addressMapperService;
    }

    /**
     * Map multiple addresses to areas
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function mapAddress(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'addresses_list' => 'required|array|min:1',
            'addresses_list.*.address' => 'required|string|min:3',
            'areas' => 'required|array|min:1',
            'areas.*.name' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $addressesList = $request->input('addresses_list');
        $areas = $request->input('areas');

        $results = [];
        foreach ($addressesList as $item) {
            $address = $item['address'];
            $matchedArea = $this->addressMapperService->mapAddress($address, $areas);
            $results[] = [
                'address' => $address,
                'area' => $matchedArea
            ];
        }

        return response()->json(['results' => $results]);
    }

    /**
     * Health check endpoint
     *
     * @return JsonResponse
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toIso8601String()
        ]);
    }

    /**
     * Demo page with a simple UI for testing
     *
     * @return \Illuminate\View\View
     */
    public function demo()
    {
        return view('address-mapper-demo');
    }
}
