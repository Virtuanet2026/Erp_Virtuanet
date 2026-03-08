<?php

namespace App\Http\Controllers;

use App\Services\PaymentPredictionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class PaymentPredictionController extends Controller
{
    public function __construct(
        private PaymentPredictionService $service
    ) {}

    /**
     * Analizar el riesgo de un cliente específico.
     * POST /customers/{customer}/analyze-risk
     */
    public function analyzeCustomer(int $customerId)
    {
        $result = $this->service->analyzeCustomer($customerId);
        return response()->json($result);
    }

    /**
     * Listar facturas pendientes ordenadas por score de riesgo.
     * GET /payment-risk/pending-invoices
     */
    public function pendingInvoicesRisk()
    {
        // TEMPORAL - testing (revertir antes de producción)
        $user = Auth::user() ?? User::first();
        $companyId = $user->company_id;
        $invoices = $this->service->getPendingInvoicesRisk($companyId);
        return response()->json($invoices);
    }
}
