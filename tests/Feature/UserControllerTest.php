<?php


use App\Models\User;
use Illuminate\Support\Facades\Hash;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseCount;

function getValidRegistrationData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ], $overrides);
}



it('can register a user successfully', function () {
    $userData = getValidRegistrationData();


    $response = postJson('/api/register', $userData);

    $response->assertOk();

    $response->assertJsonStructure([
        'success',
        'message',
        'data' => [
            'access_token',
            'token_type',
            'user' => [
                'id',
                'name',
                'email',
            ],
        ],
    ]);


    assertDatabaseHas('users', [
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);
});

it('fails registration with validation errors', function () {

    $userData = getValidRegistrationData(['password_confirmation' => 'wrongpassword']);

    $response = postJson('/api/register', $userData);

    $response->assertStatus(422);


    $response->assertJsonValidationErrors(['password']);
});


beforeEach(function () {

    $this->user = User::factory()->create([
        'name' => 'Existing User',
        'email' => 'login@example.com',
        'password' => Hash::make('password123'),
    ]);
});

it('can login a user successfully', function () {
    $credentials = [
        'email' => 'login@example.com',
        'password' => 'password123',
    ];

    $response = postJson('/api/login', $credentials);

    $response->assertOk();
    $response->assertJsonStructure([
        'data' => ['access_token', 'user']
    ]);

    // Pastikan token lama (jika ada) dihapus dan token baru dibuat
    // Di sini kita harapkan ada 1 token
    assertDatabaseCount('personal_access_tokens', 1);
});

it('fails login with invalid credentials', function () {
    $credentials = [
        'email' => 'login@example.com',
        'password' => 'wrongpassword',
    ];

    $response = postJson('/api/login', $credentials);

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Invalid login details',
    ]);
});



it('can get user profile when authenticated', function () {

    $response = actingAs($this->user, 'sanctum')->getJson('/api/user');

    $response->assertOk();
    $response->assertJson([
        'data' => [
            'email' => 'login@example.com',
        ],
    ]);
});

it('can logout a user', function () {

    $token = $this->user->createToken('test_token')->plainTextToken;
    expect($this->user->tokens()->count())->toBe(1);


    $response = actingAs($this->user, 'sanctum')->postJson('/api/logout');

    $response->assertOk();
    $response->assertJson(['message' => 'Successfully logged out']);


    expect($this->user->fresh()->tokens()->count())->toBe(0);
});

it('can refresh a token', function () {

    $this->user->createToken('old_token');
    expect($this->user->tokens()->count())->toBe(1);

    $response = actingAs($this->user, 'sanctum')->postJson('/api/refresh');

    $response->assertOk();
    $response->assertJsonStructure(['data' => ['access_token']]);


    $user = $this->user->fresh();
    expect($user->tokens()->count())->toBe(1);
    expect($user->tokens()->first()->name)->toContain('refreshed_auth_token');
});
