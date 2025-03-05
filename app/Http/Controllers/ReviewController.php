<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Models\Product;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;



class ReviewController extends Controller
{
    use ApiResponseTrait;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('luxurymarket::index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('luxurymarket::create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ReviewRequest $request, $product_id)
    {
        $validated = $request->validated();
        $product = Product::find($product_id);

        if (!$product) {
            return $this->errorResponse('product_not_found', 'luxury_market', 404);
        }
        $review = $product->reviews()->create([
            'user_id' => Auth::guard('api')->user()->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        $product->updateQuietly([
            'rating' => $product->reviews()->avg('rating'),
            'review_count' => $product->reviews()->count(),
        ]);

        return $this->successResponse(['review' => $review], 'luxury_market', 'review_added_successfully');
    }


    /**
     * Show the specified resource.
     */
    public function show($id)
    {
        return view('luxurymarket::show');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        return view('luxurymarket::edit');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //
    }
}