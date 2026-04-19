<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Monster;
use App\Repository\MonsterRepository;
use App\Service\MonsterMapper;
use App\Service\SpriteManager;
use App\Service\SpriteUploadValidator;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/monsters', name: 'monster_')]
#[OA\Tag(name: 'Monsters')]
class MonsterApiController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MonsterRepository $repo,
        private readonly MonsterMapper $mapper,
        private readonly SpriteManager $spriteManager,
        private readonly SpriteUploadValidator $uploadValidator,
        private readonly ValidatorInterface $validator,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v2/monsters',
        summary: 'List monsters',
        description: 'Returns a paginated, filterable list of monsters.',
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', description: 'Search by name (partial match)', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'min_hp', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'max_hp', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'location', in: 'query', description: 'Exact location filter', required: false, schema: new OA\Schema(type: 'string', example: 'Cave')),
            new OA\Parameter(name: 'collection_id', in: 'query', description: 'Filter by collection ID. Use 0 for monsters with no collection.', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'min_dr', in: 'query', description: 'Minimum difficulty rating (inclusive)', required: false, schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'max_dr', in: 'query', description: 'Maximum difficulty rating (inclusive)', required: false, schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 50)),
            new OA\Parameter(name: 'offset', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 0)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated monster list',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'monsters', type: 'array', items: new OA\Items(ref: '#/components/schemas/Monster')),
                    new OA\Property(property: 'total', type: 'integer', example: 185),
                    new OA\Property(property: 'limit', type: 'integer', example: 50),
                    new OA\Property(property: 'offset', type: 'integer', example: 0),
                ]),
            ),
        ],
    )]
    public function list(Request $request): JsonResponse
    {
        $result = $this->repo->findFiltered(
            search: $request->query->get('search'),
            minHp: $request->query->has('min_hp') ? $request->query->getInt('min_hp') : null,
            maxHp: $request->query->has('max_hp') ? $request->query->getInt('max_hp') : null,
            location: $request->query->get('location'),
            limit: $request->query->getInt('limit', 50),
            offset: $request->query->getInt('offset', 0),
            collectionId: $request->query->has('collection_id') ? $request->query->getInt('collection_id') : null,
            minDr: $request->query->has('min_dr') ? $request->query->getInt('min_dr') : null,
            maxDr: $request->query->has('max_dr') ? $request->query->getInt('max_dr') : null,
        );

        $version = $this->resolveVersion($request);

        return $this->json([
            'monsters' => array_map(fn($m) => $this->mapper->toApiArray($m, $version), $result['monsters']),
            'total' => $result['total'],
            'limit' => $request->query->getInt('limit', 50),
            'offset' => $request->query->getInt('offset', 0),
        ]);
    }

    #[Route('/export', name: 'export', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v2/monsters/export',
        summary: 'Export all monsters',
        description: 'Returns the complete monster database as a JSON dump, suitable for re-importing via /api/monsters/import.',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Full export',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'monsters', type: 'array', items: new OA\Items(ref: '#/components/schemas/Monster')),
                    new OA\Property(property: 'total', type: 'integer'),
                    new OA\Property(property: 'exportedAt', type: 'string', format: 'date-time'),
                ]),
            ),
        ],
    )]
    public function export(Request $request): JsonResponse
    {
        $monsters = $this->repo->findAll();
        $version = $this->resolveVersion($request);

        return $this->json([
            'monsters' => array_map(fn($m) => $this->mapper->toApiArray($m, $version), $monsters),
            'total' => \count($monsters),
            'exportedAt' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ]);
    }

    #[Route('/import', name: 'import', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v2/monsters/import',
        summary: 'Bulk import monsters',
        description: 'Upserts monsters by name. Existing monsters (matched by name) are updated; new names are created. Sprite files are not imported.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['monsters'],
                properties: [
                    new OA\Property(property: 'monsters', type: 'array', items: new OA\Items(ref: '#/components/schemas/MonsterInput')),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Import summary',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'created', type: 'integer'),
                    new OA\Property(property: 'updated', type: 'integer'),
                    new OA\Property(property: 'total', type: 'integer'),
                ]),
            ),
            new OA\Response(response: 400, description: 'Missing or invalid monsters array', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function import(Request $request): JsonResponse
    {
        $data = $request->toArray();
        if (!isset($data['monsters']) || !\is_array($data['monsters'])) {
            return $this->json(['error' => 'Invalid format: expected {"monsters": [...]}'], Response::HTTP_BAD_REQUEST);
        }

        $created = 0;
        $updated = 0;

        foreach ($data['monsters'] as $monsterData) {
            if (!isset($monsterData['name'])) {
                continue;
            }

            $existing = $this->repo->findOneBy(['name' => $monsterData['name']]);
            if ($existing) {
                $this->mapper->applyApiData($existing, $monsterData);
                $updated++;
            } else {
                $monster = new Monster();
                $this->mapper->applyApiData($monster, $monsterData);
                $this->em->persist($monster);
                $created++;
            }
        }

        $this->em->flush();

        return $this->json([
            'created' => $created,
            'updated' => $updated,
            'total' => $created + $updated,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/v2/monsters/{id}',
        summary: 'Get a monster',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Monster', content: new OA\JsonContent(ref: '#/components/schemas/Monster')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function show(int $id, Request $request): JsonResponse
    {
        $monster = $this->repo->find($id);
        if (!$monster) {
            return $this->json(['error' => 'Monster not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->mapper->toApiArray($monster, $this->resolveVersion($request)));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v2/monsters',
        summary: 'Create a monster',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/MonsterInput')),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(ref: '#/components/schemas/Monster')),
            new OA\Response(response: 409, description: 'Name already exists', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
            new OA\Response(response: 422, description: 'Validation failed', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function create(Request $request): JsonResponse
    {
        $data = $request->toArray();

        $monster = new Monster();
        $this->mapper->applyApiData($monster, $data);

        $violations = $this->validator->validate($monster);
        if (\count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => $violation->getMessage(),
                ];
            }
            return $this->json(['error' => 'Validation failed', 'violations' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($this->repo->findOneBy(['name' => $monster->getName()])) {
            return $this->json(['error' => 'A monster with this name already exists'], Response::HTTP_CONFLICT);
        }

        $this->em->persist($monster);
        $this->em->flush();

        return $this->json($this->mapper->toApiArray($monster, $this->resolveVersion($request)), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[OA\Put(
        path: '/api/v2/monsters/{id}',
        summary: 'Update a monster',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/MonsterInput')),
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(ref: '#/components/schemas/Monster')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
            new OA\Response(response: 422, description: 'Validation failed', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function update(int $id, Request $request): JsonResponse
    {
        $monster = $this->repo->find($id);
        if (!$monster) {
            return $this->json(['error' => 'Monster not found'], Response::HTTP_NOT_FOUND);
        }

        $data = $request->toArray();
        $this->mapper->applyApiData($monster, $data);

        $violations = $this->validator->validate($monster);
        if (\count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => $violation->getMessage(),
                ];
            }
            return $this->json(['error' => 'Validation failed', 'violations' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->flush();

        return $this->json($this->mapper->toApiArray($monster, $this->resolveVersion($request)));
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Delete(
        path: '/api/v2/monsters/{id}',
        summary: 'Delete a monster',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(properties: [new OA\Property(property: 'deleted', type: 'boolean', example: true)])),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function delete(int $id): JsonResponse
    {
        $monster = $this->repo->find($id);
        if (!$monster) {
            return $this->json(['error' => 'Monster not found'], Response::HTTP_NOT_FOUND);
        }

        $this->spriteManager->deleteAllSprites($monster);
        $this->em->remove($monster);
        $this->em->flush();

        return $this->json(['deleted' => true]);
    }

    #[Route('/{id}/sprite/{type}', name: 'sprite', requirements: ['id' => '\d+', 'type' => 'battle|dungeon|sheet'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/v2/monsters/{id}/sprite/{type}',
        summary: 'Download a sprite image',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'type', in: 'path', required: true, schema: new OA\Schema(type: 'string', enum: ['battle', 'dungeon', 'sheet'])),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Sprite image',
                content: [
                    new OA\MediaType(mediaType: 'image/png', schema: new OA\Schema(type: 'string', format: 'binary')),
                    new OA\MediaType(mediaType: 'image/gif', schema: new OA\Schema(type: 'string', format: 'binary')),
                    new OA\MediaType(mediaType: 'image/webp', schema: new OA\Schema(type: 'string', format: 'binary')),
                ],
            ),
            new OA\Response(response: 404, description: 'Monster or sprite not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function sprite(int $id, string $type): Response
    {
        $monster = $this->repo->find($id);
        if (!$monster) {
            return $this->json(['error' => 'Monster not found'], Response::HTTP_NOT_FOUND);
        }

        $path = $this->spriteManager->getSpritePath($monster, $type);
        if (!$path) {
            return $this->json(['error' => 'No ' . $type . ' sprite'], Response::HTTP_NOT_FOUND);
        }

        return new BinaryFileResponse($path);
    }

    #[Route('/{id}/sprite/{type}', name: 'sprite_upload', requirements: ['id' => '\d+', 'type' => 'battle|dungeon|sheet'], methods: ['POST'])]
    #[OA\Post(
        path: '/api/v2/monsters/{id}/sprite/{type}',
        summary: 'Upload a sprite',
        description: 'Accepts PNG, GIF, WebP, or JPEG up to 5 MB. For `type=sheet`, include an optional `meta` field with a SpriteMeta JSON string.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'type', in: 'path', required: true, schema: new OA\Schema(type: 'string', enum: ['battle', 'dungeon', 'sheet'])),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['sprite'],
                    properties: [
                        new OA\Property(property: 'sprite', type: 'string', format: 'binary', description: 'Image file (PNG/GIF/WebP/JPEG, max 5 MB)'),
                        new OA\Property(property: 'meta', type: 'string', description: 'SpriteMeta JSON (only used when type=sheet)'),
                    ],
                ),
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Upload successful',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'filename', type: 'string'),
                    new OA\Property(property: 'url', type: 'string'),
                    new OA\Property(property: 'meta', ref: '#/components/schemas/SpriteMeta', nullable: true),
                ]),
            ),
            new OA\Response(response: 400, description: 'No file or unsupported/oversized file', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
            new OA\Response(response: 404, description: 'Monster not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
            new OA\Response(response: 422, description: 'Invalid sprite meta', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function uploadSprite(int $id, string $type, Request $request): JsonResponse
    {
        $monster = $this->repo->find($id);
        if (!$monster) {
            return $this->json(['error' => 'Monster not found'], Response::HTTP_NOT_FOUND);
        }

        $file = $request->files->get('sprite');
        if (!$file) {
            return $this->json(['error' => 'No file uploaded. Send as "sprite" field.'], Response::HTTP_BAD_REQUEST);
        }

        $uploadResult = $this->uploadValidator->validate($file);
        if (!$uploadResult->ok) {
            return $this->json(['error' => $uploadResult->error], Response::HTTP_BAD_REQUEST);
        }

        if ($type === 'sheet') {
            $metaJson = $request->request->get('meta');
            if ($metaJson !== null && $metaJson !== '') {
                try {
                    $meta = json_decode($metaJson, true, flags: JSON_THROW_ON_ERROR);
                } catch (\JsonException $e) {
                    return $this->json(['error' => 'Invalid meta JSON: ' . $e->getMessage()], Response::HTTP_BAD_REQUEST);
                }
                if (!\is_array($meta)) {
                    return $this->json(['error' => 'Meta must be a JSON object'], Response::HTTP_BAD_REQUEST);
                }
                $metaError = $this->mapper->validateSpriteMeta($meta);
                if ($metaError !== null) {
                    return $this->json(['error' => $metaError], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
                $monster->setSpriteMeta($meta);
            }
        }

        $filename = $this->spriteManager->upload($monster, $type, $file);

        $this->em->flush();

        return $this->json([
            'filename' => $filename,
            'url' => '/api/monsters/' . $id . '/sprite/' . $type,
            'meta' => $type === 'sheet' ? $monster->getSpriteMeta() : null,
        ]);
    }

    #[Route('/{id}/sprite/meta', name: 'sprite_meta_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[OA\Put(
        path: '/api/v2/monsters/{id}/sprite/meta',
        summary: 'Update sprite sheet metadata',
        description: 'Replaces the sprite sheet meta (layout + animations) without changing the image file.',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/SpriteMeta')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Updated meta',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'meta', ref: '#/components/schemas/SpriteMeta')]),
            ),
            new OA\Response(response: 404, description: 'Monster not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
            new OA\Response(response: 422, description: 'Invalid meta values', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function updateSpriteMeta(int $id, Request $request): JsonResponse
    {
        $monster = $this->repo->find($id);
        if (!$monster) {
            return $this->json(['error' => 'Monster not found'], Response::HTTP_NOT_FOUND);
        }

        $meta = $request->toArray();
        $metaError = $this->mapper->validateSpriteMeta($meta);
        if ($metaError !== null) {
            return $this->json(['error' => $metaError], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $monster->setSpriteMeta($meta);
        $this->em->flush();

        return $this->json(['meta' => $monster->getSpriteMeta()]);
    }

    private function resolveVersion(Request $request): string
    {
        return $request->attributes->getString('_api_version', 'v2');
    }
}
