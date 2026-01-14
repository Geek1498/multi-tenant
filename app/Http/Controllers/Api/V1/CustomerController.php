<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Customer Management
 *
 * APIs for managing customers within an organization
 */
class CustomerController extends Controller
{
    /**
     * List all customers
     *
     * Returns a paginated list of customers for the current organization.
     * Supports search and filtering.
     *
     * @authenticated
     *
     * @queryParam page integer Page number for pagination. Example: 1
     * @queryParam per_page integer Items per page (max 100). Example: 15
     * @queryParam search string Search by name, email, or phone. Example: John
     * @queryParam is_active boolean Filter by active status. Example: true
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "John Doe",
     *       "email": "john@example.com",
     *       "phone": "+1234567890",
     *       "address": "123 Main St",
     *       "city": "New York",
     *       "state": "NY",
     *       "country": "USA",
     *       "postal_code": "10001",
     *       "notes": "VIP customer",
     *       "is_active": true,
     *       "created_at": "2026-01-14T12:00:00.000000Z",
     *       "updated_at": "2026-01-14T12:00:00.000000Z"
     *     }
     *   ],
     *   "links": {...},
     *   "meta": {...}
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min($request->get('per_page', 15), 100);

        $query = Customer::query();

        // Search
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by active status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $customers = $query->latest()->paginate($perPage);

        return response()->json($customers);
    }

    /**
     * Create a customer
     *
     * Creates a new customer for the current organization.
     *
     * @authenticated
     *
     * @bodyParam name string required Customer's name. Example: John Doe
     * @bodyParam email string Customer's email. Example: john@example.com
     * @bodyParam phone string Customer's phone. Example: +1234567890
     * @bodyParam address string Street address. Example: 123 Main St
     * @bodyParam city string City. Example: New York
     * @bodyParam state string State/Province. Example: NY
     * @bodyParam country string Country. Example: USA
     * @bodyParam postal_code string Postal code. Example: 10001
     * @bodyParam notes string Additional notes. Example: VIP customer
     * @bodyParam is_active boolean Active status. Example: true
     *
     * @response 201 {
     *   "message": "Customer created successfully",
     *   "data": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "is_active": true,
     *     "created_at": "2026-01-14T12:00:00.000000Z"
     *   }
     * }
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::create($request->validated());

        return response()->json([
            'message' => 'Customer created successfully',
            'data' => $customer,
        ], 201);
    }

    /**
     * Get a customer
     *
     * Returns detailed information about a specific customer.
     *
     * @authenticated
     *
     * @urlParam id integer required Customer ID. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "phone": "+1234567890",
     *     "address": "123 Main St",
     *     "city": "New York",
     *     "state": "NY",
     *     "country": "USA",
     *     "postal_code": "10001",
     *     "notes": "VIP customer",
     *     "is_active": true,
     *     "created_at": "2026-01-14T12:00:00.000000Z",
     *     "updated_at": "2026-01-14T12:00:00.000000Z"
     *   }
     * }
     *
     * @response 404 {
     *   "message": "Customer not found"
     * }
     */
    public function show(Customer $customer): JsonResponse
    {
        return response()->json([
            'data' => $customer,
        ]);
    }

    /**
     * Update a customer
     *
     * Updates an existing customer's information.
     *
     * @authenticated
     *
     * @urlParam id integer required Customer ID. Example: 1
     * @bodyParam name string Customer's name. Example: John Doe
     * @bodyParam email string Customer's email. Example: john@example.com
     * @bodyParam phone string Customer's phone. Example: +1234567890
     * @bodyParam address string Street address. Example: 123 Main St
     * @bodyParam is_active boolean Active status. Example: false
     *
     * @response 200 {
     *   "message": "Customer updated successfully",
     *   "data": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "is_active": false,
     *     "updated_at": "2026-01-14T13:00:00.000000Z"
     *   }
     * }
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $customer->update($request->validated());

        return response()->json([
            'message' => 'Customer updated successfully',
            'data' => $customer->fresh(),
        ]);
    }

    /**
     * Delete a customer
     *
     * Soft deletes a customer. The customer can be restored later.
     *
     * @authenticated
     *
     * @urlParam id integer required Customer ID. Example: 1
     *
     * @response 200 {
     *   "message": "Customer deleted successfully"
     * }
     */
    public function destroy(Customer $customer): JsonResponse
    {
        $customer->delete();

        return response()->json([
            'message' => 'Customer deleted successfully',
        ]);
    }
}
