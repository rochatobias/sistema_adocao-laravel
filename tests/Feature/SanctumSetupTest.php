<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SanctumSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanctum_authenticates_a_bearer_token(): void
    {
        Route::get('/api/teste-sanctum', fn (Request $request) => response()->json([
            'id' => $request->user()->id,
        ]))->middleware('auth:sanctum');

        $user = User::factory()->create();
        $token = $user->createToken('teste')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/teste-sanctum')
            ->assertOk()
            ->assertExactJson(['id' => $user->id]);
    }
}
