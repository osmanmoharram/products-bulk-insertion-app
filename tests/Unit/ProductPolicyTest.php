<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Product;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_own_product()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['user_id' => $user->id]);
        
        $this->assertTrue($user->can('view', $product));
    }

    public function test_user_cannot_view_others_product()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = Product::factory()->create(['user_id' => $otherUser->id]);
        
        $this->assertFalse($user->can('view', $product));
    }

    public function test_user_can_update_own_product()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['user_id' => $user->id]);
        
        $this->assertTrue($user->can('update', $product));
    }

    public function test_user_cannot_update_others_product()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = Product::factory()->create(['user_id' => $otherUser->id]);
        
        $this->assertFalse($user->can('update', $product));
    }

    public function test_user_can_delete_own_product()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['user_id' => $user->id]);
        
        $this->assertTrue($user->can('delete', $product));
    }

    public function test_user_cannot_delete_others_product()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = Product::factory()->create(['user_id' => $otherUser->id]);
        
        $this->assertFalse($user->can('delete', $product));
    }
}