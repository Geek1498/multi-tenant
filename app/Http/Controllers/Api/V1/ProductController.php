<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * @group Product Management
 *
 * APIs for managing products and inventory
 */
class ProductController extends Controller
{
    public function __construct(
        protected ProductService $productService
    ) {}

    /**
     * List products
     *
     * Get a paginated list of products with optional filters.
     *
     * @queryParam per_page integer Results per page (max 100). Example: 20
     * @queryParam search string Search in name, SKU, or description. Example: Widget
     * @queryParam is_active boolean Filter by active status. Example: 1
     * @queryParam low_stock boolean Show only low stock products. Example: 1
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "Premium Widget",
     *       "sku": "WDG-001",
     *       "price": "99.99",
     *       "stock_quantity": 50,
     *       "low_stock_threshold": 10,
     *       "is_low_stock": false
     *     }
     *   ]
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->list($request->all());
        return response()->json($products);
    }

    /**
     * Get product details
     *
     * @response 200 {
     *   "id": 1,
     *   "name": "Premium Widget",
     *   "sku": "WDG-001",
     *   "description": "High-quality widget",
     *   "price": "99.99",
     *   "stock_quantity": 50
     * }
     */
    public function show(Product $product): JsonResponse
    {
        return response()->json($product);
    }

    /**
     * Create product
     *
     * @bodyParam name string required Product name. Example: Premium Widget
     * @bodyParam sku string required Stock keeping unit. Example: WDG-001
     * @bodyParam description string Product description. Example: High-quality widget
     * @bodyParam price numeric required Unit price. Example: 99.99
     * @bodyParam stock_quantity integer required Initial stock. Example: 100
     * @bodyParam low_stock_threshold integer Low stock alert threshold. Example: 10
     * @bodyParam unit string Unit of measure. Example: piece
     *
     * @response 201 {
     *   "message": "Product created successfully",
     *   "data": {
     *     "id": 1,
     *     "name": "Premium Widget",
     *     "sku": "WDG-001"
     *   }
     * }
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->create($request->validated());

        return response()->json([
            'message' => 'Product created successfully',
            'data' => $product,
        ], 201);
    }

    /**
     * Update product
     *
     * @bodyParam name string Product name. Example: Premium Widget
     * @bodyParam description string Product description. Example: Updated description
     * @bodyParam price numeric Unit price. Example: 109.99
     * @bodyParam stock_quantity integer Stock quantity. Example: 75
     * @bodyParam low_stock_threshold integer Low stock alert threshold. Example: 15
     *
     * @response 200 {
     *   "message": "Product updated successfully",
     *   "data": {
     *     "id": 1,
     *     "name": "Premium Widget"
     *   }
     * }
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product = $this->productService->update($product, $request->validated());

        return response()->json([
            'message' => 'Product updated successfully',
            'data' => $product,
        ]);
    }

    /**
     * Delete product
     *
     * @response 200 {
     *   "message": "Product deleted successfully"
     * }
     */
    public function destroy(Product $product): JsonResponse
    {
        $this->productService->delete($product);

        return response()->json([
            'message' => 'Product deleted successfully',
        ]);
    }

    /**
     * Get low stock products
     *
     * Get all products that are at or below their low stock threshold.
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "Premium Widget",
     *       "sku": "WDG-001",
     *       "stock_quantity": 5,
     *       "low_stock_threshold": 10
     *     }
     *   ]
     * }
     */
    public function lowStock(): JsonResponse
    {
        $products = $this->productService->getLowStockProducts();

        return response()->json(['data' => $products]);
    }

    /**
     * Adjust product stock
     *
     * Manually adjust stock quantity for a product.
     *
     * @bodyParam quantity integer required Quantity to adjust. Example: 50
     * @bodyParam type string required Type of adjustment (increase or decrease). Example: increase
     *
     * @response 200 {
     *   "message": "Stock adjusted successfully",
     *   "data": {
     *     "id": 1,
     *     "stock_quantity": 150
     *   }
     * }
     */
    public function adjustStock(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'type' => ['required', 'in:increase,decrease'],
        ]);

        $product = $this->productService->adjustStock(
            $product,
            $request->quantity,
            $request->type
        );

        return response()->json([
            'message' => 'Stock adjusted successfully',
            'data' => $product,
        ]);
    }
}
