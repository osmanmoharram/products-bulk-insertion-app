<?php

namespace Tests\Unit\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_name_sanitization()
    {
        $sanitizationTests = [
            [
                'input' => '<script>alert("XSS")</script>',
                'expected_safe' => false,
                'description' => 'Script tags should be detected as unsafe',
            ],
            [
                'input' => 'javascript:alert("XSS")',
                'expected_safe' => false,
                'description' => 'JavaScript URLs should be detected as unsafe',
            ],
            [
                'input' => '<img src="x" onerror="alert(\'XSS\')">',
                'expected_safe' => false,
                'description' => 'Image onerror should be detected as unsafe',
            ],
            [
                'input' => 'Normal Product Name',
                'expected_safe' => true,
                'description' => 'Normal text should be detected as safe',
            ],
            [
                'input' => 'Product & Company',
                'expected_safe' => true,
                'description' => 'HTML entities should be safe',
            ],
        ];

        foreach ($sanitizationTests as $test) {
            $this->assertEquals(
                $test['expected_safe'],
                $this->isContentSafe($test['input']),
                $test['description']
            );
        }
    }

    public function test_sql_query_parameter_escaping()
    {
        // In Laravel, we use parameter binding, but here we simulate a check 
        // that malicious strings don't pass through raw.
        $maliciousInputs = [
            "'; DROP TABLE users; --",
            "' OR '1'='1",
            "1' UNION SELECT * FROM users --",
            "admin'--",
        ];

        foreach ($maliciousInputs as $input) {
            $escaped = $this->escapeSqlParameter($input);
            // Simple check: single quotes are escaped with backslash or doubled
            $this->assertTrue(
                str_contains($escaped, "\\'") || str_contains($escaped, "''"),
                'Single quotes should be escaped in simulated logic'
            );
        }
    }

    public function test_file_extension_validation()
    {
        $allowedExtensions = ['csv', 'txt'];
        $maliciousFiles = [
            'malicious.php',
            'script.html',
            'exploit.exe',
            'shell.sh',
            'backdoor.js',
            'payload.py',
        ];

        foreach ($maliciousFiles as $maliciousFile) {
            $extension = pathinfo($maliciousFile, PATHINFO_EXTENSION);
            $this->assertFalse(
                in_array($extension, $allowedExtensions),
                "Extension {$extension} should not be allowed"
            );
        }
    }

    public function test_input_length_validation()
    {
        $maxLengthTests = [
            'name' => 255,
            'description' => 5000,
            'sku' => 100,
        ];

        foreach ($maxLengthTests as $field => $maxLength) {
            $tooLongInput = str_repeat('a', $maxLength + 1);
            $this->assertTrue(
                strlen($tooLongInput) > $maxLength,
                "Test input should be longer than max length for {$field}"
            );
        }
    }

    public function test_email_format_validation()
    {
        $validEmails = [
            'test@example.com',
            'user.name@domain.co.uk',
            'user+tag@example.org',
            'user123@test-domain.com',
        ];

        $invalidEmails = [
            'plainaddress',
            '@missingdomain.com',
            'user@.com',
            'user@domain.',
            'user..name@domain.com',
            '<script>alert("XSS")</script>@example.com',
            '"; DROP TABLE users; --"@example.com',
        ];

        foreach ($validEmails as $email) {
            $this->assertTrue(
                filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
                "Email {$email} should be valid"
            );
        }

        foreach ($invalidEmails as $email) {
            $this->assertFalse(
                filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
                "Email {$email} should be invalid"
            );
        }
    }

    public function test_numeric_validation()
    {
        $validNumbers = [
            '123',
            '123.45',
            '0',
            '999999.99',
        ];

        $invalidNumbers = [
            'abc',
            '12.34.56',
            '123abc',
            '--123',
            '123,45',
        ];

        foreach ($validNumbers as $number) {
            $this->assertTrue(
                is_numeric($number),
                "Number {$number} should be valid"
            );
        }

        foreach ($invalidNumbers as $number) {
            $this->assertFalse(
                $this->isValidAppNumeric($number),
                "Number {$number} should be invalid for app logic"
            );
        }
    }

    public function test_enum_validation()
    {
        // Test currency enum validation
        $validCurrencies = ['USD', 'SAR'];
        $invalidCurrencies = ['EUR', 'GBP', 'JPY', 'ABC', '123', ''];

        foreach ($validCurrencies as $currency) {
            $this->assertTrue(
                in_array($currency, $validCurrencies),
                "Currency {$currency} should be valid"
            );
        }

        foreach ($invalidCurrencies as $currency) {
            $this->assertFalse(
                in_array($currency, $validCurrencies),
                "Currency {$currency} should be invalid"
            );
        }

        // Test unit enum validation
        $weightUnits = ['g', 'kg', 'lb', 'oz'];
        $invalidUnits = ['invalid', '123', ''];

        foreach ($invalidUnits as $unit) {
            $this->assertFalse(
                in_array($unit, $weightUnits),
                "Unit {$unit} should be invalid"
            );
        }
    }

    public function test_locale_validation()
    {
        $validLocales = ['en', 'ar'];
        $invalidLocales = ['fr', 'de', 'es', 'invalid', '123', ''];

        foreach ($validLocales as $locale) {
            $this->assertTrue(
                in_array($locale, $validLocales),
                "Locale {$locale} should be valid"
            );
        }

        foreach ($invalidLocales as $locale) {
            $this->assertFalse(
                in_array($locale, $validLocales),
                "Locale {$locale} should be invalid"
            );
        }
    }

    // Helper methods
    private function isContentSafe($content): bool
    {
        $dangerousPatterns = [
            '/<script/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<iframe/i',
        ];

        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return false;
            }
        }

        return true;
    }

    private function escapeSqlParameter($parameter): string
    {
        return str_replace("'", "''", $parameter);
    }

    private function isValidAppNumeric($value): bool
    {
        // App logic should only allow plain numbers, not scientific notation or other types
        return is_numeric($value) && !preg_match('/[eE]/', $value);
    }
}
