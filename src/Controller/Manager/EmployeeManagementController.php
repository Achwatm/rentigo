<?php

declare(strict_types=1);

namespace App\Controller\Manager;

use App\Entity\User;
use App\Enum\UserRole;
use App\Exception\DuplicateEmailException;
use App\Exception\InvalidUserDataException;
use App\Repository\UserRepository;
use App\Security\Voter\EmployeeVoter;
use App\Service\UserCreationService;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Manager – Employees')]
class EmployeeManagementController extends AbstractController
{
    #[OA\Get(
        path: '/api/manager/employees',
        summary: 'List employees managed by the current manager',
        responses: [
            new OA\Response(response: 200, description: 'Array of employee objects'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
        ]
    )]
    #[Route('/employees', name: 'manager_list_employees', methods: ['GET'])]
    public function listEmployees(UserRepository $userRepository): JsonResponse
    {
        $manager = $this->getUser();
        assert($manager instanceof User);

        $employees = $userRepository->findBySupervisor($manager);

        return $this->json(array_map(
            static fn(User $e): array => ['id' => $e->getId(), 'email' => $e->getEmail()],
            $employees,
        ));
    }

    #[OA\Post(
        path: '/api/manager/employees',
        summary: 'Create a new employee under the current manager',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'employee@example.com'),
                    new OA\Property(property: 'password', type: 'string', minLength: 6, example: 'secret123'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Employee created'),
            new OA\Response(response: 409, description: 'Email already registered'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    #[Route('/employees', name: 'manager_create_employee', methods: ['POST'])]
    public function createEmployee(
        Request $request,
        UserCreationService $userCreationService,
    ): JsonResponse {
        $manager = $this->getUser();
        assert($manager instanceof User);

        /** @var array<mixed> $data */
        $data = $request->toArray();

        $email    = isset($data['email']) && \is_string($data['email']) ? $data['email'] : '';
        $password = isset($data['password']) && \is_string($data['password']) ? $data['password'] : '';

        if ($email === '' || $password === '') {
            return $this->json(['error' => 'Email and password are required.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $employee = $userCreationService->create($email, $password, UserRole::EMPLOYEE, $manager);
        } catch (InvalidUserDataException $e) {
            return $this->json(['error' => $e->getMessage()], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        } catch (DuplicateEmailException $e) {
            return $this->json(['error' => $e->getMessage()], JsonResponse::HTTP_CONFLICT);
        }

        return $this->json([
            'id'           => $employee->getId(),
            'email'        => $employee->getEmail(),
            'role'         => $employee->getRole()->value,
            'supervisorId' => $manager->getId(),
        ], JsonResponse::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/api/manager/employees/{id}',
        summary: 'Get a single employee by ID',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Employee data'),
            new OA\Response(response: 403, description: 'Access denied — not your employee'),
            new OA\Response(response: 404, description: 'Employee not found'),
        ]
    )]
    #[Route('/employees/{id}', name: 'manager_get_employee', methods: ['GET'])]
    public function getEmployee(int $id, UserRepository $userRepository): JsonResponse
    {
        $employee = $this->resolveEmployee($id, $userRepository);
        $this->denyAccessUnlessGranted(EmployeeVoter::VIEW, $employee);

        return $this->json([
            'id'    => $employee->getId(),
            'email' => $employee->getEmail(),
            'role'  => $employee->getRole()->value,
        ]);
    }

    #[OA\Patch(
        path: '/api/manager/employees/{id}',
        summary: 'Update employee email',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Updated employee data'),
            new OA\Response(response: 403, description: 'Access denied — not your employee'),
            new OA\Response(response: 404, description: 'Employee not found'),
            new OA\Response(response: 409, description: 'Email already registered'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    #[Route('/employees/{id}', name: 'manager_update_employee', methods: ['PATCH'])]
    public function updateEmployee(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepository,
    ): JsonResponse {
        $employee = $this->resolveEmployee($id, $userRepository);
        $this->denyAccessUnlessGranted(EmployeeVoter::EDIT, $employee);

        /** @var array<mixed> $data */
        $data = $request->toArray();

        if (isset($data['email']) && \is_string($data['email'])) {
            $email = $data['email'];

            if (!\filter_var($email, \FILTER_VALIDATE_EMAIL)) {
                return $this->json(['error' => 'Invalid email format.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }

            $existing = $userRepository->findOneBy(['email' => $email]);
            if ($existing !== null && $existing->getId() !== $employee->getId()) {
                return $this->json(['error' => 'Email already registered.'], JsonResponse::HTTP_CONFLICT);
            }

            $employee->setEmail($email);
        }

        $em->flush();

        return $this->json([
            'id'    => $employee->getId(),
            'email' => $employee->getEmail(),
            'role'  => $employee->getRole()->value,
        ]);
    }

    private function resolveEmployee(int $id, UserRepository $userRepository): User
    {
        $user = $userRepository->find($id);

        if ($user === null || $user->getRole() !== UserRole::EMPLOYEE) {
            throw new NotFoundHttpException('Employee not found.');
        }

        return $user;
    }
}
