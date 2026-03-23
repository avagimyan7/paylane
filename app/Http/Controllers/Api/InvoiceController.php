<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\BillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $invoices = $this->billingService->getInvoices($request->user());

            return ApiResponse::success($invoices);
        } catch (ApiErrorException $e) {
            return ApiResponse::error('Unable to fetch invoices.', statusCode: 500);
        }
    }

    public function download(Request $request, string $invoiceId): mixed
    {
        try {
            return $request->user()->downloadInvoice($invoiceId, [
                'vendor' => config('app.name'),
            ]);
        } catch (\Exception $e) {
            return ApiResponse::error('Unable to download invoice.', statusCode: 500);
        }
    }
}
