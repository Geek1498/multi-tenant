<?php

namespace App\Services;

use App\Exceptions\InvalidInvoiceStateException;
use App\Jobs\GenerateInvoicePdfJob;
use App\Jobs\SendInvoiceEmailJob;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Get paginated invoices with filters.
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $perPage = min($filters['per_page'] ?? 15, 100);
        $query = Invoice::with(['customer:id,name,email', 'items']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('issue_date', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->whereDate('issue_date', '<=', $filters['to_date']);
        }

        return $query->latest('issue_date')->paginate($perPage);
    }

    /**
     * Create a new invoice with items.
     */
    public function create(array $data): Invoice
    {
        return DB::transaction(function () use ($data) {
            // Create invoice
            $invoice = Invoice::create([
                'customer_id' => $data['customer_id'],
                'issue_date' => $data['issue_date'] ?? now(),
                'due_date' => $data['due_date'],
                'notes' => $data['notes'] ?? null,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'status' => 'draft',
            ]);

            // Add items
            foreach ($data['items'] as $itemData) {
                $this->addItem($invoice, $itemData);
            }

            // Calculate totals
            $invoice->calculateTotals();

            return $invoice->fresh(['customer', 'items']);
        });
    }

    /**
     * Update an invoice.
     */
    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data) {
            // Only allow updates for draft invoices
            if ($invoice->status !== 'draft') {
                throw new InvalidInvoiceStateException('Only draft invoices can be updated');
            }

            // Update invoice
            $invoice->update([
                'customer_id' => $data['customer_id'] ?? $invoice->customer_id,
                'issue_date' => $data['issue_date'] ?? $invoice->issue_date,
                'due_date' => $data['due_date'] ?? $invoice->due_date,
                'notes' => $data['notes'] ?? $invoice->notes,
                'discount_amount' => $data['discount_amount'] ?? $invoice->discount_amount,
            ]);

            // Update items if provided
            if (isset($data['items'])) {
                // Delete old items
                $invoice->items()->delete();

                // Add new items
                foreach ($data['items'] as $itemData) {
                    $this->addItem($invoice, $itemData);
                }
            }

            // Recalculate totals
            $invoice->calculateTotals();

            return $invoice->fresh(['customer', 'items']);
        });
    }

    /**
     * Add an item to an invoice.
     */
    public function addItem(Invoice $invoice, array $itemData): InvoiceItem
    {
        $item = $invoice->items()->create([
            'product_id' => $itemData['product_id'] ?? null,
            'description' => $itemData['description'],
            'quantity' => $itemData['quantity'],
            'unit_price' => $itemData['unit_price'],
            'tax_rate' => $itemData['tax_rate'] ?? 0,
        ]);

        // Decrease product stock if product_id is provided
        if (!empty($itemData['product_id'])) {
            $product = Product::find($itemData['product_id']);
            if ($product) {
                $product->decreaseStock($itemData['quantity']);
            }
        }

        return $item;
    }

    /**
     * Mark invoice as sent and queue email.
     */
    public function send(Invoice $invoice): Invoice
    {
        if ($invoice->status !== 'draft') {
            throw new InvalidInvoiceStateException('Only draft invoices can be sent');
        }

        $invoice->markAsSent();

        // Queue email job
        SendInvoiceEmailJob::dispatch($invoice);

        return $invoice->fresh();
    }

    /**
     * Mark invoice as paid.
     */
    public function markAsPaid(Invoice $invoice): Invoice
    {
        if ($invoice->status === 'paid') {
            throw new InvalidInvoiceStateException('Invoice is already paid');
        }

        if ($invoice->status === 'cancelled') {
            throw new InvalidInvoiceStateException('Cannot mark cancelled invoice as paid');
        }

        $invoice->markAsPaid();

        return $invoice->fresh();
    }

    /**
     * Cancel an invoice and restore stock.
     */
    public function cancel(Invoice $invoice): Invoice
    {
        if ($invoice->status === 'paid') {
            throw new InvalidInvoiceStateException('Cannot cancel paid invoice');
        }

        return DB::transaction(function () use ($invoice) {
            // Restore stock for items with products
            foreach ($invoice->items as $item) {
                if ($item->product_id) {
                    $product = Product::find($item->product_id);
                    if ($product) {
                        $product->increaseStock($item->quantity);
                    }
                }
            }

            $invoice->update(['status' => 'cancelled']);

            return $invoice->fresh();
        });
    }

    /**
     * Generate PDF for invoice.
     */
    public function generatePdf(Invoice $invoice): string
    {
        // Queue PDF generation job
        GenerateInvoicePdfJob::dispatch($invoice);

        return "PDF generation queued for invoice #{$invoice->invoice_number}";
    }

    /**
     * Delete an invoice (only drafts).
     */
    public function delete(Invoice $invoice): bool
    {
        if ($invoice->status !== 'draft') {
            throw new InvalidInvoiceStateException('Only draft invoices can be deleted');
        }

        return DB::transaction(function () use ($invoice) {
            // Restore stock
            foreach ($invoice->items as $item) {
                if ($item->product_id) {
                    $product = Product::find($item->product_id);
                    if ($product) {
                        $product->increaseStock($item->quantity);
                    }
                }
            }

            return $invoice->delete();
        });
    }
}
