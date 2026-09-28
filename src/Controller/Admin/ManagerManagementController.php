<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Enum\UserRole;
use App\Exception\DuplicateEmailException;
use App\Exception\InvalidUserDataException;
use App\Service\UserCreationService;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Admin – Managers')]
class ManagerManagementController extends AbstractController
{
    #[OA\Post(
        path: '/api/admin/managers',
        summary: 'Create a new manager account',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'manager@example.com'),
                    new OA\Property(property: 'password', type: 'string', minLength: 6, example: 'secret123'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Manager created successfully'),
            new OA\Response(response: 403, description: 'Insufficient role'),
            new OA\Response(response: 409, description: 'Email already registered'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    #[Route('/managers', name: 'admin_create_manager', methods: ['POST'])]
    public function createManager(Request $request, UserCreationService $userCreationService): JsonResponse
    {
        /** @var array<mixed> $data */
        $data = $request->toArray();

        $email    = isset($data['email']) && \is_string($data['email']) ? $data['email'] : '';
        $password = isset($data['password']) && \is_string($data['password']) ? $data['password'] : '';

        if ($email === '' || $password === '') {
            return $this->json(['error' => 'Email and password are required.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $manager = $userCreationService->create($email, $password, UserRole::MANAGER);
        } catch (InvalidUserDataException $e) {
            return $this->json(['error' => $e->getMessage()], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        } catch (DuplicateEmailException $e) {
            return $this->json(['error' => $e->getMessage()], JsonResponse::HTTP_CONFLICT);
        }

        return $this->json([
            'id'    => $manager->getId(),
            'email' => $manager->getEmail(),
            'role'  => $manager->getRole()->value,
        ], JsonResponse::HTTP_CREATED);
    }
}
