<?php

namespace App\Jobs;

use App\Models\Organization;
use App\Models\Product;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CheckLowStockJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Organization $organization
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Set the current tenant context
        $this->organization->makeCurrent();

        // Get low stock products
        $lowStockProducts = Product::whereRaw('stock_quantity <= low_stock_threshold')
            ->where('is_active', true)
            ->get();

        if ($lowStockProducts->isEmpty()) {
            return;
        }

        // Get organization admins and owners
        $admins = User::whereHas('organizations', function ($query) {
            $query->where('organization_id', $this->organization->id)
                  ->whereIn('role', ['owner', 'admin']);
        })->get();

        // TODO: Send notification to admins
        // foreach ($admins as $admin) {
        //     Mail::to($admin->email)->send(new LowStockAlert($lowStockProducts));
        // }

        Log::info("Low stock alert", [
            'organization_id' => $this->organization->id,
            'low_stock_count' => $lowStockProducts->count(),
            'products' => $lowStockProducts->pluck('name')->toArray(),
        ]);
    }
}
