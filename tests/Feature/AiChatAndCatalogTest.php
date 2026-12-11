<?php

namespace Tests\Feature;

use App\Models\AiChatMessage;
use App\Models\AiProductCatalog;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiChatAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_changes_automatically_sync_ai_product_catalog(): void
    {
        $category = Category::factory()->create([
            'name' => 'Micro Controller/IOT',
            'slug' => 'micro-controller-iot',
            'is_active' => true,
        ]);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'ESP32-S3 N16R8 DevKit',
            'slug' => 'esp32-s3-n16r8-devkit',
            'sku' => 'ESP-S3-N16R8',
            'price' => 150000,
            'sale_price' => 125000,
            'stock' => 12,
            'image_path' => 'products/esp32.webp',
            'specs' => ['WiFi' => '2.4GHz', 'Flash' => '16MB'],
            'ai_keywords' => 'mikrokontroler wifi ble iot',
            'ai_summary' => 'Board ESP32-S3 dual-core dengan 16MB Flash dan 8MB PSRAM.',
            'use_cases' => 'Smart Home, AIoT',
            'is_active' => true,
        ]);

        $entry = AiProductCatalog::query()->where('product_id', $product->id)->first();
        $this->assertNotNull($entry);
        $this->assertSame('ESP-S3-N16R8', $entry->sku);
        $this->assertSame('Micro Controller/IOT', $entry->category_name);
        $this->assertSame('/product/esp32-s3-n16r8-devkit', $entry->product_url);
        $this->assertSame('/storage/products/esp32.webp', $entry->image_url);
        $this->assertSame('Rp 125.000', $entry->formatted_price);
        $this->assertSame('Rp 150.000', $entry->original_formatted_price);
        $this->assertTrue($entry->is_available);
        $this->assertStringContainsString('WiFi: 2.4GHz', (string) $entry->specs_text);
        $this->assertStringContainsString('mikrokontroler', (string) $entry->keywords);
        $this->assertStringContainsString('esp32-s3 n16r8 devkit', $entry->search_blob);

        $category->update(['name' => 'Mikrokontroler IoT']);
        $this->assertSame('Mikrokontroler IoT', $entry->fresh()->category_name);

        $product->delete();
        $this->assertDatabaseMissing('ai_product_catalog', ['product_id' => $product->id]);

        $product->restore();
        $this->assertDatabaseHas('ai_product_catalog', ['product_id' => $product->id]);
    }

    public function test_ai_sync_catalog_command_backfills_missing_entries(): void
    {
        $product = Product::factory()->create(['name' => 'DHT11 Sensor Suhu']);
        AiProductCatalog::query()->where('product_id', $product->id)->delete();

        $this->artisan('ai:sync-catalog')->assertSuccessful();

        $this->assertDatabaseHas('ai_product_catalog', [
            'product_id' => $product->id,
            'name' => 'DHT11 Sensor Suhu',
        ]);
    }

    public function test_ai_chat_page_renders_and_validates_message(): void
    {
        $this->get(route('ai-chat.index'))
            ->assertOk()
            ->assertSee('NEURON AI SHOPPING ASSISTANT');

        $this->postJson(route('ai-chat.message'), ['message' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }

    public function test_ai_chat_sends_to_python_backend_and_persists_aligned_product_cards(): void
    {
        Http::preventStrayRequests();

        $category = Category::factory()->create(['name' => 'Sensor Module']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'HC-SR04 Sensor Jarak Ultrasonik',
            'slug' => 'hc-sr04-sensor-jarak',
            'sku' => 'SNR-J-SR04',
            'price' => 25000,
            'sale_price' => null,
            'stock' => 20,
            'image_path' => 'products/hcsr04.webp',
            'summary' => 'Sensor pengukur jarak non-kontak 2cm hingga 400cm.',
        ]);

        Http::fake([
            '127.0.0.1:8001/chat' => Http::response([
                'reply' => 'Kami punya **HC-SR04 Sensor Jarak Ultrasonik** yang cocok untuk mengukur jarak 2-400cm.',
                'products' => [
                    ['id' => $product->id],
                ],
                'model' => 'llama-3.3-70b-versatile',
                'latency_ms' => 240,
            ], 200),
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('ai-chat.message'), [
                'message' => 'Ada sensor jarak ultrasonik?',
            ]);

        $response->assertOk()
            ->assertJsonPath('degraded', false)
            ->assertJsonPath('user_message.role', 'user')
            ->assertJsonPath('assistant_message.role', 'assistant')
            ->assertJsonPath('assistant_message.products.0.id', $product->id)
            ->assertJsonPath('assistant_message.products.0.image_url', '/storage/products/hcsr04.webp')
            ->assertJsonPath('assistant_message.products.0.product_url', '/product/hc-sr04-sensor-jarak')
            ->assertJsonPath('assistant_message.products.0.formatted_price', 'Rp 25.000');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://127.0.0.1:8001/chat'
            && $request['message'] === 'Ada sensor jarak ultrasonik?'
            && is_array($request['snapshot']['catalog'] ?? null));

        $this->assertSame(2, AiChatMessage::query()->count());

        $this->actingAs($user)
            ->getJson(route('ai-chat.history'))
            ->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.1.products.0.sku', 'SNR-J-SR04');

        $this->actingAs($user)
            ->postJson(route('ai-chat.reset'))
            ->assertOk()
            ->assertJsonCount(0, 'messages');
    }

    public function test_ai_chat_gracefully_falls_back_when_python_backend_is_unavailable(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            '*' => Http::failedConnection(),
        ]);

        $product = Product::factory()->create([
            'name' => 'DHT11 Sensor Suhu',
            'sku' => 'SNR-SH-1',
            'stock' => 8,
        ]);

        $this->postJson(route('ai-chat.message'), [
            'message' => 'Cari sensor suhu DHT11',
        ])
            ->assertOk()
            ->assertJsonPath('degraded', true)
            ->assertJsonPath('assistant_message.products.0.id', $product->id);
    }
}
