<?php

namespace App\Http\Controllers\product;

use App\Http\Controllers\common\BaseController;
use App\Models\DataValidation;
use App\Models\logs\ActivityLog;
use App\Models\logs\ActivityLogs;
use App\Models\product\Product;
use App\Models\product\ProductCategory;
use App\Models\products\Categories;
use App\Models\products\Products;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ProductCategoryController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        //
    }

    public function categoriesPerStore($id): JsonResponse
    {
        //get categories using store id
        $store = DB::table('service_centers')->where('id', '=', $id)->first();
        $categories = DB::table('product_categories as categories')
            ->join('service_centers', 'categories.store_id', '=', 'service_centers.id')
            ->select('categories.*')
            ->where('service_centers.subscriber_id', $store->subscriber_id)
            ->get();
        if ($categories) {
            $result = ['status' => 101, 'message' => 'Categories Retrieved Successfully', 'categories' => $categories];
            return $this->sendResponse($result, 'Categories Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Categories',];
        return $this->sendResponse($result, 'Error Retrieving Categories', 201);
    }

    public function categoryProducts($id): JsonResponse
    {
        //get products using category id
        $products = Product::where('category_id', $id)->get();
        if ($products) {
            $result = ['status' => 101, 'message' => 'Products Retrieved Successfully', 'products' => $products];
            return $this->sendResponse($result, 'Products Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Categories',];
        return $this->sendResponse($result, 'Error Retrieving Categories', 201);
    }

    public function unApprovedCategories($id): JsonResponse
    {
        //get categories using store id
        $categories = ProductCategory::where('store_id', $id)->where('status', 0)->get();
        if ($categories) {
            $result = ['status' => 101, 'message' => 'Categories Retrieved Successfully', 'categories' => $categories];
            return $this->sendResponse($result, 'Categories Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Categories',];
        return $this->sendResponse($result, 'Error Retrieving Categories', 201);
    }

    public function unApprovedProducts($id): JsonResponse
    {
        //get categories using store id
        $products = DB::table('products')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select('products.*', 'categories.name as category_name')
            ->where('categories.store_id', $id)
            ->where('products.status', 0)
            ->get();
        if ($products) {
            $result = ['status' => 101, 'message' => 'Products Retrieved Successfully', 'products' => $products];
            return $this->sendResponse($result, 'Products Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Products',];
        return $this->sendResponse($result, 'Error Retrieving Products', 201);
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        //Create Category using the request data
//        validate the request using DataValidation model

        $validation = DataValidation::validate($request->all(), //            get the validation rules from the fillables of the model

            ['name' => 'required|string', 'store_id' => 'required|integer', 'created_by' => 'required|integer', 'updated_by' => 'nullable|integer',]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {
//            save image
            $imageName = time();
            $request->image = ProductCategory::saveImage($request->image, $imageName, 'categories');

//            if valid, create the category
//            prepare the details into a variable
            $details = ['name' => $request->name, 'store_id' => $request->store_id, 'created_by' => $request->created_by, 'updated_by' => $request->updated_by, 'image' => $request->image, 'status' => '0', 'business_type' => $request->business_type, 'current_purchase_price' => $request->purchase_price];
            if ($category = ProductCategory::create($details)) {

//                Log the activity using ActivityLog model
//                $activity_id, $activity_name, $process_name, $store_id, $created_by
                $log = ActivityLog::createActivityLog($category->id, 'Created Category - ' . $request->name, 'Create Category', $request->store_id, $request->created_by);

                $result = ['status' => 101, 'message' => 'Category Created Successfully',];
                return $this->sendResponse($result, 'Category Created Successfully', 201);
            }
//            Return error message
            $result = ['status' => 103, 'message' => 'Error Creating Category',];
            return $this->sendResponse($result, 'Error Creating Category', 201);

        }
    }

//    save image


    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, $id)
    {
        // Fetch the existing Category
        $category = ProductCategory::find($id);

        if (!$category) {
            // Handle the case where the category with the given ID is not found
            return $this->sendResponse(['status' => 404, 'message' => 'Category not found'], 100);
        }

        // Store the current details for logging
        $oldDetails = $category->toArray();

        // Initialize an array of fields to exclude
        $excludeFields = [];

        // Check if the 'image' field is present in the request
        if ($request->has('image')) {
            // Save image into storage/app/public/images/categories from base64 string from the request
            $imageName = time();
            $imagePath = ProductCategory::saveImage($request->input('image'), $imageName, 'categories');

            // Update the image link in the database
            if ($imagePath) {
                $category->update(['image' => $imagePath]);
            }

            // Exclude the 'image' field from the update
            $excludeFields[] = 'image';
        }

        // Exclude additional fields as needed
        // $excludeFields[] = 'field1';
        // $excludeFields[] = 'field2';

        // Update the category with the new details, excluding specified fields
        $category->update($request->except($excludeFields));

        // Fetch the updated category details
        $newDetails = $category->fresh()->toArray();

        // Log the activity using ActivityLog model with the new values
        $log = ActivityLog::createActivityLog(
            $id,
            'Updated Category - ' . $newDetails['name'],
            $newDetails['status'] == 1 ? 'Approved Category' : 'Update Category',
            $newDetails['store_id'],
            $newDetails['updated_by']
        );

        $result = ['status' => 100, 'message' => 'Category Updated Successfully'];
        return $this->sendResponse($result, 'Category Updated Successfully', 201);
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        //
    }
}
