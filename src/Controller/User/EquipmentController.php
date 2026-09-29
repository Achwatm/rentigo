<?php

declare(strict_types=1);

namespace App\Controller\User;

use App\Entity\Equipment;
use App\Repository\EquipmentRepository;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Equipment – Read')]
#[Route('/equipment')]
class EquipmentController extends AbstractController
{
    #[OA\Get(
        path: '/api/equipment',
        summary: 'List equipment (paginated, filterable)',
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20)),
            new OA\Parameter(name: 'category', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'active', in: 'query', schema: new OA\Schema(type: 'integer', enum: [0, 1])),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated equipment list'),
            new OA\Response(response: 400, description: 'Invalid page or limit'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    #[Route('', name: 'equipment_list', methods: ['GET'])]
    public function list(Request $request, EquipmentRepository $equipmentRepository): JsonResponse
    {
        $page  = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 20);

        if ($page < 1 || $limit < 1 || $limit > 100) {
            return $this->json(['error' => 'Invalid page or limit. Page must be ≥ 1 and limit must be between 1 and 100.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $categoryParam = $request->query->get('category');
        $activeParam   = $request->query->get('active');

        $categoryId = $categoryParam !== null ? (int) $categoryParam : null;
        $active     = $activeParam !== null ? ((int) $activeParam !== 0) : null;

        $paginator = $equipmentRepository->findPaginated($page, $limit, $categoryId, $active);
        $total     = \count($paginator);

        $items = array_map(
            static fn(Equipment $e): array => self::serializeEquipment($e),
            iterator_to_array($paginator, false),
        );

        return $this->json([
            'items' => $items,
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
        ]);
    }

    #[OA\Get(
        path: '/api/equipment/{id}',
        summary: 'Get a single equipment item',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Equipment data'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    #[Route('/{id}', name: 'equipment_get', methods: ['GET'])]
    public function get(int $id, EquipmentRepository $equipmentRepository): JsonResponse
    {
        $equipment = $equipmentRepository->find($id);

        if ($equipment === null) {
            throw new NotFoundHttpException('Equipment not found.');
        }

        return $this->json(self::serializeEquipment($equipment));
    }

    /** @return array<string, mixed> */
    public static function serializeEquipment(Equipment $e): array
    {
        return [
            'id'             => $e->getId(),
            'name'           => $e->getName(),
            'producer'       => $e->getProducer(),
            'productionDate' => $e->getProductionDate()->format('Y-m-d'),
            'serialNumber'   => $e->getSerialNumber(),
            'active'         => $e->isActive(),
            'categories'     => array_map(
                static fn($c): array => ['id' => $c->getId(), 'name' => $c->getName()],
                $e->getCategories()->toArray(),
            ),
            'imagePath'      => $e->getImagePath(),
        ];
    }
}
