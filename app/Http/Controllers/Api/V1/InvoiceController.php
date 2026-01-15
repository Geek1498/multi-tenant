<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Invoice Management
 *
 * APIs for managing invoices and billing
 */
class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    /**
     * List invoices
     *
     * Get a paginated list of invoices with optional filters.
     *
     * @queryParam per_page integer Results per page (max 100). Example: 20
     * @queryParam status string Filter by status (draft, sent, paid, cancelled). Example: sent
     * @queryParam customer_id integer Filter by customer. Example: 5
     * @queryParam from_date date Filter from issue date. Example: 2026-01-01
     * @queryParam to_date date Filter to issue date. Example: 2026-01-31
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "invoice_number": "INV-202601-0001",
     *       "customer": {
     *         "id": 5,
     *         "name": "Acme Corp"
     *       },
     *       "status": "sent",
     *       "total_amount": "599.99"
     *     }
     *   ]
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $invoices = $this->invoiceService->list($request->all());
        return response()->json($invoices);
    }

    /**
     * Get invoice details
     *
     * @response 200 {
     *   "id": 1,
     *   "invoice_number": "INV-202601-0001",
     *   "customer": {
     *     "id": 5,
     *     "name": "Acme Corp"
     *   },
     *   "items": [
     *     {
     *       "description": "Premium Widget",
     *       "quantity": 5,
     *       "unit_price": "99.99",
     *       "total": "499.95"
     *     }
     *   ],
     *   "subtotal": "499.95",
     *   "tax_amount": "50.00",
     *   "total_amount": "549.95",
     *   "status": "sent"
     * }
     */
    public function show(Invoice $invoice): JsonResponse
    {
        $invoice->load(['customer', 'items.product']);
        return response()->json($invoice);
    }

    /**
     * Create invoice
     *
     * @bodyParam customer_id integer required Customer ID. Example: 5
     * @bodyParam issue_date date Invoice issue date. Example: 2026-01-15
     * @bodyParam due_date date required Payment due date. Example: 2026-02-15
     * @bodyParam discount_amount numeric Discount amount. Example: 50.00
     * @bodyParam notes string Additional notes. Example: Thank you for your business
     * @bodyParam items array required Invoice line items.
     * @bodyParam items[].product_id integer Product ID (optional). Example: 3
     * @bodyParam items[].description string required Item description. Example: Premium Widget
     * @bodyParam items[].quantity integer required Quantity. Example: 5
     * @bodyParam items[].unit_price numeric required Unit price. Example: 99.99
     * @bodyParam items[].tax_rate numeric Tax rate percentage. Example: 10
     *
     * @response 201 {
     *   "message": "Invoice created successfully",
     *   "data": {
     *     "id": 1,
     *     "invoice_number": "INV-202601-0001",
     *     "status": "draft"
     *   }
     * }
     */
    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $invoice = $this->invoiceService->create($request->validated());

        return response()->json([
            'message' => 'Invoice created successfully',
            'data' => $invoice,
        ], 201);
    }

    /**
     * Update invoice
     *
     * Only draft invoices can be updated.
     *
     * @bodyParam customer_id integer Customer ID. Example: 5
     * @bodyParam due_date date Payment due date. Example: 2026-02-20
     * @bodyParam discount_amount numeric Discount amount. Example: 75.00
     * @bodyParam notes string Additional notes. Example: Updated notes
     * @bodyParam items array Invoice line items (replaces all existing items).
     *
     * @response 200 {
     *   "message": "Invoice updated successfully",
     *   "data": {
     *     "id": 1,
     *     "invoice_number": "INV-202601-0001"
     *   }
     * }
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): JsonResponse
    {
        try {
            $invoice = $this->invoiceService->update($invoice, $request->validated());

            return response()->json([
                'message' => 'Invoice updated successfully',
                'data' => $invoice,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete invoice
     *
     * Only draft invoices can be deleted.
     *
     * @response 200 {
     *   "message": "Invoice deleted successfully"
     * }
     */
    public function destroy(Invoice $invoice): JsonResponse
    {
        try {
            $this->invoiceService->delete($invoice);

            return response()->json([
                'message' => 'Invoice deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Send invoice
     *
     * Mark invoice as sent and email it to the customer.
     *
     * @response 200 {
     *   "message": "Invoice sent successfully",
     *   "data": {
     *     "id": 1,
     *     "status": "sent",
     *     "sent_at": "2026-01-15T10:30:00.000000Z"
     *   }
     * }
     */
    public function send(Invoice $invoice): JsonResponse
    {
        try {
            $invoice = $this->invoiceService->send($invoice);

            return response()->json([
                'message' => 'Invoice sent successfully',
                'data' => $invoice,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Mark invoice as paid
     *
     * Mark an invoice as paid.
     *
     * @response 200 {
     *   "message": "Invoice marked as paid",
     *   "data": {
     *     "id": 1,
     *     "status": "paid",
     *     "paid_at": "2026-01-15T10:30:00.000000Z"
     *   }
     * }
     */
    public function markAsPaid(Invoice $invoice): JsonResponse
    {
        try {
            $invoice = $this->invoiceService->markAsPaid($invoice);

            return response()->json([
                'message' => 'Invoice marked as paid',
                'data' => $invoice,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Cancel invoice
     *
     * Cancel an invoice and restore product stock.
     *
     * @response 200 {
     *   "message": "Invoice cancelled successfully",
     *   "data": {
     *     "id": 1,
     *     "status": "cancelled"
     *   }
     * }
     */
    public function cancel(Invoice $invoice): JsonResponse
    {
        try {
            $invoice = $this->invoiceService->cancel($invoice);

            return response()->json([
                'message' => 'Invoice cancelled successfully',
                'data' => $invoice,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Generate invoice PDF
     *
     * Generate and download invoice as PDF.
     *
     * @response 200 {
     *   "message": "PDF generation queued for invoice #INV-202601-0001"
     * }
     */
    public function pdf(Invoice $invoice): JsonResponse
    {
        $message = $this->invoiceService->generatePdf($invoice);

        return response()->json([
            'message' => $message,
        ]);
    }
}
