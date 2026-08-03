<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\Sale;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Genera documentos imprimibles (PDF y tickets térmicos) para ventas
 * y cotizaciones, pensados para previsualizarse en un iframe.
 */
class PrintController extends Controller
{
    /**
     * Comprobante de venta en PDF (A4).
     * Por defecto se transmite inline (vista previa en el navegador);
     * con ?download=1 se fuerza la descarga.
     */
    public function salePdf(Request $request, Sale $sale)
    {
        $this->authorizeCompany($sale->company_id);

        $sale->load([
            'customer' => fn ($query) => $query->withTrashed(),
            'user',
            'items.product',
            'payments',
            'company',
        ]);

        $pdf = Pdf::loadView('prints.sale_pdf', [
            'sale' => $sale,
            'company' => $sale->company,
        ]);

        $filename = 'venta_' . $sale->serie . '-' . str_pad($sale->correlative, 8, '0', STR_PAD_LEFT) . '.pdf';

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    /**
     * Ticket de venta en HTML para impresoras térmicas.
     * Acepta ?width=58|80 (milímetros, 80 por defecto). Se imprime
     * desde el diálogo del navegador, que envía al driver térmico.
     */
    public function saleTicket(Request $request, Sale $sale)
    {
        $this->authorizeCompany($sale->company_id);

        $sale->load([
            'customer' => fn ($query) => $query->withTrashed(),
            'user',
            'items.product',
            'payments',
            'company',
        ]);

        $width = (int) $request->query('width', 80);
        if (! in_array($width, [58, 80])) {
            $width = 80;
        }

        return view('prints.sale_ticket', [
            'sale' => $sale,
            'company' => $sale->company,
            'width' => $width,
        ]);
    }

    /**
     * Cotización en PDF (A4), inline por defecto o descarga con ?download=1.
     */
    public function quotationPdf(Request $request, Quotation $quotation)
    {
        $this->authorizeCompany($quotation->company_id);

        $quotation->load([
            'customer' => fn ($query) => $query->withTrashed(),
            'user',
            'items',
            'company',
        ]);

        $pdf = Pdf::loadView('prints.quotation_pdf', [
            'quotation' => $quotation,
            'company' => $quotation->company,
        ]);

        $filename = 'cotizacion_' . $quotation->quotation_number . '.pdf';

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    /**
     * Impide acceder a documentos de otra empresa.
     */
    private function authorizeCompany(?int $companyId): void
    {
        abort_unless($companyId === auth()->user()->company_id, 403);
    }
}
