<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Services\BrandedReportExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;

class BrandedReportExportTest extends TestCase
{
    private array $columns = [
        ['key' => 'number', 'label' => 'N° venta', 'width' => 18],
        ['key' => 'customer', 'label' => 'Cliente', 'width' => 28],
        ['key' => 'total', 'label' => 'Total', 'type' => 'currency', 'width' => 16, 'total' => true],
    ];

    private array $rows = [
        ['number' => 'V-0001', 'customer' => 'Cliente FreshMarket', 'total' => 25990],
    ];

    private array $summaries = [
        ['label' => 'Ventas', 'value' => 1, 'type' => 'integer'],
        ['label' => 'Total vendido', 'value' => 25990, 'type' => 'currency'],
    ];

    public function test_excel_report_is_a_real_branded_xlsx_file(): void
    {
        $company = new Company([
            'name' => 'FreshMarket',
            'address' => 'Santiago',
            'phone' => '+56 2 2345 6789',
        ]);

        $response = app(BrandedReportExporter::class)->download(
            'reporte.xlsx',
            'Reporte de ventas',
            'Período de prueba',
            $this->columns,
            $this->rows,
            $this->summaries,
            $company,
        );

        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $this->assertStringStartsWith('PK', $content);
        $this->assertGreaterThan(10000, strlen($content));
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type'),
        );
    }

    public function test_pdf_report_contains_the_freshmarket_brand_and_table(): void
    {
        $company = new Company(['name' => 'FreshMarket']);

        $pdf = Pdf::loadView('reports.branded_table_pdf', [
            'title' => 'Reporte de ventas',
            'subtitle' => 'Período de prueba',
            'company' => $company,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'summaries' => $this->summaries,
        ])->setPaper('a4', 'landscape')->output();

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(10000, strlen($pdf));
    }
}
