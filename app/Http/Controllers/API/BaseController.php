<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class BaseController extends Controller
{
    /**
     * Return a successful API response.
     */
    protected function sendResponse(
        mixed $result,
        string $message = 'Request completed successfully.',
        int $code = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $result,
        ], $code);
    }

    /**
     * Return an API error response.
     */
    protected function sendError(
        string $message,
        mixed $errors = null,
        int $code = 400
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Return a created-resource response.
     */
    protected function sendCreated(
        mixed $result,
        string $message = 'Resource created successfully.'
    ): JsonResponse {
        return $this->sendResponse($result, $message, 201);
    }

    /**
     * Return a validation error response.
     */
    protected function sendValidationError(
        mixed $errors,
        string $message = 'Validation failed.'
    ): JsonResponse {
        return $this->sendError($message, $errors, 422);
    }

    /**
     * Return an unauthorized response.
     */
    protected function sendUnauthorized(
        string $message = 'You are not authorized to perform this action.'
    ): JsonResponse {
        return $this->sendError($message, null, 401);
    }

    /**
     * Return a forbidden response.
     */
    protected function sendForbidden(
        string $message = 'Access denied.'
    ): JsonResponse {
        return $this->sendError($message, null, 403);
    }

    /**
     * Return a not-found response.
     */
    protected function sendNotFound(
        string $message = 'Resource not found.'
    ): JsonResponse {
        return $this->sendError($message, null, 404);
    }

    /**
     * Return a successful delete response.
     */
    protected function sendDeleted(
        string $message = 'Resource deleted successfully.'
    ): JsonResponse {
        return $this->sendResponse(null, $message, 200);
    }
}