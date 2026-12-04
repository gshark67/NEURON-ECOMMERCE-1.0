<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@neuronshop.test'],
            [
                'name' => 'Cichan Sensei (Admin)',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '081299001122',
                'address' => 'Jl. Akihabara No. 88, Ink District',
                'city' => 'Jakarta Selatan',
                'postal_code' => '12190',
                'bio' => 'Principal Curator & Manga Hardware Architect at NEURON SHOP.',
                'ink_accent' => 'amber',
                'comic_frame' => 'volt',
                'is_active' => true,
            ]
        );

        $customer = User::query()->updateOrCreate(
            ['email' => 'cichan@neuronshop.test'],
            [
                'name' => 'Cichan Otaku',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'phone' => '081344556677',
                'address' => 'Jl. Shibuya Cyber No. 21',
                'city' => 'Bandung',
                'postal_code' => '40115',
                'bio' => 'Collector of retro cyberdecks and inked mechanical keyboards.',
                'ink_accent' => 'cyan',
                'comic_frame' => 'halftone',
                'is_active' => true,
            ]
        );

        $categoriesData = [
            [
                'name' => 'Mechanical Keyboards',
                'slug' => 'mechanical-keyboards',
                'badge_text' => 'THOCK!',
                'description' => 'Keyboard mekanikal custom, keycaps PBT manga ink, dan switch tactile presisi.',
                'image_path' => '/images/catalog/keyboard.svg',
                'sort_order' => 1,
            ],
            [
                'name' => 'Retro Cyberdecks',
                'slug' => 'retro-cyberdecks',
                'badge_text' => 'BOOT!',
                'description' => 'Terminal retro CRT, mini PC industrial, dan rig cyberdeck modular.',
                'image_path' => '/images/catalog/cyberdeck.svg',
                'sort_order' => 2,
            ],
            [
                'name' => 'Silicon & MCU Kits',
                'slug' => 'silicon-mcu-kits',
                'badge_text' => 'ZAP!',
                'description' => 'Mikrokontroler, devkit RP2040/ESP32, logic analyzer, dan modul IoT.',
                'image_path' => '/images/catalog/chipkit.svg',
                'sort_order' => 3,
            ],
            [
                'name' => 'Studio Audio & IEM',
                'slug' => 'studio-audio-iem',
                'badge_text' => 'BASS!',
                'description' => 'Headphone monitoring, DAC/AMP portable, dan In-Ear Monitor beresolusi tinggi.',
                'image_path' => '/images/catalog/audio.svg',
                'sort_order' => 4,
            ],
            [
                'name' => 'Pocket Handhelds',
                'slug' => 'pocket-handhelds',
                'badge_text' => 'PLAY!',
                'description' => 'Konsol genggam retro OLED, kontroler arcade, dan aksesori portable.',
                'image_path' => '/images/catalog/handheld.svg',
                'sort_order' => 5,
            ],
            [
                'name' => 'Manga Inked Merch',
                'slug' => 'manga-inked-merch',
                'badge_text' => 'INK!',
                'description' => 'Deskmat edisi kolektor, artbook skema hardware, stiker vinyl, dan apparel.',
                'image_path' => '/images/catalog/merch.svg',
                'sort_order' => 6,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge($cat, ['is_active' => true])
            );
        }

        $productsData = [
            [
                'category' => 'mechanical-keyboards',
                'name' => 'NEURON MK-75 Inked Gasket Keyboard',
                'slug' => 'neuron-mk-75-inked-gasket-keyboard',
                'sku' => 'NRN-KB-075',
                'summary' => 'Keyboard 75% gasket mount dengan keycap PBT motif manga halftone & knob CNC.',
                'description' => 'Dirancang dengan struktur gasket poron 5 lapis dan plate FR4 untuk karakter suara creamy-thocky. Dilengkapi keycap Dye-Sub PBT tema Manga Inked Comic, koneksi Tri-Mode (USB-C, 2.4GHz, Bluetooth 5.3), serta firmware QMK/VIA penuh.',
                'price' => 1499000,
                'sale_price' => 1249000,
                'stock' => 18,
                'badge' => 'HOT!',
                'image_path' => '/images/catalog/keyboard.svg',
                'gallery' => ['/images/catalog/keyboard.svg', '/images/catalog/merch.svg'],
                'is_featured' => true,
                'sold_count' => 84,
                'specs' => [
                    'Layout' => '75% Exploded + Rotary Knob',
                    'Mount' => 'Poron Gasket Mount + Flex-Cut PCB',
                    'Konektivitas' => 'USB-C / 2.4GHz Low-Latency / BT 5.3',
                    'Baterai' => '4000mAh Li-Po',
                ],
            ],
            [
                'category' => 'mechanical-keyboards',
                'name' => 'Shonen Halftone PBT Keycap Set (142 Keys)',
                'slug' => 'shonen-halftone-pbt-keycap-set',
                'sku' => 'NRN-KC-142',
                'summary' => 'Set keycap 142 tombol Cherry Profile dengan legend katakana dan panel komik.',
                'description' => 'Keycap tebal 1.6mm bahan PBT anti-kilap dengan cetakan 5-sided dye-sublimation bergaya tinta komik hitam-putih serta tombol aksen Volt Yellow dan Crimson.',
                'price' => 450000,
                'sale_price' => 389000,
                'stock' => 32,
                'badge' => 'NEW!',
                'image_path' => '/images/catalog/keyboard.svg',
                'gallery' => ['/images/catalog/keyboard.svg'],
                'is_featured' => false,
                'sold_count' => 53,
                'specs' => [
                    'Profile' => 'Cherry Profile',
                    'Material' => '1.6mm Thick PBT Dye-Sub',
                    'Jumlah Tombol' => '142 Keys (Support 60%/65%/75%/TKL/Full)',
                ],
            ],
            [
                'category' => 'retro-cyberdecks',
                'name' => 'NEURON Terminal-99 Mini Cyberdeck',
                'slug' => 'neuron-terminal-99-mini-cyberdeck',
                'sku' => 'NRN-CD-099',
                'summary' => 'Workstation retro CRT-inspired berbasis ARM/x86 dengan layar IPS 7-inch hi-contrast.',
                'description' => 'Terinspirasi langsung dari komputer klasik tahun 90-an dengan sentuhan komik modern. Cocok untuk homelab dashboard, terminal coding portable, maupun display desk setup.',
                'price' => 3490000,
                'sale_price' => 2990000,
                'stock' => 7,
                'badge' => 'LIMITED',
                'image_path' => '/images/catalog/cyberdeck.svg',
                'gallery' => ['/images/catalog/cyberdeck.svg', '/images/catalog/chipkit.svg'],
                'is_featured' => true,
                'sold_count' => 27,
                'specs' => [
                    'Display' => '7.0" IPS 1280x800 Anti-Glare',
                    'Prosesor' => 'Quad-Core 2.4GHz + NPU AI Accelerator',
                    'RAM / Storage' => '16GB LPDDR5 / 512GB NVMe SSD',
                    'Port' => '2x USB4, Dual HDMI, GbE LAN, GPIO Header',
                ],
            ],
            [
                'category' => 'retro-cyberdecks',
                'name' => 'CRT-Mini Pixel Monitor 8" (4:3 Ink Edition)',
                'slug' => 'crt-mini-pixel-monitor-8-inch',
                'sku' => 'NRN-MN-008',
                'summary' => 'Monitor sekunder rasio 4:3 bergaya tabung retro dengan shader scanline hardware.',
                'description' => 'Casing ABS matte bertekstur dengan bezel komik tebal, input HDMI dan USB-C DisplayPort Alt-Mode, serta speaker stereo internal.',
                'price' => 1350000,
                'sale_price' => null,
                'stock' => 12,
                'badge' => 'RETRO',
                'image_path' => '/images/catalog/cyberdeck.svg',
                'gallery' => ['/images/catalog/cyberdeck.svg'],
                'is_featured' => false,
                'sold_count' => 19,
                'specs' => [
                    'Panel' => '8.0" 1024x768 IPS (4:3)',
                    'Input' => 'Mini HDMI + USB-C DP',
                    'Fitur' => 'Hardware Scanline Toggle & OSD Dial',
                ],
            ],
            [
                'category' => 'silicon-mcu-kits',
                'name' => 'NEURON Core-S3 Dual-Core AI DevKit',
                'slug' => 'neuron-core-s3-dual-core-ai-devkit',
                'sku' => 'NRN-MC-003',
                'summary' => 'Board mikrokontroler Wi-Fi 6 + BLE 5.3 dengan layar OLED monochrome terintegrasi.',
                'description' => 'Board eksperimen lengkap untuk engineer dan maker: dilengkapi akselerasi vektor AI, USB-C OTG, slot microSD, dan header breadboard-friendly dengan silkscreen ala manga.',
                'price' => 265000,
                'sale_price' => 219000,
                'stock' => 45,
                'badge' => 'HOT!',
                'image_path' => '/images/catalog/chipkit.svg',
                'gallery' => ['/images/catalog/chipkit.svg'],
                'is_featured' => true,
                'sold_count' => 146,
                'specs' => [
                    'MCU' => 'Dual-Core 240MHz + Vector Extensions',
                    'Memori' => '16MB Flash / 8MB PSRAM',
                    'Display' => '0.96" OLED Monochrome Built-in',
                    'Wireless' => 'Wi-Fi 6 + Bluetooth 5.3 LE',
                ],
            ],
            [
                'category' => 'silicon-mcu-kits',
                'name' => 'SparkProbe 16-Channel Logic Analyzer',
                'slug' => 'sparkprobe-16-channel-logic-analyzer',
                'sku' => 'NRN-LA-016',
                'summary' => 'Analyzer sinyal digital USB-C 200MS/s untuk debugging SPI, I2C, UART, dan CAN.',
                'description' => 'Alat wajib bench engineer. Bodi aluminium CNC berbalut sleeve komik tahan panas dengan perlindungan ESD di setiap channel.',
                'price' => 590000,
                'sale_price' => null,
                'stock' => 14,
                'badge' => 'NEW!',
                'image_path' => '/images/catalog/chipkit.svg',
                'gallery' => ['/images/catalog/chipkit.svg'],
                'is_featured' => false,
                'sold_count' => 31,
                'specs' => [
                    'Channel' => '16 Digital Channels (1.2V - 5.5V)',
                    'Sample Rate' => 'Up to 200 MS/s',
                    'Kompatibilitas' => 'Linux / macOS / Windows (PulseView)',
                ],
            ],
            [
                'category' => 'studio-audio-iem',
                'name' => 'KuroTone Planar Studio Headphone',
                'slug' => 'kurotone-planar-studio-headphone',
                'sku' => 'NRN-AU-400',
                'summary' => 'Headphone planar magnetic open-back dengan detailing vokal tajam dan bass presisi.',
                'description' => 'Driver planar 90mm ultra-tipis dalam housing kokoh hitam-putih dengan aksen kabel braided dual-3.5mm. Cocok untuk mixing, gaming kompetitif, dan musik J-Rock/Synthwave.',
                'price' => 1850000,
                'sale_price' => 1590000,
                'stock' => 9,
                'badge' => 'HOT!',
                'image_path' => '/images/catalog/audio.svg',
                'gallery' => ['/images/catalog/audio.svg'],
                'is_featured' => true,
                'sold_count' => 42,
                'specs' => [
                    'Driver' => '90mm Planar Magnetic',
                    'Impedansi' => '32 Ohm @ 102dB/mW',
                    'Kabel' => 'Detachable Braided OFC 3.5mm + Adapter 6.35mm',
                ],
            ],
            [
                'category' => 'studio-audio-iem',
                'name' => 'VoltDAC Mini USB-C Portable AMP',
                'slug' => 'voltdac-mini-usb-c-portable-amp',
                'sku' => 'NRN-DA-020',
                'summary' => 'DAC/AMP Hi-Res 32-bit/384kHz dual chip dengan output 3.5mm & 4.4mm balanced.',
                'description' => 'Dongle DAC bertenaga besar namun hemat daya untuk smartphone dan laptop, menghadirkan panggung suara luas tanpa noise floor.',
                'price' => 620000,
                'sale_price' => 549000,
                'stock' => 24,
                'badge' => 'NEW!',
                'image_path' => '/images/catalog/audio.svg',
                'gallery' => ['/images/catalog/audio.svg'],
                'is_featured' => false,
                'sold_count' => 65,
                'specs' => [
                    'DAC Chip' => 'Dual CS43198',
                    'Output' => '3.5mm SE + 4.4mm Balanced (280mW)',
                    'Format' => 'PCM 384kHz / DSD256 Native',
                ],
            ],
            [
                'category' => 'pocket-handhelds',
                'name' => 'NEURON Pocket-X Inked OLED Handheld',
                'slug' => 'neuron-pocket-x-inked-oled-handheld',
                'sku' => 'NRN-HH-100',
                'summary' => 'Konsol retro portable layar AMOLED 5.5" dengan D-pad micro-switch tactile.',
                'description' => 'Menjalankan game retro klasik hingga generasi 64-bit dan indie Linux port pada 60fps mulus. Bodi ergonomis dengan tekstur grip manga halftone.',
                'price' => 1790000,
                'sale_price' => 1490000,
                'stock' => 11,
                'badge' => 'HOT!',
                'image_path' => '/images/catalog/handheld.svg',
                'gallery' => ['/images/catalog/handheld.svg'],
                'is_featured' => true,
                'sold_count' => 76,
                'specs' => [
                    'Layar' => '5.5" AMOLED 1080p 60Hz',
                    'Baterai' => '5000mAh (Up to 7 Jam)',
                    'OS' => 'Linux RetroArch / Custom Frontend',
                    'Kontrol' => 'Hall-Effect Analog + Micro-Switch D-Pad',
                ],
            ],
            [
                'category' => 'pocket-handhelds',
                'name' => 'Manga Arcade Fightpad Wireless',
                'slug' => 'manga-arcade-fightpad-wireless',
                'sku' => 'NRN-FP-006',
                'summary' => 'Kontroler 6-button fighting game berlatensi 1ms untuk PC, Switch, dan Android.',
                'description' => 'Layout klasik 6 tombol muka dengan switch mekanikal low-profile yang responsif untuk combo presisi.',
                'price' => 520000,
                'sale_price' => null,
                'stock' => 16,
                'badge' => 'RETRO',
                'image_path' => '/images/catalog/handheld.svg',
                'gallery' => ['/images/catalog/handheld.svg'],
                'is_featured' => false,
                'sold_count' => 28,
                'specs' => [
                    'Polling Rate' => '1000Hz (Wired & 2.4GHz)',
                    'Switch' => 'Kailh Choc Low-Profile',
                    'Platform' => 'PC / Switch / Android / SteamOS',
                ],
            ],
            [
                'category' => 'manga-inked-merch',
                'name' => 'NEURON Vol.01 Comic Deskmat (900x400mm)',
                'slug' => 'neuron-vol-01-comic-deskmat',
                'sku' => 'NRN-DM-900',
                'summary' => 'Deskmat XL 4mm anti-fray dengan ilustrasi panel komik NEURON SHOP eksklusif.',
                'description' => 'Permukaan speed-control cloth halus dengan jahitan pinggir rapat dan alas karet natural anti-slip. Mempertegas setup meja kerja bergaya manga.',
                'price' => 245000,
                'sale_price' => 195000,
                'stock' => 40,
                'badge' => 'LIMITED',
                'image_path' => '/images/catalog/merch.svg',
                'gallery' => ['/images/catalog/merch.svg'],
                'is_featured' => true,
                'sold_count' => 112,
                'specs' => [
                    'Ukuran' => '900 x 400 x 4 mm',
                    'Permukaan' => 'Jacquard Micro-Weave Speed Cloth',
                    'Tepi' => 'Low-Profile Stitched Edge',
                ],
            ],
            [
                'category' => 'manga-inked-merch',
                'name' => 'Inked Circuit Collector Sticker & Zine Pack',
                'slug' => 'inked-circuit-collector-sticker-zine-pack',
                'sku' => 'NRN-ZN-012',
                'summary' => 'Bundel mini-zine arsitektur hardware 32 halaman + 12 stiker vinyl die-cut waterproof.',
                'description' => 'Cetak risograph hitam pekat di atas kertas art-carton tebal beserta stiker vinyl tahan air untuk laptop, cyberdeck, dan casing PC.',
                'price' => 125000,
                'sale_price' => null,
                'stock' => 60,
                'badge' => 'NEW!',
                'image_path' => '/images/catalog/merch.svg',
                'gallery' => ['/images/catalog/merch.svg'],
                'is_featured' => false,
                'sold_count' => 94,
                'specs' => [
                    'Isi Paket' => '1x Zine 32 Halaman + 12 Vinyl Stickers',
                    'Material Stiker' => 'Matte Laminated Waterproof Vinyl',
                ],
            ],
        ];

        $seededProducts = [];
        foreach ($productsData as $item) {
            $categoryModel = $categories[$item['category']];
            unset($item['category']);

            $seededProducts[] = Product::query()->updateOrCreate(
                ['slug' => $item['slug']],
                array_merge($item, [
                    'category_id' => $categoryModel->id,
                    'is_active' => true,
                    'views_count' => random_int(45, 420),
                ])
            );
        }

        // Coupons
        Coupon::query()->updateOrCreate(
            ['code' => 'NEURON10'],
            [
                'type' => 'percent',
                'value' => 10,
                'min_order' => 150000,
                'max_uses' => 500,
                'used_count' => 12,
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ]
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'INKVOLT50'],
            [
                'type' => 'fixed',
                'value' => 50000,
                'min_order' => 300000,
                'max_uses' => 250,
                'used_count' => 5,
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ]
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'CYBER20'],
            [
                'type' => 'percent',
                'value' => 20,
                'min_order' => 1000000,
                'max_uses' => 100,
                'used_count' => 2,
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ]
        );

        // Store Settings
        $settings = [
            ['key' => 'store_name', 'value' => 'NEURON SHOP', 'label' => 'Nama Toko', 'group' => 'general'],
            ['key' => 'store_tagline', 'value' => 'Manga Inked Hardware & Retro Cyberdeck Catalog', 'label' => 'Tagline Toko', 'group' => 'general'],
            ['key' => 'promo_ticker', 'value' => 'PAKAI KODE: NEURON10 (DISKON 10%) • INKVOLT50 (POTONGAN RP 50.000) • GRATIS ONGKIR ORDER > RP 2JT!', 'label' => 'Teks Ticker Promo', 'group' => 'banner'],
            ['key' => 'hero_title', 'value' => 'INKED TECH & CYBER GEAR', 'label' => 'Judul Hero Banner', 'group' => 'banner'],
            ['key' => 'hero_subtitle', 'value' => 'Koleksi hardware mekanikal, cyberdeck retro, devkit silikon, hingga merch edisi manga yang siap tempur.', 'label' => 'Subjudul Hero Banner', 'group' => 'banner'],
            ['key' => 'whatsapp_number', 'value' => '6281299001122', 'label' => 'Nomor WhatsApp CS', 'group' => 'contact'],
            ['key' => 'bank_account_info', 'value' => 'BCA 8820-1122-9900 a.n. NEURON SHOP STUDIO', 'label' => 'Rekening Transfer Bank', 'group' => 'payment'],
            ['key' => 'shipping_regular_cost', 'value' => '20000', 'label' => 'Ongkir Reguler (Rp)', 'group' => 'shipping'],
            ['key' => 'shipping_express_cost', 'value' => '40000', 'label' => 'Ongkir Express (Rp)', 'group' => 'shipping'],
            ['key' => 'shipping_instant_cost', 'value' => '65000', 'label' => 'Ongkir Instant (Rp)', 'group' => 'shipping'],
        ];

        foreach ($settings as $setting) {
            StoreSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
        StoreSetting::clearCache();

        // Sample Reviews
        if ($seededProducts !== []) {
            ProductReview::query()->updateOrCreate(
                ['product_id' => $seededProducts[0]->id, 'user_id' => $customer->id],
                [
                    'rating' => 5,
                    'title' => 'Suara thock mantap & art komik tajam!',
                    'comment' => 'Gasket mount-nya empuk banget, keycaps PBT motif manga benar-benar bikin setup meja terasa kayak halaman komik hidup.',
                ]
            );

            ProductReview::query()->updateOrCreate(
                ['product_id' => $seededProducts[2]->id, 'user_id' => $admin->id],
                [
                    'rating' => 5,
                    'title' => 'Cyberdeck paling ikonik untuk homelab',
                    'comment' => 'Layar 7 inch-nya super tajam untuk monitoring server dan terminal SSH.',
                ]
            );

            // Sample completed & pending orders for customer
            if (! Order::query()->where('order_number', 'NRN-20261201-0001')->exists()) {
                $firstProduct = $seededProducts[0];
                $secondProduct = $seededProducts[10];
                $subtotal = $firstProduct->effectivePrice() + $secondProduct->effectivePrice();

                $order = Order::query()->create([
                    'order_number' => 'NRN-20261201-0001',
                    'user_id' => $customer->id,
                    'status' => 'completed',
                    'payment_method' => 'bank_transfer',
                    'shipping_method' => 'express',
                    'shipping_cost' => 40000,
                    'subtotal' => $subtotal,
                    'discount_amount' => 50000,
                    'coupon_code' => 'INKVOLT50',
                    'total' => $subtotal + 40000 - 50000,
                    'recipient_name' => $customer->name,
                    'recipient_phone' => $customer->phone ?? '081344556677',
                    'shipping_address' => $customer->address ?? 'Jl. Shibuya Cyber No. 21',
                    'shipping_city' => $customer->city ?? 'Bandung',
                    'shipping_postal_code' => $customer->postal_code ?? '40115',
                    'tracking_number' => 'NRN-JNE-99887766',
                    'paid_at' => now()->subDays(2),
                ]);

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $firstProduct->id,
                    'product_name' => $firstProduct->name,
                    'product_sku' => $firstProduct->sku,
                    'product_image' => $firstProduct->image_path,
                    'unit_price' => $firstProduct->effectivePrice(),
                    'quantity' => 1,
                    'line_total' => $firstProduct->effectivePrice(),
                ]);

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $secondProduct->id,
                    'product_name' => $secondProduct->name,
                    'product_sku' => $secondProduct->sku,
                    'product_image' => $secondProduct->image_path,
                    'unit_price' => $secondProduct->effectivePrice(),
                    'quantity' => 1,
                    'line_total' => $secondProduct->effectivePrice(),
                ]);
            }
        }
    }
}
