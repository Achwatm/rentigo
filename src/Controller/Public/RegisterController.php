<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Enum\UserRole;
use App\Exception\DuplicateEmailException;
use App\Exception\InvalidUserDataException;
use App\Service\UserCreationService;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Auth')]
class RegisterController extends AbstractController
{
    #[OA\Post(
        path: '/api/register',
        summary: 'Register a new user account',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 100, example: 'Jan Kowalski'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'user@example.com'),
                    new OA\Property(property: 'password', type: 'string', minLength: 6, example: 'secret123'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'User created successfully'),
            new OA\Response(response: 409, description: 'Email already registered'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    #[Security(name: null)]
    #[Route('/register', name: 'api_register', methods: ['POST'])]
    public function register(Request $request, UserCreationService $userCreationService): JsonResponse
    {
        /** @var array<mixed> $data */
        $data = $request->toArray();

        $email    = isset($data['email']) && \is_string($data['email']) ? $data['email'] : '';
        $password = isset($data['password']) && \is_string($data['password']) ? $data['password'] : '';
        $name     = isset($data['name']) && \is_string($data['name']) ? $data['name'] : null;

        if ($email === '' || $password === '') {
            return $this->json(['error' => 'Email and password are required.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $user = $userCreationService->create($email, $password, UserRole::USER, name: $name);
        } catch (InvalidUserDataException $e) {
            return $this->json(['error' => $e->getMessage()], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        } catch (DuplicateEmailException $e) {
            return $this->json(['error' => $e->getMessage()], JsonResponse::HTTP_CONFLICT);
        }

        return $this->json([
            'id'    => $user->getId(),
            'name'  => $user->getName(),
            'email' => $user->getEmail(),
            'role'  => $user->getRole()->value,
        ], JsonResponse::HTTP_CREATED);
    }
}
