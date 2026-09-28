<?php

declare(strict_types=1);

namespace App\Controller\Manager;

use App\Dto\CategoryInputDto;
use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[OA\Tag(name: 'Manager – Categories')]
#[Route('/categories')]
class CategoryManagementController extends AbstractController
{
    #[OA\Post(
        path: '/api/manager/categories',
        summary: 'Create a category',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 100),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Category created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    #[Route('', name: 'manager_category_create', methods: ['POST'])]
    public function create(
        Request $request,
        ValidatorInterface $validator,
        EntityManagerInterface $em,
    ): JsonResponse {
        $dto = $this->hydrateDto($request->toArray());

        $errors = $validator->validate($dto);
        if (\count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $category = new Category();
        $category->setName((string) $dto->name);

        try {
            $em->persist($category);
            $em->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->json(['errors' => ['name' => 'Category name is already in use.']], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json(['id' => $category->getId(), 'name' => $category->getName()], JsonResponse::HTTP_CREATED);
    }

    #[OA\Put(
        path: '/api/manager/categories/{id}',
        summary: 'Update a category',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Updated category'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
            new OA\Response(response: 404, description: 'Category not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    #[Route('/{id}', name: 'manager_category_update', methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        ValidatorInterface $validator,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $em,
    ): JsonResponse {
        $category = $categoryRepository->find($id);

        if ($category === null) {
            throw new NotFoundHttpException('Category not found.');
        }

        $dto = $this->hydrateDto($request->toArray());

        $errors = $validator->validate($dto);
        if (\count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $category->setName((string) $dto->name);

        try {
            $em->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->json(['errors' => ['name' => 'Category name is already in use.']], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json(['id' => $category->getId(), 'name' => $category->getName()]);
    }

    #[OA\Delete(
        path: '/api/manager/categories/{id}',
        summary: 'Delete a category (join rows only; equipment is preserved)',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
            new OA\Response(response: 404, description: 'Category not found'),
        ]
    )]
    #[Route('/{id}', name: 'manager_category_delete', methods: ['DELETE'])]
    public function delete(
        int $id,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $em,
    ): JsonResponse {
        $category = $categoryRepository->find($id);

        if ($category === null) {
            throw new NotFoundHttpException('Category not found.');
        }

        $em->remove($category);
        $em->flush();

        return $this->json(null, JsonResponse::HTTP_NO_CONTENT);
    }

    /** @param array<mixed> $data */
    private function hydrateDto(array $data): CategoryInputDto
    {
        $dto       = new CategoryInputDto();
        $dto->name = isset($data['name']) && \is_string($data['name']) ? $data['name'] : null;

        return $dto;
    }

    /**
     * @param ConstraintViolationListInterface<\Symfony\Component\Validator\ConstraintViolationInterface> $errors
     */
    private function validationErrorResponse(ConstraintViolationListInterface $errors): JsonResponse
    {
        $result = [];
        foreach ($errors as $error) {
            $field          = ltrim($error->getPropertyPath(), '.');
            $result[$field] = $error->getMessage();
        }

        return $this->json(['errors' => $result], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }
}
