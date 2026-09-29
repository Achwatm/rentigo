<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\User;
use App\Enum\UserRole;
use App\Exception\DuplicateEmailException;
use App\Exception\InvalidUserDataException;
use App\Repository\UserRepository;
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

    #[OA\Get(
        path: '/api/admin/managers',
        summary: 'List all managers (paginated)',
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated manager list'),
            new OA\Response(response: 400, description: 'Invalid page or limit'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
        ]
    )]
    #[Route('/managers', name: 'admin_list_managers', methods: ['GET'])]
    public function listManagers(Request $request, UserRepository $userRepository): JsonResponse
    {
        $page  = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 20);

        if ($page < 1 || $limit < 1 || $limit > 100) {
            return $this->json(['error' => 'Invalid page or limit. Page must be ≥ 1 and limit must be between 1 and 100.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $paginator = $userRepository->findPaginatedByRole(UserRole::MANAGER, $page, $limit);

        return $this->json([
            'items' => array_map(
                static fn(User $m): array => ['id' => $m->getId(), 'email' => $m->getEmail(), 'name' => $m->getName()],
                iterator_to_array($paginator, false),
            ),
            'total' => \count($paginator),
            'page'  => $page,
            'limit' => $limit,
        ]);
    }
}
