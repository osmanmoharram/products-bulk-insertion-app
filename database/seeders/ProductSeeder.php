<?php

namespace Database\Seeders;

use App\Enums\Currency;
use App\Enums\ProductStatus;
use App\Enums\Unit;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Disable query log for performance
        DB::disableQueryLog();

        // Get or create a user for the products
        $user = User::firstOrCreate(
            ['email' => 'seeder@example.com'],
            [
                'name' => 'Seeder User',
                'password' => bcrypt('password'),
                'slug' => 'seeder-user',
                'products_count' => 0,
            ]
        );

        // Sample data arrays
        $arabicNames = [
            'منتج', 'جهاز', 'أداة', 'آلة', 'معدات', 'برنامج', 'خدمة', 'نظام', 'حل', 'تطبيق',
            'هاتف', 'كمبيوتر', 'تابلت', 'ساعة', 'سماعات', 'كاميرا', 'طابعة', 'شاشة', 'لوحة مفاتيح', 'فأرة',
            'سيارة', 'دراجة', 'دراجة نارية', 'حافلة', 'قطار', 'طائرة', 'سفينة', 'قارب', 'مروحية', 'صاروخ',
            'كتاب', 'قلم', 'دفتر', 'ورق', 'ممحاة', 'مسطرة', 'مقص', 'غراء', 'ملصق', 'حقيبة',
            'ملابس', 'حذاء', 'قبعة', 'نظارات', 'ساعة يد', 'خاتم', 'عقد', 'أسورة', 'حزام', 'محفظة',
            'طعام', 'شراب', 'فاكهة', 'خضروات', 'لحم', 'دجاج', 'سمك', 'خبز', 'حليب', 'جبن',
        ];

        $englishNames = [
            'Product', 'Device', 'Tool', 'Machine', 'Equipment', 'Software', 'Service', 'System', 'Solution', 'Application',
            'Phone', 'Computer', 'Tablet', 'Watch', 'Headphones', 'Camera', 'Printer', 'Monitor', 'Keyboard', 'Mouse',
            'Car', 'Bicycle', 'Motorcycle', 'Bus', 'Train', 'Airplane', 'Ship', 'Boat', 'Helicopter', 'Rocket',
            'Book', 'Pen', 'Notebook', 'Paper', 'Eraser', 'Ruler', 'Scissors', 'Glue', 'Sticker', 'Bag',
            'Clothes', 'Shoes', 'Hat', 'Glasses', 'Wristwatch', 'Ring', 'Necklace', 'Bracelet', 'Belt', 'Wallet',
            'Food', 'Drink', 'Fruit', 'Vegetables', 'Meat', 'Chicken', 'Fish', 'Bread', 'Milk', 'Cheese',
        ];

        $arabicDescriptions = [
            'منتج عالي الجودة مصمم لتلبية احتياجاتك اليومية',
            'حل مبتكر يسهل حياتك ويزيد من إنتاجيتك',
            'أداة احترافية مصممة للمستخدمين المتقدمين',
            'منتج اقتصادي مع ضمان الجودة والأداء',
            'تقنية متطورة تجمع بين الأناقة والوظائف',
            'حل مثالي للمنزل والمكتب',
            'منتج متعدد الاستخدامات يناسب مختلف الأعمار',
            'تصميم عصري يواكب أحدث الموضات',
            'جودة استثنائية بأسعار تنافسية',
            'منتج صديق للبيئة ومستدام',
        ];

        $englishDescriptions = [
            'High-quality product designed to meet your daily needs',
            'Innovative solution that makes your life easier and more productive',
            'Professional tool designed for advanced users',
            'Economical product with guaranteed quality and performance',
            'Advanced technology combining style and functionality',
            'Perfect solution for home and office',
            'Versatile product suitable for all ages',
            'Modern design keeping up with the latest trends',
            'Exceptional quality at competitive prices',
            'Eco-friendly and sustainable product',
        ];

        $currencies = Currency::cases();
        $weightUnits = Unit::forWeight();
        $dimensionsUnits = Unit::forDimensions();
        $statuses = ProductStatus::cases();

        echo "Starting to create 10,000 products...\n";

        // Create products in batches for better performance
        $batchSize = 500;
        $totalProducts = 10000;
        $createdProducts = 0;

        for ($batch = 0; $batch < $totalProducts / $batchSize; $batch++) {
            $products = [];
            $translations = [];
            $prices = [];

            for ($i = 0; $i < $batchSize; $i++) {
                $productIndex = $batch * $batchSize + $i;

                // Generate product data
                $sku = 'PROD-'.str_pad($productIndex + 1, 6, '0', STR_PAD_LEFT);
                $arabicName = $arabicNames[array_rand($arabicNames)].' '.($productIndex + 1);
                $englishName = $englishNames[array_rand($englishNames)].' '.($productIndex + 1);
                $arabicDescription = $arabicDescriptions[array_rand($arabicDescriptions)];
                $englishDescription = $englishDescriptions[array_rand($englishDescriptions)];

                $weight = rand(10, 5000);
                $length = rand(1, 200);
                $height = rand(1, 200);
                $price = rand(10, 10000) + (rand(0, 99) / 100);
                $taxRate = rand(0, 25);
                $currency = $currencies[array_rand($currencies)];
                $weightUnit = $weightUnits[array_rand($weightUnits)];
                $dimensionsUnit = $dimensionsUnits[array_rand($dimensionsUnits)];
                $status = $statuses[array_rand($statuses)];

                // Create product
                $products[] = [
                    'user_id' => $user->id,
                    'sku' => $sku,
                    'weight' => $weight,
                    'length' => $length,
                    'height' => $height,
                    'dimensions_unit' => $dimensionsUnit,
                    'weight_unit' => $weightUnit,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // Get the product ID (we'll use the index + 1 for simplicity)
                $productId = $productIndex + 1;

                // Create Arabic translation
                $translations[] = [
                    'product_id' => $productId,
                    'locale' => 'ar',
                    'name' => $arabicName,
                    'description' => $arabicDescription,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // Create English translation
                $translations[] = [
                    'product_id' => $productId,
                    'locale' => 'en',
                    'name' => $englishName,
                    'description' => $englishDescription,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // Create price
                $prices[] = [
                    'product_id' => $productId,
                    'price' => $price,
                    'tax_rate' => $taxRate,
                    'currency' => $currency->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Insert batch data
            DB::table('products')->insert($products);
            DB::table('product_translations')->insert($translations);
            DB::table('product_prices')->insert($prices);

            $createdProducts += $batchSize;
            echo "Created {$createdProducts} products...\n";
        }

        // Update user's products count
        $user->update(['products_count' => $totalProducts]);

        echo "Successfully created {$totalProducts} products with translations and prices!\n";
    }
}
