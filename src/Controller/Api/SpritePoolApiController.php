<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Monster;
use App\Entity\SpritePoolItem;
use App\Repository\MonsterRepository;
use App\Repository\SpritePoolItemRepository;
use App\Service\SpriteManager;
use App\Service\SpriteUploadValidator;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/sprite-pool', name: 'sprite_pool_')]
#[OA\Tag(name: 'Sprite Pool')]
class SpritePoolApiController extends AbstractController
{
    private const POOL_DIR = '/public/uploads/pool';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SpritePoolItemRepository $repo,
        private readonly MonsterRepository $monsterRepo,
        private readonly SpriteManager $spriteManager,
        private readonly SpriteUploadValidator $uploadValidator,
        private readonly ValidatorInterface $validator,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v2/sprite-pool',
        summary: 'List pool sprites',
        description: 'Returns available (unclaimed or shared) sprites. Private sprites from the current session are included via the sprite_session cookie.',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Sprite list',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/SpritePoolItem')),
                    new OA\Property(property: 'total', type: 'integer'),
                ]),
            ),
        ],
    )]
    public function list(Request $request): JsonResponse
    {
        $token = $request->cookies->get('sprite_session', '');
        $items = $this->repo->findAvailable($token ?: null);

        return $this->json([
            'items' => array_map(fn(SpritePoolItem $item) => $this->itemToArray($item), $items),
            'total' => \count($items),
        ]);
    }

    #[Route('', name: 'contribute', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v2/sprite-pool',
        summary: 'Contribute sprites to the pool',
        description: 'Upload one or more images under a CC license. This endpoint is intentionally unauthenticated so game jam participants can share sprites without an API token. Files are validated (PNG/GIF/WebP/JPEG, max 5 MB each). Invalid files are rejected with a reason; valid files are saved. Returns 201 if at least one file was accepted, 400 if all were rejected.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['sprites', 'license', 'license_confirmed'],
                    properties: [
                        new OA\Property(property: 'sprites[]', type: 'array', items: new OA\Items(type: 'string', format: 'binary'), description: 'One or more image files'),
                        new OA\Property(property: 'license', type: 'string', enum: ['cc0', 'cc-by-4.0'], description: 'License for all uploaded files'),
                        new OA\Property(property: 'license_confirmed', type: 'boolean', description: 'Must be true to confirm you own / have rights to these images'),
                        new OA\Property(property: 'shared', type: 'boolean', description: 'If true, sprites are visible to all users; if false, only to the uploading session'),
                        new OA\Property(property: 'credit_name', type: 'string', description: 'Artist name for CC-BY attribution'),
                        new OA\Property(property: 'prefix', type: 'string', description: 'Filename prefix for the uploaded sprites'),
                    ],
                ),
            ),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'At least one sprite was accepted',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'added', type: 'integer'),
                    new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/SpritePoolItem')),
                    new OA\Property(property: 'rejected', type: 'array', items: new OA\Items(properties: [
                        new OA\Property(property: 'index', type: 'integer'),
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'error', type: 'string'),
                    ])),
                    new OA\Property(property: 'sessionToken', type: 'string'),
                ]),
            ),
            new OA\Response(response: 400, description: 'All files rejected or missing required fields', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function contribute(Request $request): JsonResponse
    {
        $files = $request->files->get('sprites');
        if (!$files || !\is_array($files)) {
            return $this->json(['error' => 'No files uploaded. Send as "sprites[]".'], Response::HTTP_BAD_REQUEST);
        }

        $license = $request->request->get('license', SpritePoolItem::LICENSE_CC0);
        if (!\in_array($license, SpritePoolItem::LICENSES, true)) {
            return $this->json(['error' => 'Invalid license. Use: ' . implode(', ', SpritePoolItem::LICENSES)], Response::HTTP_BAD_REQUEST);
        }

        $confirmed = $request->request->getBoolean('license_confirmed');
        if (!$confirmed) {
            return $this->json(['error' => 'You must confirm the license declaration'], Response::HTTP_BAD_REQUEST);
        }

        $shared = $request->request->getBoolean('shared');
        $creditName = $request->request->get('credit_name');
        $sessionToken = $this->getOrCreateSession($request);
        $prefix = $request->request->get('prefix', 'sprite');

        $poolDir = $this->projectDir . self::POOL_DIR;
        if (!is_dir($poolDir)) {
            mkdir($poolDir, 0755, true);
        }

        $items = [];
        $rejected = [];

        foreach ($files as $i => $file) {
            $result = $this->uploadValidator->validate($file);
            if (!$result->ok) {
                $rejected[] = [
                    'index' => $i,
                    'name' => $file->getClientOriginalName(),
                    'error' => $result->error,
                ];
                continue;
            }

            $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($prefix));
            $filename = sprintf('%s_%s_%03d.png', $slug, bin2hex(random_bytes(4)), $i + 1);

            $file->move($poolDir, $filename);

            $item = new SpritePoolItem();
            $item->setFilename($filename);
            $item->setOriginalName($prefix . '_' . sprintf('%03d', $i + 1) . '.png');
            $item->setWidth($result->width);
            $item->setHeight($result->height);
            $item->setLicense($license);
            $item->setCreditName($creditName);
            $item->setSessionToken($sessionToken);

            if ($shared) {
                $item->makeShared();
            } else {
                $item->makePrivate();
            }

            $violations = $this->validator->validate($item);
            if (\count($violations) > 0) {
                $rejected[] = [
                    'index' => $i,
                    'name' => $file->getClientOriginalName(),
                    'error' => (string) $violations,
                ];
                continue;
            }

            $this->em->persist($item);
            $items[] = $item;
        }

        $this->em->flush();

        $status = \count($items) > 0 ? Response::HTTP_CREATED : Response::HTTP_BAD_REQUEST;
        $response = $this->json([
            'added' => \count($items),
            'items' => array_map(fn(SpritePoolItem $item) => $this->itemToArray($item), $items),
            'rejected' => $rejected,
            'sessionToken' => $sessionToken,
        ], $status);

        $response->headers->setCookie(
            new \Symfony\Component\HttpFoundation\Cookie('sprite_session', $sessionToken, time() + 86400 * 7)
        );

        return $response;
    }

    #[Route('/{id}/claim', name: 'claim', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[OA\Post(
        path: '/api/v2/sprite-pool/{id}/claim',
        summary: 'Assign a pool sprite to a monster',
        description: 'Copies the sprite file to the monster\'s sprite slot and records attribution. Once claimed, the sprite is no longer available to others.',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['monster_id'],
                properties: [
                    new OA\Property(property: 'monster_id', type: 'integer', example: 5),
                    new OA\Property(property: 'sprite_type', type: 'string', enum: ['battle', 'dungeon', 'sheet'], example: 'battle'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Claimed',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'claimed', type: 'boolean', example: true),
                    new OA\Property(property: 'monster', type: 'string'),
                    new OA\Property(property: 'spriteType', type: 'string'),
                    new OA\Property(property: 'filename', type: 'string'),
                ]),
            ),
            new OA\Response(response: 400, description: 'Missing monster_id or invalid sprite_type', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
            new OA\Response(response: 404, description: 'Pool sprite or monster not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
            new OA\Response(response: 409, description: 'Sprite already claimed', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function claim(int $id, Request $request): JsonResponse
    {
        $item = $this->repo->find($id);
        if (!$item || $item->isExpired()) {
            return $this->json(['error' => 'Sprite not found or expired'], Response::HTTP_NOT_FOUND);
        }

        if ($item->getClaimedBy() !== null) {
            return $this->json(['error' => 'Sprite already claimed'], Response::HTTP_CONFLICT);
        }

        $data = $request->toArray();
        $monsterId = $data['monster_id'] ?? null;
        $spriteType = $data['sprite_type'] ?? 'battle';

        if (!$monsterId) {
            return $this->json(['error' => 'monster_id is required'], Response::HTTP_BAD_REQUEST);
        }

        if (!\in_array($spriteType, ['battle', 'dungeon', 'sheet'], true)) {
            return $this->json(['error' => 'sprite_type must be one of: battle, dungeon, sheet'], Response::HTTP_BAD_REQUEST);
        }

        $monster = $this->monsterRepo->find($monsterId);
        if (!$monster) {
            return $this->json(['error' => 'Monster not found'], Response::HTTP_NOT_FOUND);
        }

        // Copy pool sprite to monster via SpriteManager
        $poolPath = $this->projectDir . self::POOL_DIR . '/' . $item->getFilename();
        if (!file_exists($poolPath)) {
            return $this->json(['error' => 'Sprite file missing'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $destFilename = $this->spriteManager->saveFromPath($monster, $spriteType, $poolPath);

        // Always store credit + license so consumers can attribute
        $monster->setSpriteCredit(
            $spriteType,
            $item->getCreditName() ?? '',
            $item->getLicense(),
        );

        $item->setClaimedBy($monster);
        $this->em->flush();

        return $this->json([
            'claimed' => true,
            'monster' => $monster->getName(),
            'spriteType' => $spriteType,
            'filename' => $destFilename,
        ]);
    }

    #[Route('/{id}/image', name: 'image', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/v2/sprite-pool/{id}/image',
        summary: 'Download a pool sprite image',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Image file', content: new OA\MediaType(mediaType: 'image/png', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function image(int $id): Response
    {
        $item = $this->repo->find($id);
        if (!$item) {
            return $this->json(['error' => 'Not found'], Response::HTTP_NOT_FOUND);
        }

        $path = $this->projectDir . self::POOL_DIR . '/' . $item->getFilename();
        if (!file_exists($path)) {
            return $this->json(['error' => 'File missing'], Response::HTTP_NOT_FOUND);
        }

        return new \Symfony\Component\HttpFoundation\BinaryFileResponse($path);
    }

    private function itemToArray(SpritePoolItem $item): array
    {
        return [
            'id' => $item->getId(),
            'originalName' => $item->getOriginalName(),
            'width' => $item->getWidth(),
            'height' => $item->getHeight(),
            'license' => $item->getLicense(),
            'creditName' => $item->getCreditName(),
            'shared' => $item->isShared(),
            'claimed' => $item->getClaimedBy() !== null,
            'expiresAt' => $item->getExpiresAt()?->format(\DateTimeInterface::ATOM),
            'imageUrl' => '/api/v2/sprite-pool/' . $item->getId() . '/image',
            'createdAt' => $item->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }

    private function getOrCreateSession(Request $request): string
    {
        $token = $request->cookies->get('sprite_session', '');
        if ($token !== '') {
            return $token;
        }
        return bin2hex(random_bytes(16));
    }
}
