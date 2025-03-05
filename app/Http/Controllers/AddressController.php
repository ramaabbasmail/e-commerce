<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Models\UserAddress;
use App\Traits\ApiResponseTrait;
use Illuminate\Support\Facades\Auth;

class AddressController extends Controller
{
    use ApiResponseTrait;
    public function index()
    {
        $user = Auth::guard('api')->user();
        if (!$user) {
            return $this->errorResponse('user_not_found', 'auth', 404);
        }
        $addresses = UserAddress::where('user_id', $user->id)->get();

        return $this->successResponse(['addresses' => $addresses], 'addresses', 'addresses_retrieved_successfully');
    }

    public function store(AddressRequest $request)
    {
        $address = UserAddress::create([
            'user_id' => Auth::guard('api')->user()->id,
            'country' => $request->country,
            'city' => $request->city,
            'street' => $request->street,
            'postal_code' => $request->postal_code ?? null,
            'address_line' => $request->address_line ?? null,
        ]);

        return $this->successResponse(['address' => $address], 'addresses', 'address_added_successfully');
    }

    public function deleteAddress($id)
    {
        $user = Auth::guard('api')->user();
        $address = UserAddress::where('id', $id)->where('user_id', $user->id)->first();

        if (!$address) {
            return $this->errorResponse('address_not_found', 'addresses', 404);
        }

        $address->delete();

        return $this->successResponse([], 'addresses', 'address_deleted_successfully');
    }
}
