<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;

use Exception;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    
    public function index()
    {
        try {

            $products = Product::orderBy('id', 'DESC')->get();

            if ($products->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No data found!'
                ], 404);
            }

            return response()->json([
                'success'  => true,
                'message'  => 'All products fetched successfully.',
                'products' => $products
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'success'  => false,
                'message'  => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'name'        => 'required',
            'description' => 'required',
            'price'       => 'required',
            'image'       => 'required|mimes:jpg,png,jpeg|max:2048',
            'category'    => 'required',
            'sizes'       => 'nullable'
        ]);

        if ($validated->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validated->errors()->first()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $data      = $validated->validated();
            if ($request->hasFile('image')) {
                $validated['image'] = $this->customSaveImage($request->file('image'),'products/product_image');
            }

            $product = Product::create($validated);
            DB::commit();

            return response()->json([
                "status"  => true,
                "message" => "Product created successfully.",
                "product" => $product
            ], 201);
        } catch (Exception $e) {

            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function edit($id)
    {
        try {

            $product = Product::findOrFail($id);
            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found!'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Product fetched successfully.',
                'product' => $product
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success'    => false,
                'message'    => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validated = Validator::make($request->all(), [
            'name'        => 'required',
            'description' => 'required',
            'price'       => 'required',
            'image'       => 'nullable|mimes:jpg,png,jpeg|max:2048',
            'category'    => 'required',
            'sizes'       => 'nullable'
        ]);

        if ($validated->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validated->errors()->first()
            ], 422);
        }

        DB::beginTransaction();
        try {

            $product   = Product::findOrFail($id);
            $validated = $validated->validated();
            if ($request->hasFile('image')) {
                $oldImage = $product->image;
                if (file_exists($oldImage)) @unlink($oldImage);
                $validated['image'] = $this->customSaveImage($request->file('image'), 'products/product_image');
            }

            $product->update($validated);
            DB::commit();

            return response()->json([
                "status"  => true,
                "message" => "Product updated successfully.",
                "product" => $product
            ], 200);
        } catch (Exception $e) {

            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        DB::beginTransaction();
        try {

            $oldImage = $product->image;
            if (file_exists($oldImage)) @unlink($oldImage);
            $product->delete();

            DB::commit();
            return response()->json([
                "status"  => true,
                "message" => "Product deleted successfully."
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    private function customSaveImage($file, $path)
    {
        $filename = uniqid() . time() . rand(10, 1000000) . '.' . $file->getClientOriginalExtension();
        Storage::disk('public')->putFileAs($path, $file, $filename);
        $fileUrl = 'storage/' . $path . '/' . $filename;
        return $fileUrl;
    }
}
