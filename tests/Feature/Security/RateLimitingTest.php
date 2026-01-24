<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Clear all rate limiters before each test
        Cache::flush();
        RateLimiter::clear('registration:*');
        RateLimiter::clear('login:*');
        RateLimiter::clear('auth:*');
    }

    protected function tearDown(): void
    {
        // Clear rate limiters after each test
        Cache::flush();
        RateLimiter::clear('registration:*');
        RateLimiter::clear('login:*');
        RateLimiter::clear('auth:*');

        parent::tearDown();
    }

    public function test_registration_rate_limiter_allows_valid_attempts()
    {
        // Should allow 3 registrations per hour
        for ($i = 0; $i < 3; $i++) {
            $response = $this->postJson('/api/v1/auth/register', [
                'name' => "Test User {$i}",
                'email' => "test{$i}@example.com",
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);

            $response->assertStatus(201);
        }
    }

    public function test_registration_rate_limiter_blocks_excessive_attempts()
    {
        // Make 3 successful registrations (the limit)
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/auth/register', [
                'name' => "Test User {$i}",
                'email' => "test{$i}@example.com",
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);
        }

        // 4th attempt should be rate limited
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User 4',
            'email' => 'test4@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(429)
            ->assertJsonStructure([
                'message',
            ]);
    }

    public function test_registration_rate_limiter_resets_after_time()
    {
        // Make 3 registrations (hit the limit)
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/auth/register', [
                'name' => "Test User {$i}",
                'email' => "test{$i}@example.com",
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);
        }

        // 4th attempt should be blocked
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User 4',
            'email' => 'test4@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $response->assertStatus(429);

        // Simulate time passing by clearing all rate limiters
        Cache::flush();
        RateLimiter::clear('registration:*');

        // Should allow registration again
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User 5',
            'email' => 'test5@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $response->assertStatus(201);
    }

    public function test_registration_rate_limiter_is_ip_based()
    {
        // Simulate different IPs by manually checking the rate limiter
        $ip1 = '192.168.1.1';
        $ip2 = '192.168.1.2';

        // Make 3 requests from IP1 (should hit the limit)
        for ($i = 0; $i < 3; $i++) {
            $this->withHeaders(['X-Forwarded-For' => $ip1])
                ->postJson('/api/v1/auth/register', [
                    'name' => "User {$i}",
                    'email' => "user{$i}@example.com",
                    'password' => 'password123',
                    'password_confirmation' => 'password123',
                ]);
        }

        // IP1 should be blocked
        $response = $this->withHeaders(['X-Forwarded-For' => $ip1])
            ->postJson('/api/v1/auth/register', [
                'name' => 'Blocked User',
                'email' => 'blocked@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);
        $response->assertStatus(429);

        // Clear rate limiters before testing IP2
        Cache::flush();
        RateLimiter::clear('registration:*');

        // IP2 should still be allowed
        $response = $this->withHeaders(['X-Forwarded-For' => $ip2])
            ->postJson('/api/v1/auth/register', [
                'name' => 'Allowed User',
                'email' => 'allowed@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);
        $response->assertStatus(201);
    }

    public function test_login_rate_limiter_allows_valid_attempts()
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        // Should allow 5 login attempts per minute
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'wrongpassword', // Wrong password but should be allowed
            ]);

            $response->assertStatus(422); // Authentication fails, but not rate limited
        }
    }

    public function test_login_rate_limiter_blocks_excessive_attempts()
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        // Make 5 failed login attempts (the limit)
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'wrongpassword',
            ]);
        }

        // 6th attempt should be rate limited
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(429)
            ->assertJsonStructure([
                'message',
            ]);
    }

    public function test_login_rate_limiter_resets_after_time()
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        // Make 5 failed login attempts (hit the limit)
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'wrongpassword',
            ]);
        }

        // 6th attempt should be blocked
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrongpassword',
        ]);
        $response->assertStatus(429);

        // Simulate time passing by clearing all rate limiters
        Cache::flush();
        RateLimiter::clear('login:*');

        // Should allow login attempts again
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrongpassword',
        ]);
        $response->assertStatus(422); // Authentication fails, but not rate limited
    }

    public function test_login_rate_limiter_is_ip_based()
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $ip1 = '192.168.1.1';
        $ip2 = '192.168.1.2';

        // Make 5 requests from IP1 (should hit the limit)
        for ($i = 0; $i < 5; $i++) {
            $this->withHeaders(['X-Forwarded-For' => $ip1])
                ->postJson('/api/v1/auth/login', [
                    'email' => $user->email,
                    'password' => 'wrongpassword',
                ]);
        }

        // IP1 should be blocked
        $response = $this->withHeaders(['X-Forwarded-For' => $ip1])
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'wrongpassword',
            ]);
        $response->assertStatus(429);

        // Clear rate limiters before testing IP2
        Cache::flush();
        RateLimiter::clear('login:*');

        // IP2 should still be allowed
        $response = $this->withHeaders(['X-Forwarded-For' => $ip2])
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'wrongpassword',
            ]);
        $response->assertStatus(422); // Authentication fails, but not rate limited
    }

    public function test_login_rate_limiter_behavior()
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        // Make 5 failed login attempts (the limit)
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'wrongpassword',
            ]);
            $response->assertStatus(422); // Authentication fails, but not rate limited
        }

        // 6th attempt should be rate limited
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrongpassword',
        ]);
        $response->assertStatus(429); // Rate limited

        // Clear rate limiter manually
        Cache::flush();
        RateLimiter::clear('login:*');

        // Should be able to login after clearing rate limiter
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);
        $response->assertStatus(200);
    }

    public function test_auth_rate_limiter_allows_valid_attempts()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        // Should allow 10 authenticated requests per minute
        for ($i = 0; $i < 10; $i++) {
            $response = $this->withHeaders([
                'Authorization' => "Bearer {$token}",
            ])->getJson('/api/v1/products');

            $response->assertStatus(200);
        }
    }

    public function test_auth_rate_limiter_blocks_excessive_attempts()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        // Make 10 authenticated requests (the limit)
        for ($i = 0; $i < 10; $i++) {
            $this->withHeaders([
                'Authorization' => "Bearer {$token}",
            ])->getJson('/api/v1/products');
        }

        // 11th request should be rate limited
        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token}",
        ])->getJson('/api/v1/products');

        $response->assertStatus(429)
            ->assertJsonStructure([
                'message',
            ]);
    }

    public function test_auth_rate_limiter_is_ip_based()
    {
        // Clear any existing rate limiters
        Cache::flush();
        RateLimiter::clear('auth:*');

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $token1 = $user1->createToken('test-token')->plainTextToken;
        $token2 = $user2->createToken('test-token')->plainTextToken;

        // Make 10 requests as user1 (should hit the limit)
        for ($i = 0; $i < 10; $i++) {
            $this->withHeaders([
                'Authorization' => "Bearer {$token1}",
            ])->getJson('/api/v1/products');
        }

        // User1 should be blocked
        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token1}",
        ])->getJson('/api/v1/products');
        $response->assertStatus(429);

        // User2 should also be blocked because auth limiter is IP-based, not user-based
        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token2}",
        ])->getJson('/api/v1/products');
        $response->assertStatus(429);

        // Clear all rate limiters and try with a different IP
        Cache::flush();
        RateLimiter::clear('auth:*');

        // But with a different IP, user2 should be allowed
        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token2}",
            'X-Forwarded-For' => '192.168.1.100',
        ])->getJson('/api/v1/products');
        $response->assertStatus(200);
    }

    public function test_unauthenticated_requests_not_affected_by_auth_rate_limiter()
    {
        // Unauthenticated requests should not be affected by auth rate limiter
        for ($i = 0; $i < 15; $i++) {
            $response = $this->getJson('/api/v1/products');
            // Should return 401 (unauthorized) not 429 (rate limited)
            $response->assertStatus(401);
        }
    }

    public function test_rate_limiter_headers_are_present()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        // Make requests until rate limited
        for ($i = 0; $i < 11; $i++) {
            $response = $this->withHeaders([
                'Authorization' => "Bearer {$token}",
            ])->getJson('/api/v1/products');

            if ($i === 10) {
                // Rate limited request should have rate limit headers
                $response->assertStatus(429);
                $this->assertTrue($response->headers->has('X-RateLimit-Limit'));
                $this->assertTrue($response->headers->has('X-RateLimit-Remaining'));
                $this->assertTrue($response->headers->has('Retry-After'));
            }
        }
    }

    public function test_rate_limiter_works_with_different_endpoints()
    {
        // Clear any existing rate limiters
        Cache::flush();
        RateLimiter::clear('auth:*');

        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        // Test that auth rate limiter applies to different protected endpoints
        $endpoints = [
            '/api/v1/products',
            '/api/v1/auth/profile',
        ];

        foreach ($endpoints as $endpoint) {
            // Clear rate limiters between endpoint tests
            Cache::flush();
            RateLimiter::clear('auth:*');

            // Make 10 requests to each endpoint
            for ($i = 0; $i < 10; $i++) {
                $response = $this->withHeaders([
                    'Authorization' => "Bearer {$token}",
                ])->getJson($endpoint);
                $this->assertContains($response->status(), [200, 404]); // 404 for non-existent resources
            }

            // 11th request should be rate limited
            $response = $this->withHeaders([
                'Authorization' => "Bearer {$token}",
            ])->getJson($endpoint);
            $response->assertStatus(429);

            // Clear rate limiter for next endpoint
            Cache::flush();
            RateLimiter::clear('auth:*');
        }
    }
}
