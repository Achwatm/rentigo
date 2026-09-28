<?php

declare(strict_types=1);

namespace App\Controller\User;

use App\Entity\User;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Me')]
class MeController extends AbstractController
{
    #[OA\Get(
        path: '/api/me',
        summary: 'Get current authenticated user profile',
        responses: [
            new OA\Response(response: 200, description: 'User profile'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    #[Route('/me', name: 'api_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();
        assert($user instanceof User);

        return $this->json([
            'id'    => $user->getId(),
            'email' => $user->getEmail(),
            'role'  => $user->getRole()->value,
        ]);
    }
}
