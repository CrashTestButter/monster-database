<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Repository\MonsterRepository;
use App\Service\MonsterMapper;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/encounters', name: 'encounter_')]
#[OA\Tag(name: 'Encounters')]
class EncounterApiController extends AbstractController
{
    public function __construct(
        private readonly MonsterRepository $repo,
        private readonly MonsterMapper $mapper,
    ) {}

    #[Route('', name: 'generate', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v2/encounters',
        summary: 'Generate a random encounter',
        description: 'Returns a set of random monsters within a difficulty rating window.',
        parameters: [
            new OA\Parameter(name: 'dr', in: 'query', description: 'Target DR (used with spread; ignored when min_dr+max_dr both provided)', required: false, schema: new OA\Schema(type: 'integer', default: 5)),
            new OA\Parameter(name: 'spread', in: 'query', description: '±spread from target DR to build the window (ignored when min_dr+max_dr both provided)', required: false, schema: new OA\Schema(type: 'integer', default: 2, minimum: 0, maximum: 10)),
            new OA\Parameter(name: 'min_dr', in: 'query', description: 'Explicit lower DR bound (overrides dr+spread)', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 30)),
            new OA\Parameter(name: 'max_dr', in: 'query', description: 'Explicit upper DR bound (overrides dr+spread)', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 30)),
            new OA\Parameter(name: 'count', in: 'query', description: 'Number of monsters to pick', required: false, schema: new OA\Schema(type: 'integer', default: 4, minimum: 1, maximum: 8)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Generated encounter',
                content: new OA\JsonContent(ref: '#/components/schemas/Encounter'),
            ),
        ],
    )]
    public function generate(Request $request): JsonResponse
    {
        $hasExplicitRange = $request->query->has('min_dr') && $request->query->has('max_dr');

        if ($hasExplicitRange) {
            $minDr = max(1, min(30, $request->query->getInt('min_dr')));
            $maxDr = max(1, min(30, $request->query->getInt('max_dr')));
        } else {
            $dr = max(1, min(30, $request->query->getInt('dr', 5)));
            $spread = max(0, min(10, $request->query->getInt('spread', 2)));
            $minDr = max(1, $dr - $spread);
            $maxDr = min(30, $dr + $spread);
        }

        $count = max(1, min(8, $request->query->getInt('count', 4)));

        $monsters = $this->repo->findRandomByDrRange($minDr, $maxDr, $count);

        if ($monsters === []) {
            return $this->json([
                'monsters' => [],
                'count' => 0,
                'dr_range' => ['min' => $minDr, 'max' => $maxDr],
                'total_dr' => 0,
                'message' => sprintf('No monsters found in DR range %d–%d.', $minDr, $maxDr),
            ]);
        }

        $version = $request->attributes->getString('_api_version', 'v2');

        return $this->json([
            'monsters' => array_map(fn($m) => $this->mapper->toApiArray($m, $version), $monsters),
            'count' => \count($monsters),
            'dr_range' => ['min' => $minDr, 'max' => $maxDr],
            'total_dr' => array_sum(array_map(fn($m) => $m->getDr(), $monsters)),
        ]);
    }
}
