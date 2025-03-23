<?php

namespace App\Http\Controllers;

use App\Models\ImageSlider;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ImageSliderController extends Controller
{
    use ApiResponseTrait;
    public function index()
    {
        $sliders = ImageSlider::where('is_active', true)
            ->orderBy('position', 'asc')
            ->get(['id', 'image', 'position', 'is_active', 'link']);

        return $this->successResponse([
            'sliders' => $sliders->map(function ($slider) {
                return [
                    'id' => $slider->id,
                    'image' => asset('storage/' . $slider->image),
                    'position' => $slider->position,
                    'is_active' => $slider->is_active,
                    'link' => $slider->link,

                ];
            })

        ], 'luxury_market', 'sliders_retrieved_successfully');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'position' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
            'link' => 'nullable|string|max:2048',
        ]);


        if ($validator->fails()) {
            return $this->errorResponse(
                'validation_failed',
                'auth',
                422,
                ['errors' => $validator->errors()]
            );
        }

        DB::beginTransaction();

        try {
            $imagePath = $request->file('image')->store('sliders', 'public');
            $slider = ImageSlider::create([
                'image' => $imagePath,
                'position' => $request->position ?? 0,
                'is_active' => $request->is_active ?? true,
                'link' => $request->link,
            ]);

            DB::commit();

            return $this->successResponse(['slider' => $slider], 'luxury_market', 'slider_added_successfully');
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse(
                'transaction_failed',
                'auth',
                500,
                ['errors' => $e->getMessage()]
            );
        }
    }

    public function deactivate($id)
    {
        $slider = ImageSlider::find($id);

        if (!$slider) {
            return $this->errorResponse('slider_not_found', 'luxury_market', 404);
        }

        $slider->update(['is_active' => false]);

        return $this->successResponse([], 'luxury_market', 'slider_deactivated_successfully');
    }
}
