<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCouponRequest;
use App\Http\Requests\UpdateCouponRequest;
use App\Models\Coupon;
use App\Traits\ApiResponseTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    use ApiResponseTrait;
    public function index(Request $request)
    {

        Coupon::where('is_active', true)
            ->whereDate('end_date', '<', now())
            ->update(['is_active' => false]);


        $coupons = Coupon::query();

        if ($request->has('is_active')) {
            $coupons->where('is_active', $request->is_active);
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $coupons->whereBetween('start_date', [$request->start_date, $request->end_date]);
        }

        $coupons = $coupons->orderBy('created_at', 'desc')->paginate(10);

        return $this->successResponse(['coupons' => $coupons], 'coupons', 'coupons_retrieved_successfully');
    }

    public function store(StoreCouponRequest $request)
    {
        DB::beginTransaction();

        try {
            $coupon = Coupon::create([
                'code' => $request->input('code'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
                'discount_type' => $request->input('discount_type'),
                'discount_value' => $request->input('discount_value'),


            ]);

            DB::commit();

            return $this->successResponse(['coupon' => $coupon], 'coupons', 'coupon_created_successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('coupons', 'coupon_creation_failed', 500);
        }
    }

    public function deactivate($id)
    {
        DB::beginTransaction();

        try {
            $coupon = Coupon::findOrFail($id);
            $coupon->update(['is_active' => false]);

            DB::commit();

            return $this->successResponse(['coupon' => $coupon], 'coupons', 'coupon_deactivated_successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('coupons', 'coupon_deactivate_failed', 500);
        }
    }

    public function update(UpdateCouponRequest $request, $id)
    {
        DB::beginTransaction();

        try {

            $coupon = Coupon::findOrFail($id);

            $coupon->update(array_filter([
                'code' => $request->input('code', $coupon->code),
                'start_date' => $request->input('start_date', $coupon->start_date),
                'end_date' => $request->input('end_date', $coupon->end_date),
                'discount_type' => $request->input('discount_type', $coupon->discount_type),
                'discount_value' => $request->input('discount_value', $coupon->discount_value),

                'is_active' => $request->has('is_active') ? $request->input('is_active') : $coupon->is_active,
            ], fn($value) => !is_null($value)));

            DB::commit();

            return $this->successResponse(['coupon' => $coupon], 'coupons', 'coupon_updated_successfully');
        } catch (\Exception $e) {

            DB::rollBack();
            return $this->errorResponse('coupons', 'coupon_update_failed', 500);
        }
    }
    public function destroy($id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();
        return $this->successResponse(['coupon' => $coupon], 'coupons', 'Coupon soft deleted successfully.');
    }
}
