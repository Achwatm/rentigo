<?php

declare(strict_types=1);

namespace App\Controller\Employee;

use App\Controller\User\EquipmentController;
use App\Dto\EquipmentInputDto;
use App\Entity\Equipment;
use App\Repository\CategoryRepository;
use App\Repository\EquipmentRepository;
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

#[OA\Tag(name: 'Employee – Equipment Management')]
#[Route('/equipment')]
class EquipmentManagementController extends AbstractController
{
    #[OA\Post(
        path: '/api/employee/equipment',
        summary: 'Create a new equipment item',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'producer', 'productionDate', 'serialNumber'],
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'producer', type: 'string'),
                    new OA\Property(property: 'productionDate', type: 'string', format: 'date', example: '2023-01-15'),
                    new OA\Property(property: 'serialNumber', type: 'string'),
                    new OA\Property(property: 'active', type: 'boolean', default: true),
                    new OA\Property(property: 'categoryIds', type: 'array', items: new OA\Items(type: 'integer')),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Equipment created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    #[Route('', name: 'employee_equipment_create', methods: ['POST'])]
    public function create(
        Request $request,
        ValidatorInterface $validator,
        CategoryRepository $categoryRepository,
        EquipmentRepository $equipmentRepository,
        EntityManagerInterface $em,
    ): JsonResponse {
        /** @var array<mixed> $data */
        $data = $request->toArray();

        $dto = $this->hydrateDto($data);

        $errors = $validator->validate($dto);
        if (\count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $categories = $this->resolveCategories($dto->categoryIds, $categoryRepository);
        if ($categories === null) {
            return $this->json(['errors' => ['categoryIds' => 'One or more category IDs do not exist.']], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $equipment = new Equipment();
        $this->mapDtoToEntity($dto, $equipment, $categories);

        try {
            $em->persist($equipment);
            $em->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->json(['errors' => ['serialNumber' => 'Serial number is already in use.']], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json(EquipmentController::serializeEquipment($equipment), JsonResponse::HTTP_CREATED);
    }

    #[OA\Put(
        path: '/api/employee/equipment/{id}',
        summary: 'Update an equipment item',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Updated equipment'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
            new OA\Response(response: 404, description: 'Equipment not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    #[Route('/{id}', name: 'employee_equipment_update', methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        ValidatorInterface $validator,
        CategoryRepository $categoryRepository,
        EquipmentRepository $equipmentRepository,
        EntityManagerInterface $em,
    ): JsonResponse {
        $equipment = $equipmentRepository->find($id);

        if ($equipment === null) {
            throw new NotFoundHttpException('Equipment not found.');
        }

        /** @var array<mixed> $data */
        $data = $request->toArray();

        $dto = $this->hydrateDto($data, $equipment->getId());

        $errors = $validator->validate($dto);
        if (\count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $categories = $this->resolveCategories($dto->categoryIds, $categoryRepository);
        if ($categories === null) {
            return $this->json(['errors' => ['categoryIds' => 'One or more category IDs do not exist.']], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->mapDtoToEntity($dto, $equipment, $categories);

        try {
            $em->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->json(['errors' => ['serialNumber' => 'Serial number is already in use.']], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json(EquipmentController::serializeEquipment($equipment));
    }

    #[OA\Delete(
        path: '/api/employee/equipment/{id}',
        summary: 'Delete an equipment item',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Insufficient role'),
            new OA\Response(response: 404, description: 'Equipment not found'),
        ]
    )]
    #[Route('/{id}', name: 'employee_equipment_delete', methods: ['DELETE'])]
    public function delete(
        int $id,
        EquipmentRepository $equipmentRepository,
        EntityManagerInterface $em,
    ): JsonResponse {
        $equipment = $equipmentRepository->find($id);

        if ($equipment === null) {
            throw new NotFoundHttpException('Equipment not found.');
        }

        $em->remove($equipment);
        $em->flush();

        return $this->json(null, JsonResponse::HTTP_NO_CONTENT);
    }

    /** @param array<mixed> $data */
    private function hydrateDto(array $data, ?int $excludeId = null): EquipmentInputDto
    {
        $dto = new EquipmentInputDto($excludeId);

        $dto->name         = isset($data['name']) && \is_string($data['name']) ? $data['name'] : null;
        $dto->producer     = isset($data['producer']) && \is_string($data['producer']) ? $data['producer'] : null;
        $dto->serialNumber = isset($data['serialNumber']) && \is_string($data['serialNumber']) ? $data['serialNumber'] : null;
        $dto->active       = isset($data['active']) ? (bool) $data['active'] : true;

        if (isset($data['productionDate']) && \is_string($data['productionDate'])) {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $data['productionDate']);
            $dto->productionDate = $dt !== false ? $dt->setTime(0, 0) : null;
        }

        if (isset($data['categoryIds']) && \is_array($data['categoryIds'])) {
            $dto->categoryIds = array_values(array_filter(
                array_map(static fn($v): mixed => \is_int($v) ? $v : (is_numeric($v) ? (int) $v : null), $data['categoryIds']),
                static fn($v): bool => $v !== null,
            ));
        }

        return $dto;
    }

    /**
     * @param list<int>          $categoryIds
     * @return list<\App\Entity\Category>|null null when any id not found
     */
    private function resolveCategories(array $categoryIds, CategoryRepository $categoryRepository): ?array
    {
        if ($categoryIds === []) {
            return [];
        }

        /** @var list<\App\Entity\Category> $categories */
        $categories = $categoryRepository->findBy(['id' => $categoryIds]);

        if (\count($categories) !== \count($categoryIds)) {
            return null;
        }

        return $categories;
    }

    /**
     * @param list<\App\Entity\Category> $categories
     */
    private function mapDtoToEntity(EquipmentInputDto $dto, Equipment $equipment, array $categories): void
    {
        /** @var string $name */
        $name = $dto->name;
        /** @var string $producer */
        $producer = $dto->producer;
        /** @var string $serialNumber */
        $serialNumber = $dto->serialNumber;
        /** @var \DateTimeImmutable $productionDate */
        $productionDate = $dto->productionDate;

        $equipment->setName($name);
        $equipment->setProducer($producer);
        $equipment->setSerialNumber($serialNumber);
        $equipment->setProductionDate($productionDate);
        $equipment->setActive($dto->active);

        // Replace categories
        foreach ($equipment->getCategories()->toArray() as $existing) {
            $equipment->removeCategory($existing);
        }
        foreach ($categories as $category) {
            $equipment->addCategory($category);
        }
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
