<?php

namespace App\Http\Controllers;

use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class UserController extends BaseController
{
    public function __construct(
        private readonly UserService $userService
    ) {}
    
    public function index(): JsonResponse
    {
        $users = $this->userService->getAll();

        return $this->successResponse(
            data: $users,
            message: 'Users retrieved successfully'
        );
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->userService->show($id);

        if (!$user) {
            return $this->errorResponse(
                message: 'User not found',
                statusCode: Response::HTTP_NOT_FOUND
            );
        }

        return $this->successResponse(
            data: $user,
            message: 'User retrieved successfully'
        );
    }

}
