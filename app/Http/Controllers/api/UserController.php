<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    use ApiResponse;
    public function register(Request $request, AuthService $authService): JsonResponse
    {
        try {
            $data = $authService->register($request->all());
            return $this->apiSuccess($data, 'User registered successfully');
        } catch (ValidationException $e) {

            return $this->apiError($e->errors(), 'Validation failed');
        } catch (\Exception $e) {
            return $this->apiError(null, $e->getMessage());
        }
    }

    public function login(Request $request, AuthService $authService): JsonResponse
    {
        try {
            $data = $authService->login($request->only('email', 'password'));

            return $this->apiSuccess($data, 'Login successful');
        } catch (ValidationException $e) {
            return $this->apiError($e->errors(), 'Validation failed');
        } catch (\Exception $e) {
            return $this->apiError(null, $e->getMessage());
        }
    }

    public function logout(Request $request, AuthService $authService): JsonResponse
    {
        try {
            $authService->logout($request->user());

            return $this->apiSuccess(null, 'Successfully logged out');
        } catch (\Exception $e) {
            return $this->apiError(null, $e->getMessage());
        }
    }

    public function refresh(Request $request, AuthService $authService): JsonResponse
    {
        try {

            $data = $authService->refresh($request->user());

            return $this->apiSuccess($data, 'Token refreshed successfully');
        } catch (\Exception $e) {
            return $this->apiError(null, $e->getMessage());
        }
    }

    /**
     * Method ini sangat sederhana, tidak perlu service.
     * Cukup kembalikan data user dari request.
     */
    public function userProfile(Request $request): JsonResponse
    {
        return $this->apiSuccess($request->user(), 'User data retrieved');
    }
}
