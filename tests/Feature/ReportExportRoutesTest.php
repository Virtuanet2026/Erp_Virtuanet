<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_operational_reports_can_be_exported_as_pdf_and_excel(): void
    {
        $company = Company::create([
            'name' => 'FreshMarket',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['company_id' => $company->id]);

        foreach ([
            'sales',
            'purchases',
            'inventory',
            'kardex',
            'profitability',
            'accounts-receivable',
            'accounts-payable',
        ] as $report) {
            $this->actingAs($user)
                ->get(route("reports.{$report}.pdf"))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            $this->actingAs($user)
                ->get(route("reports.{$report}.excel"))
                ->assertOk()
                ->assertHeader(
                    'content-type',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                );
        }
    }
}
