<?php

declare(strict_types=1);

namespace App\Controller\Employee;

use App\Entity\User;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Employee')]
class EmployeeController extends AbstractController
{
    #[OA\Get(
        path: '/api/employee/me',
        summary: 'Get current employee profile including supervisor',
        responses: [
            new OA\Response(response: 200, description: 'Employee profile with supervisorId'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
        ]
    )]
    #[Route('/me', name: 'employee_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();
        assert($user instanceof User);

        return $this->json([
            'id'           => $user->getId(),
            'email'        => $user->getEmail(),
            'role'         => $user->getRole()->value,
            'supervisorId' => $user->getSupervisor()?->getId(),
        ]);
    }
}
