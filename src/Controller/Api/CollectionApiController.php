<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Collection;
use App\Repository\CollectionRepository;
use App\Service\CollectionMapper;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/collections', name: 'collection_')]
#[OA\Tag(name: 'Collections')]
class CollectionApiController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CollectionRepository $repo,
        private readonly CollectionMapper $mapper,
        private readonly ValidatorInterface $validator,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v2/collections',
        summary: 'List all collections',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Collection list',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'collections', type: 'array', items: new OA\Items(ref: '#/components/schemas/Collection')),
                    new OA\Property(property: 'total', type: 'integer'),
                ]),
            ),
        ],
    )]
    public function list(): JsonResponse
    {
        $collections = $this->repo->findAllOrderedByName();

        return $this->json([
            'collections' => array_map($this->mapper->toApiArray(...), $collections),
            'total' => \count($collections),
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/v2/collections/{id}',
        summary: 'Get a collection',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Collection', content: new OA\JsonContent(ref: '#/components/schemas/Collection')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function show(int $id): JsonResponse
    {
        $collection = $this->repo->find($id);
        if (!$collection) {
            return $this->json(['error' => 'Collection not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->mapper->toApiArray($collection));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v2/collections',
        summary: 'Create a collection',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CollectionInput')),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(ref: '#/components/schemas/Collection')),
            new OA\Response(response: 422, description: 'Validation failed', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function create(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $collection = new Collection();
        $this->mapper->applyApiData($collection, $data);

        $violations = $this->validator->validate($collection);
        if (\count($violations) > 0) {
            $errors = [];
            foreach ($violations as $v) {
                $errors[] = ['field' => $v->getPropertyPath(), 'message' => $v->getMessage()];
            }
            return $this->json(['error' => 'Validation failed', 'violations' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->persist($collection);
        $this->em->flush();

        return $this->json($this->mapper->toApiArray($collection), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[OA\Put(
        path: '/api/v2/collections/{id}',
        summary: 'Update a collection',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CollectionInput')),
        responses: [
            new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(ref: '#/components/schemas/Collection')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
            new OA\Response(response: 422, description: 'Validation failed', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function update(int $id, Request $request): JsonResponse
    {
        $collection = $this->repo->find($id);
        if (!$collection) {
            return $this->json(['error' => 'Collection not found'], Response::HTTP_NOT_FOUND);
        }

        $this->mapper->applyApiData($collection, $request->toArray());

        $violations = $this->validator->validate($collection);
        if (\count($violations) > 0) {
            $errors = [];
            foreach ($violations as $v) {
                $errors[] = ['field' => $v->getPropertyPath(), 'message' => $v->getMessage()];
            }
            return $this->json(['error' => 'Validation failed', 'violations' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->flush();

        return $this->json($this->mapper->toApiArray($collection));
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Delete(
        path: '/api/v2/collections/{id}',
        summary: 'Delete a collection',
        description: 'Monsters in this collection will have their collection unset (ON DELETE SET NULL).',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(properties: [new OA\Property(property: 'deleted', type: 'boolean', example: true)])),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function delete(int $id): JsonResponse
    {
        $collection = $this->repo->find($id);
        if (!$collection) {
            return $this->json(['error' => 'Collection not found'], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($collection);
        $this->em->flush();

        return $this->json(['deleted' => true]);
    }
}
