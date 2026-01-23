<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Enums\Currency;
use App\Enums\Unit;

function generateRandomString($length = 10) {
    return substr(str_shuffle(str_repeat($x='0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/strlen($x)) )), 1, $length);
}

function generateProductName($type) {
    $brands = ['iPhone', 'Samsung', 'Xiaomi', 'Huawei', 'Oppo', 'Vivo', 'OnePlus', 'Nokia', 'Sony', 'LG'];
    $models = ['Pro', 'Pro Max', 'Ultra', 'Plus', 'Lite', 'Mini', 'Standard', 'Premium', 'Elite', 'Advanced'];
    $numbers = ['11', '12', '13', '14', '15', '16', '17', '18', '19', '20'];
    
    $brand = $brands[array_rand($brands)];
    $model = $models[array_rand($models)];
    $number = $numbers[array_rand($numbers)];
    
    return "$brand $number $model";
}

function generateDescription($type, $length = 15) {
    $features = [
        'أحدث التقنيات', 'شاشة عالية الدقة', 'كاميرا احترافية', 'بطارية قوية', 'معالج سريع',
        'تصميم أنيق', 'ذاكرة كبيرة', 'مقاوم للماء', 'شحن سريع', 'نظام أحدث'
    ];
    
    $featuresEn = [
        'latest technology', 'high resolution screen', 'professional camera', 'strong battery', 'fast processor',
        'elegant design', 'large memory', 'water resistant', 'fast charging', 'latest system'
    ];
    
    $selected = $type === 'ar' ? $features : $featuresEn;
    $result = [];
    for ($i = 0; $i < 3; $i++) {
        $result[] = $selected[array_rand($selected)];
    }
    
    return implode(' و ', $result);
}

$file = fopen(__DIR__ . '/app/private/products/data.csv', 'w');

// Headers
fputcsv($file, [
    'sku',
    'name_ar',
    'name_en',
    'description_ar',
    'description_en',
    'price',
    'tax_rate',
    'currency',
    'length',
    'height',
    'weight',
    'dimensions_unit',
    'weight_unit'
]);

// Generate 100,000 rows
for ($i = 1; $i <= 100000; $i++) {
    $sku = 'PROD-' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
    $productName = generateProductName('en');
    $nameAr = $productName . ' ' . generateRandomString(5);
    $nameEn = $productName;
    $descriptionAr = generateDescription('ar') . ' ' . generateRandomString(8);
    $descriptionEn = generateDescription('en') . ' ' . generateRandomString(8);
    $price = round(mt_rand(100, 2000) + mt_rand() / mt_getrandmax(), 2);
    $taxRate = round(mt_rand(5, 25) + mt_rand() / mt_getrandmax(), 2);
    $currency = (mt_rand(0, 1) === 0) ? Currency::USD->value : Currency::SAR->value;
    $length = round(mt_rand(10, 200) + mt_rand() / mt_getrandmax(), 2);
    $height = round(mt_rand(50, 300) + mt_rand() / mt_getrandmax(), 2);
    $weight = round(mt_rand(100, 1000) + mt_rand() / mt_getrandmax(), 0);
    $dimensionsUnit = (mt_rand(0, 1) === 0) ? Unit::CM->value : Unit::INCH->value;
    $weightUnit = (mt_rand(0, 1) === 0) ? Unit::G->value : Unit::KG->value;

    fputcsv($file, [
        $sku,
        $nameAr,
        $nameEn,
        $descriptionAr,
        $descriptionEn,
        $price,
        $taxRate,
        $currency,
        $length,
        $height,
        $weight,
        $dimensionsUnit,
        $weightUnit
    ]);

    if ($i % 10000 === 0) {
        echo "Generated $i rows\n";
    }
}

fclose($file);

echo "CSV file generated at storage/app/private/products/data.csv\n";
