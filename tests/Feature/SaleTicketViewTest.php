<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class SaleTicketViewTest extends TestCase
{
    public function test_fully_paid_ticket_uses_freshmarket_brand_without_repeating_paid_total(): void
    {
        $html = view('prints.sale_ticket', [
            'sale' => $this->sale(balance: 0, paidAmount: 14161),
            'company' => (object) [
                'name' => 'FreshMarket',
                'ruc' => null,
                'address' => 'Dirección Principal',
                'phone' => '123456789',
            ],
            'width' => 80,
        ])->render();

        $this->assertStringContainsString('FreshMarket', $html);
        $this->assertStringNotContainsString('<td>Pagado</td>', $html);
        $this->assertStringNotContainsString('<td>Abonado</td>', $html);
        $this->assertStringNotContainsString('<tr class="bold"><td>Saldo</td>', $html);
    }

    public function test_partially_paid_ticket_displays_installment_and_outstanding_balance(): void
    {
        $html = view('prints.sale_ticket', [
            'sale' => $this->sale(balance: 9161, paidAmount: 5000),
            'company' => (object) ['name' => 'FreshMarket', 'ruc' => null, 'address' => null, 'phone' => null],
            'width' => 80,
        ])->render();

        $this->assertStringContainsString('<td>Abonado</td>', $html);
        $this->assertStringContainsString('<tr class="bold"><td>Saldo</td>', $html);
    }

    private function sale(float $balance, float $paidAmount): object
    {
        return (object) [
            'serie' => 'F001',
            'correlative' => 12,
            'document_type' => 'factura',
            'sale_date' => Carbon::parse('2026-07-29'),
            'created_at' => Carbon::parse('2026-07-29 18:59'),
            'customer' => (object) ['name' => 'María González', 'document_number' => '15.482.910-6'],
            'requires_delivery' => true,
            'delivery_address' => 'Los Aromos 325',
            'delivery_time' => null,
            'user' => (object) ['name' => 'Administrador'],
            'items' => collect([(object) [
                'product_name' => 'Cebolla nueva',
                'quantity' => 10,
                'unit_price' => 1190,
                'total' => 14161,
                'discount_amount' => 0,
                'product' => (object) ['unit' => 'kg'],
            ]]),
            'subtotal' => 11900,
            'discount_amount' => 0,
            'tax_rate' => 19,
            'tax_amount' => 2261,
            'total' => 14161,
            'paid_amount' => $paidAmount,
            'balance' => $balance,
            'payments' => collect(),
            'notes' => null,
        ];
    }
}
