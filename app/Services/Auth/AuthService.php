<?php

namespace App\Services\Auth;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Exception;

class AuthService
{
    /**
     * Mendaftarkan user baru.
     *
     * @param array $data Data dari request
     * @return array Data token dan user
     * @throws ValidationException|\Exception
     */
    public function register(array $data): array
    {
        $validator = Validator::make($data, [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'password_confirmation' => 'required|string|min:6|same:password',

        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = $user->createToken('auth_token_for_' . $user->name)->plainTextToken;

        return [
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ];
    }

    /**
     * Melakukan login user.
     *
     * @param array $credentials Data email dan password
     * @return array Data token dan user
     * @throws ValidationException|Exception
     */
    public function login(array $credentials): array
    {
        $validator = Validator::make($credentials, [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        if (!Auth::attempt($credentials)) {
            throw new Exception('Invalid login details');
        }
        $user = User::where('email', $credentials['email'])->firstOrFail();

        $user->tokens()->delete();
        $token = $user->createToken('auth_token_for_' . $user->name)->plainTextToken;

        return [
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ];
    }

    /**
     * Melakukan logout user.
     *
     * @param User $user Objek user yang terotentikasi
     * @return void
     */
    public function logout(User $user): void
    {
        $user->tokens()->delete();
    }

    /**
     * Refresh token.
     *
     * @param User $user Objek user yang terotentikasi
     * @return array Data token baru
     */
    public function refresh(User $user): array
    {

        $user->tokens()->delete();
        $token = $user->createToken('refreshed_auth_token_for_' . $user->name)->plainTextToken;

        return [
            'access_token' => $token,
            'token_type' => 'Bearer',
        ];
    }
}
