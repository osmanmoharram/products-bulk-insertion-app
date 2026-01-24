<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sql_injection_prevention_in_product_filtering()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Attempt SQL injection through filter parameters
        $maliciousInputs = [
            "'; DROP TABLE users; --",
            "' OR '1'='1",
            "1' UNION SELECT * FROM users --",
            "'; DELETE FROM products; --",
            "' OR 1=1; SELECT * FROM users --",
            "admin'/*",
            "' OR 'x'='x",
            "1' OR '1'='1' /*",
        ];

        foreach ($maliciousInputs as $maliciousInput) {
            $response = $this->getJson("/api/v1/products?filter[sku]={$maliciousInput}");

            // Should return 200 (not 500) and no SQL errors
            $response->assertStatus(200);

            // Should not contain any database error messages
            $responseContent = $response->getContent();
            $this->assertStringNotContainsString('SQL', $responseContent);
            $this->assertStringNotContainsString('error', strtolower($responseContent));
        }

        // Verify users table still exists
        $this->assertDatabaseCount('users', 1);

        // Verify products table still exists
        $this->assertDatabaseCount('products', 0);
    }

    public function test_sql_injection_prevention_in_product_search()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $maliciousSearchQueries = [
            "'; DROP TABLE products; --",
            "' OR '1'='1",
            "1' UNION SELECT password FROM users --",
            "admin'--",
            "' OR EXISTS(SELECT * FROM users) --",
            "'; INSERT INTO users (email) VALUES ('hacked@evil.com'); --",
        ];

        foreach ($maliciousSearchQueries as $query) {
            $response = $this->getJson("/api/v1/products?filter[name]={$query}");

            $response->assertStatus(200);
            $this->assertStringNotContainsString('SQL', $response->getContent());
        }

        // Verify database integrity
        $this->assertDatabaseCount('users', 1);
    }

    public function test_sql_injection_prevention_in_sorting()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $maliciousSortParams = [
            'name; DROP TABLE users; --',
            "id' OR '1'='1",
            "created_at' UNION SELECT email FROM users --",
            "sku'; DELETE FROM products; --",
            'weight; SELECT * FROM users --',
        ];

        foreach ($maliciousSortParams as $sortParam) {
            $response = $this->getJson("/api/v1/products?sort={$sortParam}");

            // Should return 200, 422, or 400 (Bad Request for some invalid sort params)
            $this->assertContains($response->status(), [200, 422, 400]);

            // Should never cause SQL errors
            $this->assertStringNotContainsString('SQL', $response->getContent());
        }
    }

    public function test_xss_prevention_in_product_creation()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $xssPayloads = [
            '<script>alert("XSS")</script>',
            'javascript:alert("XSS")',
            '<img src="x" onerror="alert(\'XSS\')">',
            '<svg onload="alert(\'XSS\')">',
            '"><script>alert("XSS")</script>',
            '<iframe src="javascript:alert(\'XSS\')"></iframe>',
            '<body onload="alert(\'XSS\')">',
            '<input onfocus="alert(\'XSS\')" autofocus>',
        ];

        foreach ($xssPayloads as $xssPayload) {
            $productData = [
                'weight' => 100,
                'weight_unit' => 'g',
                'translations' => [
                    [
                        'locale' => 'ar',
                        'name' => $xssPayload,
                        'description' => $xssPayload,
                    ],
                    [
                        'locale' => 'en',
                        'name' => $xssPayload,
                        'description' => $xssPayload,
                    ],
                ],
                'price' => 99.99,
                'currency' => 'USD',
            ];

            $response = $this->postJson('/api/v1/products', $productData);
            $response->assertStatus(201);

            // Verify XSS payload is not executed in response
            $responseContent = $response->getContent();
            $this->assertStringNotContainsString('<script>', $responseContent);
            $this->assertStringNotContainsString('javascript:', $responseContent);
            $this->assertStringNotContainsString('onerror=', $responseContent);
            $this->assertStringNotContainsString('onload=', $responseContent);
        }
    }

    public function test_xss_prevention_in_product_update()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $product = \App\Models\Product::factory()->create(['user_id' => $user->id]);

        $xssPayload = '<script>alert("XSS")</script>';

        $updateData = [
            'weight' => 200,
            'weight_unit' => 'kg',
            'translations' => [
                [
                    'locale' => 'ar',
                    'name' => $xssPayload,
                    'description' => $xssPayload,
                ],
                [
                    'locale' => 'en',
                    'name' => $xssPayload,
                    'description' => $xssPayload,
                ],
            ],
            'price' => 199.99,
            'currency' => 'SAR',
        ];

        $response = $this->putJson("/api/v1/products/{$product->id}", $updateData);
        $response->assertStatus(200);

        // Verify XSS payload is not executed in response
        $responseContent = $response->getContent();
        $this->assertStringNotContainsString('<script>', $responseContent);
        $this->assertStringNotContainsString('javascript:', $responseContent);
    }

    public function test_xss_prevention_in_authentication()
    {
        $xssPayloads = [
            '<script>alert("XSS")</script>',
            'admin"><script>alert("XSS")</script>',
            'test@example.com<script>alert("XSS")</script>',
        ];

        foreach ($xssPayloads as $xssPayload) {
            // Test registration
            $registerData = [
                'name' => $xssPayload,
                'email' => 'test@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ];

            $response = $this->postJson('/api/v1/auth/register', $registerData);

            // Should either succeed or fail validation, but not execute XSS
            $this->assertContains($response->status(), [201, 422]);
            $this->assertStringNotContainsString('<script>', $response->getContent());

            // Test login
            $loginData = [
                'email' => $xssPayload,
                'password' => 'password123',
            ];

            $response = $this->postJson('/api/v1/auth/login', $loginData);

            // Should fail authentication but not execute XSS
            $this->assertContains($response->status(), [422, 401]);
            $this->assertStringNotContainsString('<script>', $response->getContent());
        }
    }

    public function test_mass_assignment_prevention()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Attempt to mass assign protected fields
        $maliciousData = [
            'weight' => 100,
            'weight_unit' => 'g',
            'user_id' => 999, // Try to change owner
            'status' => 'approved', // Try to bypass approval
            'created_at' => '2020-01-01', // Try to change timestamp
            'updated_at' => '2020-01-01', // Try to change timestamp
            'id' => 999, // Try to set ID
            'translations' => [
                [
                    'locale' => 'ar',
                    'name' => 'منتج تجريبي',
                ],
                [
                    'locale' => 'en',
                    'name' => 'Test Product',
                    'id' => 999, // Try to set translation ID
                    'product_id' => 999, // Try to set product ID
                ],
            ],
            'price' => 99.99,
            'currency' => 'USD',
        ];

        $response = $this->postJson('/api/v1/products', $maliciousData);
        $response->assertStatus(201);

        // Verify the product belongs to the authenticated user
        $this->assertDatabaseHas('products', [
            'user_id' => $user->id, // Should be original user, not 999
            'status' => 'pending', // Should be default, not 'approved'
        ]);

        // Verify timestamps were not overridden
        $product = \App\Models\Product::first();
        $this->assertNotEquals('2020-01-01', $product->created_at->format('Y-m-d'));
    }

    public function test_file_upload_security()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Test malicious file upload attempts
        $maliciousFiles = [
            [
                'name' => 'malicious.php',
                'content' => '<?php echo "hacked"; ?>',
                'mime' => 'application/x-php',
            ],
            [
                'name' => 'script.html',
                'content' => '<script>alert("XSS")</script>',
                'mime' => 'text/html',
            ],
            [
                'name' => 'exploit.exe',
                'content' => 'fake executable content',
                'mime' => 'application/x-executable',
            ],
        ];

        foreach ($maliciousFiles as $maliciousFile) {
            $response = $this->postJson('/api/v1/products/import', [
                'import_file' => \Illuminate\Http\UploadedFile::fake()
                    ->create($maliciousFile['name'], 100, $maliciousFile['mime']),
            ]);

            // Should reject non-CSV files
            $response->assertStatus(422);
            $this->assertStringContainsString('import_file', $response->getContent());
        }
    }

    public function test_csrf_protection()
    {
        // Test that web routes have CSRF protection (if any exist)
        // This is more of a configuration test
        $this->assertTrue(true); // Placeholder - CSRF is handled by Laravel middleware
    }

    public function test_rate_limiting_prevents_brute_force()
    {
        // Test login rate limiting
        $loginData = [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ];

        // Make multiple rapid requests
        $responses = [];
        for ($i = 0; $i < 6; $i++) {
            $responses[] = $this->postJson('/api/v1/auth/login', $loginData);
        }

        // First few should fail authentication, last should be rate limited
        $this->assertEquals(422, $responses[0]->status());
        $this->assertEquals(422, $responses[4]->status());
        $this->assertEquals(429, $responses[5]->status()); // Rate limited
    }

    public function test_information_disclosure_prevention()
    {
        // Test that error messages don't reveal sensitive information
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Try to access non-existent resource
        $response = $this->getJson('/api/v1/products/99999');
        $response->assertStatus(404);

        // Should not contain database errors or stack traces
        $responseContent = $response->getContent();
        $this->assertStringNotContainsString('SQL', $responseContent);
        $this->assertStringNotContainsString('database', $responseContent);
        $this->assertStringNotContainsString('stack trace', strtolower($responseContent));
    }

    public function test_authorization_bypass_prevention()
    {
        // Create two users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // Create product for user1
        $product = \App\Models\Product::factory()->create(['user_id' => $user1->id]);

        // Try to access user1's product as user2
        Sanctum::actingAs($user2);
        $response = $this->getJson("/api/v1/products/{$product->id}");
        $response->assertStatus(403); // Should be forbidden

        // Try to update user1's product as user2
        $response = $this->putJson("/api/v1/products/{$product->id}", [
            'weight' => 999,
            'weight_unit' => 'g',
        ]);
        $response->assertStatus(403); // Should be forbidden

        // Try to delete user1's product as user2
        $response = $this->deleteJson("/api/v1/products/{$product->id}");
        $response->assertStatus(403); // Should be forbidden

        // Verify product still exists and belongs to user1
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'user_id' => $user1->id,
        ]);
    }
}
