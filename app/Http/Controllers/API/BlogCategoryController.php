<?php

namespace App\Http\Controllers\API;

use App\Models\BlogCategory;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class BlogCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $categories = BlogCategory::get();

        return response()->json([
            'status' => 'Success',
            'count' => $categories->count(),
            'data'  => $categories
        ], 200);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    // Validate request
    $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255'
    ]);

    // Return validation errors
    if ($validator->fails()) {
        return response()->json([
            'status'  => 'Fail',
            'message' => $validator->errors(),
        ], 400);
    }

    // Insert into DB
    $data['name'] = $request->name;
    $data['slug'] = Str::slug($request->name);

    BlogCategory::create($data);

    // Return success response
    return response()->json([
        'status'  => 'Success',
        'message' => 'Record created successfully',
    ], 201);
}


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, string $id)
{
    // Find category or 404
    $category = BlogCategory::findOrFail($id);

    // Validate only the fields that are sent
    $validator = Validator::make($request->all(), [
        'name' => 'sometimes|required|string|max:255|unique:blog_categories,name,' . $id,
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status'  => 'Fail',
            'message' => $validator->errors(),
        ], 400);
    }

    // Update only if name is provided
    if ($request->has('name')) {
        $category->name = $request->name;
        $category->slug = Str::slug($request->name);
    }

    $category->save();

    return response()->json([
        'status'  => 'Success',
        'message' => 'Category updated successfully',
        'data'    => $category
    ], 200);
}

    /**
     * Remove the specified Category from category table.
     */
    public function destroy(string $id)
{
    $category = BlogCategory::find($id);

    if (!$category) {
        return response()->json([
            'status'  => 'Fail',
            'message' => 'Category not found.',
        ], 404);
    }

    if ($category->posts()->exists()) {
        return response()->json([
            'status'  => 'Fail',
            'message' => 'Cannot delete category that has posts. Delete or move posts first.',
        ], 409);
    }

    $category->delete();

    return response()->json([
        'status'  => 'Success',
        'message' => 'Category deleted successfully',
    ], 200);
}
}
