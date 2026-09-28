<?php

declare(strict_types=1);

namespace App\Controller\User;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Categories – Read')]
#[Route('/categories')]
class CategoryController extends AbstractController
{
    #[OA\Get(
        path: '/api/categories',
        summary: 'List all categories',
        responses: [
            new OA\Response(response: 200, description: 'Array of categories'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    #[Route('', name: 'category_list', methods: ['GET'])]
    public function list(CategoryRepository $categoryRepository): JsonResponse
    {
        $categories = $categoryRepository->findAll();

        return $this->json(array_map(
            static fn(Category $c): array => ['id' => $c->getId(), 'name' => $c->getName()],
            $categories,
        ));
    }
}
