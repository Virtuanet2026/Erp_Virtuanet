<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_can_be_created_with_an_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->post('/products', [
                'name' => 'Naranja Premium',
                'sku' => 'NAR-001',
                'barcode' => '780000000001',
                'description' => 'Naranja fresca',
                'cost_price' => 500,
                'sale_price' => 900,
                'wholesale_price' => 750,
                'min_stock' => 5,
                'max_stock' => 100,
                'unit' => 'kg',
                'track_stock' => true,
                'image' => UploadedFile::fake()->image('naranja.webp', 800, 800),
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect('/products');

        $product = Product::where('sku', 'NAR-001')->firstOrFail();
        $this->assertNotNull($product->getMainImage());
        Storage::disk('public')->assertExists($product->getMainImage());
    }

    public function test_product_image_can_be_replaced(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Storage::disk('public')->put('products/old.jpg', 'old');

        $product = Product::create([
            'company_id' => $user->company_id,
            'name' => 'Manzana',
            'sku' => 'MAN-001',
            'cost_price' => 400,
            'sale_price' => 800,
            'min_stock' => 5,
            'unit' => 'kg',
            'track_stock' => true,
            'images' => ['products/old.jpg'],
        ]);

        $response = $this
            ->actingAs($user)
            ->post("/products/{$product->id}", [
                '_method' => 'patch',
                'name' => $product->name,
                'sku' => $product->sku,
                'cost_price' => $product->cost_price,
                'sale_price' => $product->sale_price,
                'min_stock' => $product->min_stock,
                'unit' => $product->unit,
                'track_stock' => true,
                'is_active' => true,
                'image' => UploadedFile::fake()->image('manzana.png', 800, 800),
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect('/products');

        $product->refresh();
        Storage::disk('public')->assertMissing('products/old.jpg');
        Storage::disk('public')->assertExists($product->getMainImage());
    }
}
