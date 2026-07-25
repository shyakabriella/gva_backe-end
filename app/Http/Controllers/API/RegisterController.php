<?php

namespace App\Http\Controllers\API;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RegisterController extends BaseController
{
    /**
     * Create an admin or superadmin account.
     *
     * The first registered user automatically becomes superadmin.
     * After that, only an authenticated superadmin can create users.
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'phone' => [
                'required',
                'string',
                'max:30',
                'unique:users,phone',
            ],

            'role' => [
                'nullable',
                Rule::in([
                    User::ROLE_ADMIN,
                    User::ROLE_SUPER_ADMIN,
                ]),
            ],

            'password' => [
                'required',
                'string',
                'min:8',
            ],

            'c_password' => [
                'required',
                'same:password',
            ],
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                $validator->errors(),
                'Validation failed.'
            );
        }

        $usersExist = User::query()->exists();

        /*
         * When users already exist, only a logged-in superadmin
         * can create another dashboard user.
         */
        if ($usersExist) {
            $currentUser = $request->user();

            if (!$currentUser) {
                return $this->sendUnauthorized(
                    'You must be logged in to create a user.'
                );
            }

            if (!$currentUser->isSuperAdmin()) {
                return $this->sendForbidden(
                    'Only the superadmin can create dashboard users.'
                );
            }
        }

        /*
         * The first user is always the superadmin.
         * Other users are admin unless superadmin is explicitly selected.
         */
        $role = $usersExist
            ? $request->input('role', User::ROLE_ADMIN)
            : User::ROLE_SUPER_ADMIN;

        $user = User::create([
            'name' => $request->name,
            'email' => strtolower($request->email),
            'phone' => $request->phone,
            'role' => $role,
            'password' => $request->password,
        ]);

        $result = [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
            ],
        ];

        /*
         * Return a login token only when creating
         * the first superadmin account.
         */
        if (!$usersExist) {
            $result['token'] = $user
                ->createToken('dashboard-api')
                ->plainTextToken;
        }

        return $this->sendCreated(
            $result,
            $usersExist
                ? 'Dashboard user created successfully.'
                : 'Superadmin account created successfully.'
        );
    }

    /**
     * Login using email and password.
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => [
                'required',
                'email',
            ],

            'password' => [
                'required',
                'string',
            ],
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                $validator->errors(),
                'Validation failed.'
            );
        }

        $credentials = [
            'email' => strtolower($request->email),
            'password' => $request->password,
        ];

        if (!Auth::attempt($credentials)) {
            return $this->sendUnauthorized(
                'The email or password is incorrect.'
            );
        }

        /** @var User $user */
        $user = Auth::user();

        if (!$user->canAccessDashboard()) {
            Auth::logout();

            return $this->sendForbidden(
                'You are not allowed to access the dashboard.'
            );
        }

        $token = $user
            ->createToken('dashboard-api')
            ->plainTextToken;

        return $this->sendResponse([
            'token' => $token,
            'token_type' => 'Bearer',

            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
            ],
        ], 'User logged in successfully.');
    }

    /**
     * Logout the authenticated user.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()
            ->currentAccessToken()
            ?->delete();

        return $this->sendResponse(
            null,
            'User logged out successfully.'
        );
    }

    /**
     * Return the authenticated user's information.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->sendResponse([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
        ], 'User profile retrieved successfully.');
    }
}