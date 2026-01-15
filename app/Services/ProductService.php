<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ProductService
{
    /**
     * Get paginated products with filters.
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $perPage = min($filters['per_page'] ?? 15, 100);
        $query = Product::query();

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('sku', 'like', "%{$filters['search']}%")
                  ->orWhere('description', 'like', "%{$filters['search']}%");
            });
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        if (isset($filters['low_stock']) && $filters['low_stock']) {
            $query->whereRaw('stock_quantity <= low_stock_threshold');
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new product.
     */
    public function create(array $data): Product
    {
        return Product::create($data);
    }

    /**
     * Update a product.
     */
    public function update(Product $product, array $data): Product
    {
        $product->update($data);
        return $product->fresh();
    }

    /**
     * Delete a product.
     */
    public function delete(Product $product): bool
    {
        return $product->delete();
    }

    /**
     * Get products with low stock.
     */
    public function getLowStockProducts(): Collection
    {
        return Product::whereRaw('stock_quantity <= low_stock_threshold')
            ->where('is_active', true)
            ->get();
    }

    /**
     * Adjust stock for a product.
     */
    public function adjustStock(Product $product, int $quantity, string $type = 'increase'): Product
    {
        if ($type === 'increase') {
            $product->increaseStock($quantity);
        } else {
            $product->decreaseStock($quantity);
        }

        return $product->fresh();
    }
}
