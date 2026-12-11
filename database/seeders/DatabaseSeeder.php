<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Brand;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Deposit;
use App\Models\Invoice;
use App\Models\Maintenance;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductUnit;
use App\Models\RentalReturn;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->users();
        $this->deliveryZones();
        $this->catalog();
        $this->packages();
        $this->vouchers();
        $this->history();
    }

    private function users(): void
    {
        foreach ([
            ['Admin Rainbase', 'admin@rainbase.id', User::ADMIN, '081200000001'],
            ['Staff Rainbase', 'staff@rainbase.id', User::STAFF, '081200000002'],
            ['Rani Pelanggan', 'customer@rainbase.id', User::CUSTOMER, '081200000003'],
        ] as [$name, $email, $role, $phone]) {
            $u = new User(['name' => $name, 'email' => $email, 'password' => 'password', 'phone' => $phone, 'address' => 'Jl. Pajajaran No. 10, Bogor', 'city' => 'Bogor']);
            $u->role = $role;
            $u->email_verified_at = now();
            $u->save();
        }
        foreach (['Dimas Aryo', 'Siti Nurhaliza', 'Budi Santoso', 'Alya Putri', 'Fajar Ramadhan', 'Maya Lestari'] as $i => $name) {
            $u = new User(['name' => $name, 'email' => Str::slug($name).'@example.com', 'password' => 'password', 'phone' => '0813000000'.$i.'0', 'city' => ['Bogor', 'Depok', 'Jakarta', 'Bekasi', 'Tangerang', 'Bogor'][$i]]);
            $u->role = User::CUSTOMER;
            $u->save();
        }
    }

    private function deliveryZones(): void
    {
        foreach ([
            [0, 5, 10000],
            [5, 10, 15000],
            [10, 15, 20000],
            [15, 20, 25000],
            [20, 25, 35000],
            [25, 30, 45000],
        ] as [$min, $max, $fee]) {
            DeliveryZone::create(['min_km' => $min, 'max_km' => $max, 'fee' => $fee, 'is_active' => true]);
        }
    }

    private function catalog(): void
    {
        // Exactly 8 main categories
        $cats = [
            'Tenda & Perlengkapan Tidur' => 'cat-tenda',
            'Tas & Perlengkapan Bawaan' => 'cat-carrier',
            'Peralatan Memasak & Makan' => 'cat-cooking',
            'Penerangan & Kelistrikan' => 'cat-lighting',
            'Pakaian & Alas Kaki' => 'cat-accessories',
            'Peralatan Camping & Pendakian' => 'cat-furniture',
            'Keselamatan & P3K' => 'cat-safety',
            'Perlengkapan Minum & Aksesori' => 'cat-sleeping',
        ];
        $c = [];
        $i = 0;
        foreach ($cats as $name => $img) {
            $c[$name] = Category::create(['name' => $name, 'slug' => Str::slug($name), 'image' => "images/categories/{$img}.png", 'sort_order' => ++$i]);
        }

        // 14 Official Outdoor Brands (all have real local official SVG/PNG logos)
        // [name, logo, is_featured, featured_order]
        $brandSeed = [
            ['Eiger', 'images/brands/eiger.png', true, 1],
            ['Naturehike', 'images/brands/naturehike.png', true, 2],
            ['Consina', 'images/brands/consina.png', true, 3],
            ['The North Face', 'images/brands/the-north-face.svg', true, 4],
            ['Salomon', 'images/brands/salomon.svg', false, 0],
            ['Deuter', 'images/brands/deuter.svg', false, 0],
            ['Osprey', 'images/brands/osprey.png', false, 0],
            ['Columbia', 'images/brands/columbia.svg', false, 0],
            ['Merrell', 'images/brands/merrell.svg', false, 0],
            ['Decathlon', 'images/brands/decathlon.svg', false, 0],
            ['Coleman', 'images/brands/coleman.svg', false, 0],
            ['Jack Wolfskin', 'images/brands/jack-wolfskin.svg', false, 0],
            ['Montbell', 'images/brands/montbell.svg', false, 0],
            ['Black Diamond', 'images/brands/black-diamond.png', false, 0],
        ];
        $b = [];
        $bi = 0;
        foreach ($brandSeed as [$bName, $bLogo, $isFeatured, $featOrder]) {
            $b[$bName] = Brand::create([
                'name' => $bName,
                'slug' => Str::slug($bName),
                'logo' => $bLogo,
                'is_active' => true,
                'is_featured' => $isFeatured,
                'featured_order' => $featOrder,
                'show_in_marquee' => true,
                'sort_order' => ++$bi,
            ]);
        }

        // Product Types per Category
        $typeSeed = [
            'Tenda & Perlengkapan Tidur' => ['Tenda Ultraringan', 'Tenda Dome', 'Tenda Double Layer', 'Tenda Keluarga', 'Terpal & Flysheet', 'Sleeping Bag', 'Matras Angin', 'Hammock'],
            'Tas & Perlengkapan Bawaan' => ['Daypack', 'Carrier'],
            'Peralatan Memasak & Makan' => ['Kompor Portable', 'Nesting', 'Ketel Camping'],
            'Penerangan & Kelistrikan' => ['Headlamp', 'Lentera LED'],
            'Pakaian & Alas Kaki' => ['Jaket Hiking', 'Jas Hujan Outdoor', 'Celana Trekking', 'Topi Hiking', 'Sepatu Hiking', 'Sandal Gunung'],
            'Peralatan Camping & Pendakian' => ['Kursi Lipat', 'Meja Lipat', 'Tongkat Trekking', 'Carabiner', 'Kompas'],
            'Keselamatan & P3K' => ['Kotak P3K'],
            'Perlengkapan Minum & Aksesori' => ['Botol Minum', 'Dry Bag'],
        ];
        $pt = [];
        $ti = 0;
        foreach ($typeSeed as $catName => $types) {
            foreach ($types as $tName) {
                $pt[$tName] = ProductType::create([
                    'category_id' => $c[$catName]->id,
                    'name' => $tName,
                    'slug' => Str::slug($tName),
                    'sort_order' => ++$ti,
                    'is_active' => true,
                ]);
            }
        }

        // [name, category, brand, product_type, price, deposit, units, image, weight_kg, dimensions, included, specs, desc, featured, size_type]
        $products = [
            // 1. Tenda & Perlengkapan Tidur
            ['Tenda Ultraringan 1P', 'Tenda & Perlengkapan Tidur', 'Montbell', 'Tenda Ultraringan', 45000, 90000, 4, 'images/tenda-1p.jpg', 1.4, '210 x 90 x 100 cm', '1 inner tent, 1 flysheet, frame aluminium, 8 pasak, tas tenda', ['Kapasitas' => '1 orang', 'Lapisan' => 'Double layer', 'Tipe' => 'Ultraringan'], 'Tenda solo ultraringan untuk pendakian seorang diri dengan bobot ringkas dan pemasangan cepat.', false, null],
            ['Tenda Dome 2P', 'Tenda & Perlengkapan Tidur', 'Naturehike', 'Tenda Dome', 60000, 100000, 6, 'images/tenda-2p.jpg', 2.1, '210 x 135 x 110 cm', '1 inner tent, 1 outer flysheet, 2 frame aluminium, 10 pasak, tas tenda', ['Kapasitas' => '2 orang', 'Lapisan' => 'Double layer', 'Waterproof' => 'PU 3000 mm'], 'Tenda dome dua lapis berkapasitas 2 orang yang ringan, tahan angin, dan mudah dipasang untuk pendakian maupun camping.', true, null],
            ['Tenda Pendakian 3P', 'Tenda & Perlengkapan Tidur', 'The North Face', 'Tenda Double Layer', 80000, 150000, 4, 'images/tenda-3p.jpg', 2.4, '215 x 180 x 120 cm', '1 inner tent, 1 flysheet, frame aluminium, 12 pasak, tali angin', ['Kapasitas' => '3 orang', 'Lapisan' => 'Double layer', 'Tipe' => 'Geodesic dome'], 'Tenda pendakian kapasitas 3 orang dengan struktur stabil untuk jalur berangin dan area camp pegunungan.', false, null],
            ['Tenda Keluarga 4P', 'Tenda & Perlengkapan Tidur', 'Coleman', 'Tenda Keluarga', 100000, 200000, 6, 'images/tenda-4p.jpg', 2.8, '240 x 210 x 135 cm', '1 inner tent, 1 flysheet, 3 set frame, 12 pasak, tas jinjing', ['Kapasitas' => '4 orang', 'Lapisan' => 'Double layer', 'Waterproof' => 'PU 3000 mm'], 'Tenda keluarga kapasitas 4 orang dengan teras depan luas dan ventilasi silang. Cocok untuk camping keluarga di Bogor dan Puncak.', true, null],
            ['Tenda Besar 6P', 'Tenda & Perlengkapan Tidur', 'Coleman', 'Tenda Keluarga', 150000, 300000, 3, 'images/tenda-6p.jpg', 5.8, '300 x 260 x 175 cm', '1 kabin tenda, 1 full flysheet, 3 set frame, 16 pasak, tas penyimpanan', ['Kapasitas' => '6 orang', 'Lapisan' => 'Double layer', 'Tipe' => 'Tenda keluarga besar'], 'Tenda berkapasitas hingga 6 orang untuk rombongan atau keluarga besar dengan ruang berdiri yang lega.', false, null],
            ['Terpal Pelindung Tenda (Flysheet)', 'Tenda & Perlengkapan Tidur', 'Eiger', 'Terpal & Flysheet', 20000, 50000, 8, 'images/flysheet.jpg', 0.7, '300 x 300 cm', '1 lembar flysheet waterproof, 6 tali guyline, kantong simpan', ['Ukuran' => '3 x 3 meter', 'Fungsi' => 'Pelindung hujan & teduh'], 'Terpal pelindung tambahan untuk melindungi tenda dari hujan deras maupun dijadikan atap area masak.', false, null],
            ['Kantong Tidur (Sleeping Bag)', 'Tenda & Perlengkapan Tidur', 'Consina', 'Sleeping Bag', 25000, 75000, 14, 'images/sleeping-bag.jpg', 1.1, '205 x 75 cm', '1 kantong tidur, 1 compression sack', ['Tipe' => 'Mummy polar', 'Suhu nyaman' => '10°C'], 'Kantong tidur hangat berbahan polar lembut untuk menjaga suhu tubuh saat bermalam di dataran tinggi.', true, null],
            ['Matras Angin (Sleeping Pad)', 'Tenda & Perlengkapan Tidur', 'Naturehike', 'Matras Angin', 15000, 50000, 14, 'images/sleeping-mat.jpg', 0.6, '190 x 60 x 5 cm', '1 matras tiup, 1 kantong simpan', ['Tipe' => 'Inflatable', 'Material' => 'Nylon TPU'], 'Matras angin ringan yang empuk dan mampu menahan hawa dingin dari tanah lembap.', false, null],
            ['Hammock', 'Tenda & Perlengkapan Tidur', 'Decathlon', 'Hammock', 20000, 50000, 8, 'images/hammock.jpg', 0.65, '270 x 140 cm', '1 kain hammock, 2 tali webbing pohon', ['Beban maks' => '200 kg', 'Material' => 'Parasut nylon'], 'Hammock parasut ringan dan kuat, lengkap dengan tali pengikat pohon yang aman.', false, null],

            // 2. Tas & Perlengkapan Bawaan
            ['Tas Harian 20L (Daypack)', 'Tas & Perlengkapan Bawaan', 'Eiger', 'Daypack', 30000, 80000, 10, 'images/daypack-20l.jpg', 0.6, '46 x 27 x 18 cm', '1 tas harian 20L', ['Kapasitas' => '20 liter', 'Cocok untuk' => 'Tektok & pendakian harian'], 'Tas harian 20 liter yang ringan dan pas di punggung untuk aktivitas tektok tanpa menginap.', true, null],
            ['Tas Carrier 40L', 'Tas & Perlengkapan Bawaan', 'Consina', 'Carrier', 50000, 150000, 6, 'images/carrier-40l.jpg', 1.2, '58 x 30 x 22 cm', '1 unit carrier 40L, 1 rain cover', ['Kapasitas' => '40 liter', 'Rain cover' => 'Termasuk'], 'Tas carrier 40 liter dengan back system nyaman untuk perjalanan camping 1–2 malam.', false, null],
            ['Tas Carrier 60L', 'Tas & Perlengkapan Bawaan', 'Deuter', 'Carrier', 75000, 200000, 6, 'images/carrier-60l.jpg', 1.9, '70 x 34 x 25 cm', '1 unit carrier 60L, 1 rain cover', ['Kapasitas' => '60 liter', 'Frame' => 'Internal aluminium'], 'Tas carrier 60 liter berkapasitas lega untuk membawa tenda, kantong tidur, dan logistik pendakian.', true, null],
            ['Tas Carrier 70L', 'Tas & Perlengkapan Bawaan', 'Osprey', 'Carrier', 90000, 250000, 4, 'images/carrier-80l.jpg', 2.2, '76 x 36 x 28 cm', '1 unit carrier 70L, 1 rain cover', ['Kapasitas' => '70 liter', 'Frame' => 'Dual aluminium stay'], 'Tas carrier besar 70 liter untuk ekspedisi atau membawa perlengkapan kelompok.', false, null],

            // 3. Peralatan Memasak & Makan
            ['Kompor Portable', 'Peralatan Memasak & Makan', 'Decathlon', 'Kompor Portable', 20000, 75000, 10, 'images/stove.jpg', 0.4, '11 x 11 x 9 cm', '1 kompor lipat, 1 kotak pelindung', ['Bahan bakar' => 'Gas kaleng', 'Pemantik' => 'Elektrik'], 'Kompor gas portable lipat yang stabil, hemat bahan bakar, dan mudah dibawa.', true, null],
            ['Set Alat Masak Nesting', 'Peralatan Memasak & Makan', 'Decathlon', 'Nesting', 20000, 75000, 10, 'images/cookware.jpg', 0.9, '18 x 18 x 12 cm', '2 panci, 1 wajan, 2 mangkuk, sendok sup, tas jaring', ['Kapasitas' => '2–4 orang', 'Material' => 'Aluminium anodized'], 'Set peralatan masak bertumpuk (nesting) lengkap yang ringkas untuk memasak di alam terbuka.', false, null],
            ['Ketel Outdoor', 'Peralatan Memasak & Makan', 'Naturehike', 'Ketel Camping', 15000, 40000, 6, 'images/kettle.jpg', 0.3, '15 x 15 x 10 cm', '1 ketel outdoor + tas jaring', ['Kapasitas' => '1,1 liter', 'Material' => 'Aluminium'], 'Ketel outdoor ringan untuk merebus air kopi dan teh dengan cepat di camp.', false, null],

            // 4. Penerangan & Kelistrikan
            ['Lampu Kepala (Headlamp)', 'Penerangan & Kelistrikan', 'Black Diamond', 'Headlamp', 10000, 40000, 14, 'images/headlamp.jpg', 0.12, '6 x 4 x 3.5 cm', '1 headlamp, tali elastis', ['Kecerahan' => '300 lumen', 'Mode' => '3 mode cahaya'], 'Lampu kepala LED terang untuk pendakian malam dan penerangan tanpa memegang senter.', false, null],
            ['Lentera LED Camping', 'Penerangan & Kelistrikan', 'Coleman', 'Lentera LED', 15000, 50000, 10, 'images/lantern.jpg', 0.35, '10 x 10 x 16 cm', '1 lentera LED, kabel pengisi daya USB', ['Kecerahan' => '500 lumen', 'Daya' => 'Isi ulang USB'], 'Lentera LED isi ulang untuk menerangi area dalam tenda dan meja makan saat malam.', false, null],

            // 5. Pakaian & Alas Kaki (Sized!)
            ['Jaket Hiking Tahan Air', 'Pakaian & Alas Kaki', 'The North Face', 'Jaket Hiking', 35000, 100000, 10, 'images/jacket-hiking.jpg', 0.55, 'Terlipat 22 x 14 cm', '1 jaket hiking tahan air', ['Fitur' => 'Windbreaker & tahan air', 'Ukuran' => 'S, M, L, XL, XXL'], 'Jaket hiking tahan angin dan air untuk melindungi tubuh dari hujan serta suhu dingin gunung.', true, 'clothing'],
            ['Jas Hujan Outdoor', 'Pakaian & Alas Kaki', 'Jack Wolfskin', 'Jas Hujan Outdoor', 20000, 50000, 10, 'images/raincoat.jpg', 0.4, 'Terlipat 20 x 12 cm', '1 jas hujan + kantong simpan', ['Fitur' => 'Tahan hujan deras', 'Ukuran' => 'S, M, L, XL, XXL'], 'Jas hujan outdoor ringan yang menutup tubuh dan tas dari guyuran hujan di jalur pendakian.', false, 'clothing'],
            ['Celana Trekking Cepat Kering', 'Pakaian & Alas Kaki', 'Columbia', 'Celana Trekking', 25000, 75000, 10, 'images/trekking-pants.jpg', 0.35, 'Terlipat 24 x 16 cm', '1 celana trekking', ['Material' => 'Quick-dry stretch', 'Ukuran' => 'S, M, L, XL, XXL'], 'Celana trekking berbahan ringan dan cepat kering dengan banyak saku fungsional.', false, 'clothing'],
            ['Topi Hiking', 'Pakaian & Alas Kaki', 'The North Face', 'Topi Hiking', 10000, 30000, 8, 'images/sun-hat.jpg', 0.12, 'All size + tali dagu', '1 topi rimba hiking', ['Fitur' => 'Pelindung matahari 360°'], 'Topi hiking bertepi lebar untuk melindungi kepala dan wajah dari terik matahari selama perjalanan.', false, null],
            ['Sepatu Hiking', 'Pakaian & Alas Kaki', 'Salomon', 'Sepatu Hiking', 45000, 150000, 14, 'images/hiking-boots.jpg', 1.1, '32 x 24 x 14 cm', '1 pasang sepatu hiking', ['Sol' => 'Anti-selip', 'Ukuran' => '38–44'], 'Sepatu hiking dengan sol berdaya cengkeram kuat dan perlindungan pergelangan kaki untuk jalur berbatu.', true, 'footwear'],
            ['Sandal Gunung', 'Pakaian & Alas Kaki', 'Merrell', 'Sandal Gunung', 20000, 60000, 14, 'images/sandal-gunung.jpg', 0.6, '29 x 20 x 8 cm', '1 pasang sandal gunung', ['Sol' => 'Karet anti-licin', 'Ukuran' => '38–44'], 'Sandal gunung ergonomis yang nyaman dipakai di area camp maupun jalur basah.', false, 'footwear'],

            // 6. Peralatan Camping & Pendakian
            ['Kursi Lipat Camping', 'Peralatan Camping & Pendakian', 'Eiger', 'Kursi Lipat', 15000, 50000, 12, 'images/folding-chair.jpg', 2.2, '52 x 52 x 80 cm', '1 kursi lipat, 1 tas sarung', ['Beban maks' => '110 kg', 'Rangka' => 'Baja tubular'], 'Kursi lipat kokoh dengan sandaran nyaman dan tempat gelas untuk bersantai di camp ground.', true, null],
            ['Meja Lipat Camping', 'Peralatan Camping & Pendakian', 'Eiger', 'Meja Lipat', 25000, 75000, 5, 'images/folding-table.jpg', 4.5, '120 x 60 x 70 cm', '1 meja lipat koper', ['Material' => 'Aluminium & MDF', 'Beban maks' => '30 kg'], 'Meja lipat praktis untuk area memasak dan makan bersama di lokasi camping.', false, null],
            ['Tongkat Trekking', 'Peralatan Camping & Pendakian', 'Black Diamond', 'Tongkat Trekking', 15000, 50000, 12, 'images/trekking-pole.jpg', 0.55, '65–135 cm', '1 pasang (2 batang) tongkat trekking', ['Material' => 'Aluminium', 'Isi' => '2 batang'], 'Sepasang tongkat trekking untuk menjaga keseimbangan di tanjakan dan turunan.', false, null],
            ['Carabiner', 'Peralatan Camping & Pendakian', 'Montbell', 'Carabiner', 10000, 25000, 12, 'images/carabiner.jpg', 0.08, '10 x 6 cm', '1 unit carabiner pengunci', ['Material' => 'Alloy aluminium'], 'Carabiner serbaguna untuk menggantung lampu tenda, botol, atau mengamankan barang bawaan.', false, null],
            ['Kompas Navigasi', 'Peralatan Camping & Pendakian', 'Merrell', 'Kompas', 10000, 30000, 8, 'images/compass.jpg', 0.09, '11 x 6 cm', '1 kompas bidik/orientasi + tali', ['Fungsi' => 'Navigasi darat'], 'Kompas navigasi presisi untuk membantu membaca arah perjalanan saat tektok maupun pendakian.', false, null],

            // 7. Keselamatan & P3K
            ['Kotak P3K', 'Keselamatan & P3K', 'Merrell', 'Kotak P3K', 15000, 40000, 10, 'images/first-aid.jpeg', 0.3, '18 x 13 x 6 cm', 'Pouch P3K, perban, plester, antiseptik, selimut darurat, peluit', ['Isi' => 'P3K dasar + peluit + selimut darurat'], 'Perlengkapan pertolongan pertama dan keselamatan dasar yang wajib dibawa saat pendakian maupun tektok.', false, null],

            // 8. Perlengkapan Minum & Aksesori
            ['Botol Minum Outdoor', 'Perlengkapan Minum & Aksesori', 'Decathlon', 'Botol Minum', 10000, 30000, 14, 'images/water-bottle.jpg', 0.25, '24 x 8 cm (750 ml)', '1 botol minum stainless 750 ml', ['Kapasitas' => '750 ml', 'Material' => 'Stainless steel'], 'Botol minum tahan lama untuk menjaga kebutuhan hidrasi sepanjang perjalanan.', false, null],
            ['Dry Bag 20L', 'Perlengkapan Minum & Aksesori', 'Consina', 'Dry Bag', 10000, 30000, 12, 'images/dry-bag.jpg', 0.4, '60 x 24 cm', '1 dry bag 20L + tali selempang', ['Kapasitas' => '20 liter', 'Penutup' => 'Roll-top kedap air'], 'Tas kedap air untuk melindungi pakaian dan barang elektronik dari hujan.', false, null],
        ];

        foreach ($products as [$name, $cat, $brandName, $typeName, $price, $dep, $units, $img, $weight, $dim, $incl, $specs, $desc, $featured, $sizeType]) {
            $category = $c[$cat];
            $hasSizes = $sizeType !== null;
            $p = Product::create([
                'category_id' => $category->id,
                'brand_id' => $b[$brandName]->id ?? null,
                'product_type_id' => $pt[$typeName]->id ?? null,
                'name' => $name, 'slug' => Str::slug($name), 'description' => $desc,
                'price_per_day' => $price, 'deposit' => $dep, 'weight_kg' => $weight, 'dimensions' => $dim, 'included_items' => $incl,
                'specifications' => $specs, 'images' => [$img], 'condition' => 'Sangat Baik', 'is_featured' => $featured,
                'has_sizes' => $hasSizes, 'size_type' => $sizeType,
                'terms' => 'Wajib membawa identitas asli. Kerusakan/kehilangan menjadi tanggung jawab penyewa.',
                'rent_count' => random_int(12, 130),
            ]);

            if ($hasSizes) {
                $sizes = $sizeType === 'footwear' ? Product::FOOTWEAR_SIZES : Product::CLOTHING_SIZES;
                $n = 0;
                foreach ($sizes as $sz) {
                    for ($k = 1; $k <= 2; $k++) {
                        $n++;
                        ProductUnit::create([
                            'product_id' => $p->id,
                            'code' => strtoupper(Str::substr(Str::slug($name, ''), 0, 4)).'-'.str_pad((string) $p->id, 2, '0', STR_PAD_LEFT).'-'.$sz.'-'.$k,
                            'size' => $sz,
                            'condition' => 'Baik',
                        ]);
                    }
                }
            } else {
                for ($n = 1; $n <= $units; $n++) {
                    ProductUnit::create([
                        'product_id' => $p->id,
                        'code' => strtoupper(Str::substr(Str::slug($name, ''), 0, 4)).'-'.str_pad((string) $p->id, 2, '0', STR_PAD_LEFT).'-'.str_pad((string) $n, 3, '0', STR_PAD_LEFT),
                        'condition' => 'Baik',
                    ]);
                }
            }
        }

        // One unit in maintenance for operational realism
        $u = ProductUnit::where('product_id', Product::where('slug', 'tenda-keluarga-4p')->value('id'))->first();
        $u->update(['status' => 'maintenance', 'condition' => 'Perlu perbaikan']);
        Maintenance::create(['product_unit_id' => $u->id, 'reason' => 'Perbaikan resleting pintu', 'starts_on' => now()->subDays(2), 'ends_on' => now()->addDays(3), 'cost' => 75000, 'status' => 'in_progress']);
    }

    private function packages(): void
    {
        $pid = fn ($slug) => Product::where('slug', $slug)->value('id');
        $defs = [
            // 5 Paket Camping
            ['Solo Camping', 'camping', 'Perlengkapan lengkap untuk camping sendiri: tenda 1 orang, carrier, kantong tidur, matras, penerangan, alat masak, dan jaket outdoor.', 165000, 350000, 'images/tenda-1p.jpg', [
                ['tenda-ultraringan-1p', 1, null], ['tas-carrier-40l', 1, null], ['kantong-tidur-sleeping-bag', 1, null],
                ['matras-angin-sleeping-pad', 1, null], ['lampu-kepala-headlamp', 1, null], ['kompor-portable', 1, null],
                ['set-alat-masak-nesting', 1, null], ['jaket-hiking-tahan-air', 1, 'L'],
            ]],
            ['Camping Berdua', 'camping', 'Paket nyaman untuk dua orang: tenda 2P, carrier, 2 kantong tidur, 2 matras, lentera, kompor, dan set alat masak.', 210000, 450000, 'images/tenda-2p.jpg', [
                ['tenda-dome-2p', 1, null], ['tas-carrier-60l', 1, null], ['kantong-tidur-sleeping-bag', 2, null],
                ['matras-angin-sleeping-pad', 2, null], ['lentera-led-camping', 1, null], ['kompor-portable', 1, null], ['set-alat-masak-nesting', 1, null],
            ]],
            ['Camping Keluarga', 'camping', 'Tenda 4 orang, 4 kantong tidur & matras, lentera, meja lipat, 4 kursi lipat, dan set alat masak.', 320000, 600000, 'images/tenda-4p.jpg', [
                ['tenda-keluarga-4p', 1, null], ['kantong-tidur-sleeping-bag', 4, null], ['matras-angin-sleeping-pad', 4, null],
                ['lentera-led-camping', 1, null], ['meja-lipat-camping', 1, null], ['kursi-lipat-camping', 4, null], ['set-alat-masak-nesting', 1, null],
            ]],
            ['Camping Rombongan', 'camping', 'Paket kelompok besar dengan tenda 6 orang, perlengkapan makan bersama, dan penerangan.', 395000, 750000, 'images/tenda-6p.jpg', [
                ['tenda-besar-6p', 1, null], ['meja-lipat-camping', 1, null], ['kursi-lipat-camping', 6, null],
                ['kompor-portable', 2, null], ['set-alat-masak-nesting', 2, null], ['lentera-led-camping', 2, null],
            ]],
            ['Camping Musim Hujan', 'camping', 'Perlindungan ekstra saat musim hujan: tenda dua lapis, flysheet tambahan, jas hujan, dry bag, dan penerangan.', 155000, 320000, 'images/flysheet.jpg', [
                ['tenda-dome-2p', 1, null], ['terpal-pelindung-tenda-flysheet', 1, null], ['jas-hujan-outdoor', 2, 'L'],
                ['dry-bag-20l', 2, null], ['lentera-led-camping', 1, null],
            ]],

            // 3 Paket Tektok & Pendakian (tanpa tenda, kantong tidur, atau matras)
            ['Tektok Solo', 'tektok', 'Paket pendakian harian tanpa menginap: tas harian 20L, tongkat trekking, jaket tahan air, celana trekking, topi, botol minum, headlamp, dan P3K.', 125000, 280000, 'images/daypack-20l.jpg', [
                ['tas-harian-20l-daypack', 1, null], ['tongkat-trekking', 1, null], ['jaket-hiking-tahan-air', 1, 'L'],
                ['celana-trekking-cepat-kering', 1, 'L'], ['topi-hiking', 1, null], ['botol-minum-outdoor', 1, null],
                ['lampu-kepala-headlamp', 1, null], ['kotak-p3k', 1, null],
            ]],
            ['Tektok Berdua', 'tektok', 'Paket tektok berdua: 2 tas harian, 2 tongkat trekking, 2 jas hujan, kompas navigasi, kotak P3K, dan 2 botol minum.', 140000, 300000, 'images/trekking-pole.jpg', [
                ['tas-harian-20l-daypack', 2, null], ['tongkat-trekking', 2, null], ['jas-hujan-outdoor', 2, 'L'],
                ['kompas-navigasi', 1, null], ['kotak-p3k', 1, null], ['botol-minum-outdoor', 2, null],
            ]],
            ['Pendakian Pemula', 'tektok', 'Paket dasar pendakian harian bagi pemula: tas harian, tongkat trekking, botol minum, jas hujan, headlamp, dan P3K.', 85000, 180000, 'images/first-aid.jpeg',[
                ['tas-harian-20l-daypack', 1, null], ['tongkat-trekking', 1, null], ['botol-minum-outdoor', 1, null],
                ['jas-hujan-outdoor', 1, 'L'], ['lampu-kepala-headlamp', 1, null], ['kotak-p3k', 1, null],
            ]],

        ];

        foreach ($defs as [$name, $cat, $desc, $price, $dep, $img, $items]) {
            $pk = Package::create(['name' => $name, 'slug' => Str::slug($name), 'category' => $cat, 'description' => $desc, 'price_per_day' => $price, 'deposit' => $dep, 'image' => $img]);
            foreach ($items as [$slug, $qty, $sz]) {
                $pk->items()->create(['product_id' => $pid($slug), 'quantity' => $qty, 'size' => $sz]);
            }
        }
    }

    private function vouchers(): void
    {
        Voucher::create(['code' => 'RAINBASE10', 'title' => 'Diskon 10% Sewa', 'description' => 'Diskon 10% maksimal Rp50.000 untuk transaksi min. Rp100.000.', 'type' => 'percent', 'value' => 10, 'max_discount' => 50000, 'min_transaction' => 100000, 'starts_at' => now()->subMonth(), 'ends_at' => now()->addMonths(3), 'usage_limit' => 200]);
        Voucher::create(['code' => 'HEMAT25', 'title' => 'Potongan Rp25.000', 'description' => 'Potongan langsung Rp25.000 untuk transaksi min. Rp200.000.', 'type' => 'fixed', 'value' => 25000, 'min_transaction' => 200000, 'starts_at' => now()->subMonth(), 'ends_at' => now()->addMonths(2), 'usage_limit' => 100]);
    }

    /** Completed rentals over the last months so charts and reports have data. */
    private function history(): void
    {
        $customers = User::where('role', User::CUSTOMER)->get();
        $products = Product::where('has_sizes', false)->get();
        $seq = [];
        for ($i = 0; $i < 40; $i++) {
            $start = now()->subDays(random_int(5, 170))->setTime(random_int(8, 16), 0);
            $days = random_int(1, 3);
            $end = $start->copy()->addDays($days);
            $cust = $customers->random();
            $picked = $products->random(random_int(1, 3));
            $d = $start->format('Ymd');
            $seq[$d] = ($seq[$d] ?? 0) + 1;
            $subtotal = 0; $deposit = 0; $rows = [];
            foreach ($picked as $p) {
                $q = random_int(1, 2);
                $subtotal += $p->price_per_day * $q * $days; $deposit += $p->deposit * $q;
                $rows[] = [$p, $q];
            }
            $late = random_int(0, 5) === 0 ? random_int(20, 200) : 0;
            $penalty = $late ? (int) ceil($late / 60) * 10000 : 0;
            $b = Booking::create([
                'code' => 'RB-'.$d.'-'.str_pad((string) $seq[$d], 3, '0', STR_PAD_LEFT), 'user_id' => $cust->id, 'status' => Booking::COMPLETED, 'payment_status' => 'paid',
                'customer_name' => $cust->name, 'customer_phone' => $cust->phone ?? '081300000000', 'customer_email' => $cust->email,
                'pickup_at' => $start, 'return_at' => $end, 'actual_return_at' => $end->copy()->addMinutes($late), 'fulfillment' => 'pickup',
                'payment_method' => collect(['bank_transfer', 'qris', 'debit', 'cash'])->random(), 'payment_option' => 'full', 'duration_days' => $days,
                'rental_subtotal' => $subtotal, 'deposit_total' => $deposit, 'penalty_amount' => $penalty,
            ]);
            foreach ($rows as [$p, $q]) BookingItem::create(['booking_id' => $b->id, 'product_id' => $p->id, 'name' => $p->name, 'quantity' => $q, 'unit_price' => $p->price_per_day, 'unit_deposit' => $p->deposit]);
            Invoice::create(['booking_id' => $b->id, 'number' => 'INV-'.substr($b->code, 3), 'issued_at' => $start]);
            $pay = Payment::create(['booking_id' => $b->id, 'reference' => $b->code.'-H', 'method' => $b->payment_method, 'channel' => $b->payment_method === 'cash' ? 'offline' : 'online', 'kind' => 'full', 'status' => 'paid', 'amount' => $subtotal + $deposit, 'paid_at' => $start->copy()->subHours(5)]);
            Transaction::create(['code' => 'TRX-'.$d.'-'.$seq[$d].'R', 'booking_id' => $b->id, 'payment_id' => $pay->id, 'type' => 'rental', 'kind' => 'full', 'method' => $b->payment_method, 'status' => 'paid', 'amount' => $subtotal, 'occurred_at' => $start->copy()->subHours(5)]);
            Transaction::create(['code' => 'TRX-'.$d.'-'.$seq[$d].'D', 'booking_id' => $b->id, 'payment_id' => $pay->id, 'type' => 'deposit_in', 'kind' => 'deposit_in', 'method' => $b->payment_method, 'status' => 'paid', 'amount' => $deposit, 'occurred_at' => $start->copy()->subHours(5)]);
            $deducted = min($penalty, $deposit);
            if ($deducted) Transaction::create(['code' => 'TRX-'.$d.'-'.$seq[$d].'P', 'booking_id' => $b->id, 'type' => 'deposit_deduction', 'kind' => 'deposit_deduction', 'status' => 'paid', 'amount' => $deducted, 'note' => 'Denda keterlambatan', 'occurred_at' => $end]);
            Transaction::create(['code' => 'TRX-'.$d.'-'.$seq[$d].'F', 'booking_id' => $b->id, 'type' => 'deposit_refund', 'kind' => 'deposit_refund', 'status' => 'refunded', 'amount' => $deposit - $deducted, 'occurred_at' => $end->copy()->addHours(1)]);
            Deposit::create(['booking_id' => $b->id, 'amount' => $deposit, 'received' => $deposit, 'deducted' => $deducted, 'refunded' => $deposit - $deducted, 'status' => $deducted ? 'partial' : 'refunded']);
            if ($late) RentalReturn::create(['booking_id' => $b->id, 'returned_at' => $end->copy()->addMinutes($late), 'late_minutes' => $late, 'penalty' => $penalty]);
            $b->histories()->create(['from_status' => 'rented', 'to_status' => 'completed', 'note' => 'Data contoh', 'created_at' => $end]);
            $b->forceFill(['created_at' => $start->copy()->subDay(), 'updated_at' => $end])->saveQuietly();
        }
    }
}
