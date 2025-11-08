<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;

use App\Services\Auth\AuthService;
use App\Traits\ApiResponse;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    use ApiResponse;
    protected $authService;
    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(Request $request): JsonResponse
    {
        try {
            $data = $this->authService->register($request->all());
            return $this->apiSuccess($data, 'User registered successfully');
        } catch (ValidationException $e) {

            return $this->apiError($e->errors(), 'Validation failed');
        } catch (\Exception $e) {
            return $this->apiError(null, $e->getMessage());
        }
    }

    public function login(Request $request): JsonResponse
    {
        try {
            $data = $this->authService->login($request->only('email', 'password'));

            return $this->apiSuccess($data, 'Login successful');
        } catch (ValidationException $e) {
            return $this->apiError($e->errors(), 'Validation failed');
        } catch (\Exception $e) {
            return $this->apiError(null, $e->getMessage());
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $this->authService->logout($request->user());
            return $this->apiSuccess(null, 'Successfully logged out');
        } catch (\Exception $e) {
            return $this->apiError(null, $e->getMessage());
        }
    }

    public function refresh(Request $request): JsonResponse
    {
        try {
            $data = $this->authService->refresh($request->user());

            return $this->apiSuccess($data, 'Token refreshed successfully');
        } catch (\Exception $e) {
            return $this->apiError(null, $e->getMessage());
        }
    }

    public function userProfile(Request $request): JsonResponse
    {
        return $this->apiSuccess(
            new UserResource($request->user()),
            'User data retrieved'
        );
    }
}
