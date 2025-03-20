<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    use ApiResponseTrait;
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'exists:products,id'
        ]);

        $section = Section::create([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        if (!empty($request->product_ids)) {
            $section->products()->sync($request->product_ids);
        }

        return $this->successResponse(['section' => $section], 'sections', 'section_created_successfully');
    }

    public function index()
    {
        $sections = Section::with([
            'products' => function ($query) {
                $query->with([
                    'category:id,name',
                    'images',
                    'attributes.values',
                    'reviews.user:id,name,email'
                ]);
            }
        ])->get();

        return $this->successResponse(['sections' => $sections], 'sections', 'sections_retrieved_successfully');
    }
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'new_product_ids' => 'nullable|array',
            'new_product_ids.*' => 'exists:products,id',
            'removed_product_ids' => 'nullable|array',
            'removed_product_ids.*' => 'exists:products,id',
        ]);

        $section = Section::findOrFail($id);

        $section->update([
            'name' => $request->name ?? $section->name,
            'description' => $request->description ?? $section->description,
        ]);


        if (!empty($request->new_product_ids)) {
            $section->products()->attach($request->new_product_ids);
        }


        if (!empty($request->removed_product_ids)) {
            $section->products()->detach($request->removed_product_ids);
        }

        return $this->successResponse(['section' => $section->load('products')], 'sections', 'section_updated_successfully');
    }

    public function destroy($id)
    {
        $section = Section::findOrFail($id);

        $section->products()->detach();

        $section->delete();

        return $this->successResponse([], 'sections', 'section_deleted_successfully');
    }
}
