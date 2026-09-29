<?php

declare(strict_types=1);

namespace App\Controller\Employee;

use App\Entity\User;
use App\Enum\UserRole;
use App\Repository\UserRepository;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Employee – Users')]
class UserListController extends AbstractController
{
    #[OA\Get(
        path: '/api/employee/users',
        summary: 'List all users with ROLE_USER (paginated)',
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated user list'),
            new OA\Response(response: 400, description: 'Invalid page or limit'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
        ]
    )]
    #[Route('/users', name: 'employee_list_users', methods: ['GET'])]
    public function listUsers(Request $request, UserRepository $userRepository): JsonResponse
    {
        $page  = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 20);

        if ($page < 1 || $limit < 1 || $limit > 100) {
            return $this->json(['error' => 'Invalid page or limit. Page must be ≥ 1 and limit must be between 1 and 100.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $paginator = $userRepository->findPaginatedByRole(UserRole::USER, $page, $limit);

        return $this->json([
            'items' => array_map(
                static fn(User $u): array => ['id' => $u->getId(), 'email' => $u->getEmail(), 'name' => $u->getName()],
                iterator_to_array($paginator, false),
            ),
            'total' => \count($paginator),
            'page'  => $page,
            'limit' => $limit,
        ]);
    }
}
