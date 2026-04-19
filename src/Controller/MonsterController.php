<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Monster;
use App\Form\MonsterType;
use App\Repository\CollectionRepository;
use App\Repository\MonsterRepository;
use App\Repository\SpritePoolItemRepository;
use App\Service\SpriteManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MonsterController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MonsterRepository $repo,
        private readonly CollectionRepository $collectionRepo,
        private readonly SpritePoolItemRepository $poolRepo,
        private readonly SpriteManager $spriteManager,
    ) {}

    #[Route('/', name: 'monster_index')]
    public function index(Request $request): Response
    {
        $collectionId = $request->query->has('collection_id') ? $request->query->getInt('collection_id') : null;

        $result = $this->repo->findFiltered(
            search: $request->query->get('search'),
            minHp: $request->query->has('min_hp') ? $request->query->getInt('min_hp') : null,
            maxHp: $request->query->has('max_hp') ? $request->query->getInt('max_hp') : null,
            location: $request->query->get('location'),
            limit: $request->query->getInt('limit', 24),
            offset: $request->query->getInt('offset', 0),
            collectionId: $collectionId,
        );

        return $this->render('monster/index.html.twig', [
            'monsters' => $result['monsters'],
            'total' => $result['total'],
            'limit' => $request->query->getInt('limit', 24),
            'offset' => $request->query->getInt('offset', 0),
            'search' => $request->query->get('search', ''),
            'location' => $request->query->get('location', ''),
            'collections' => $this->collectionRepo->findAllOrderedByName(),
            'collectionId' => $collectionId,
        ]);
    }

    #[Route('/monsters/new', name: 'monster_new')]
    public function new(Request $request): Response
    {
        $monster = new Monster();
        $form = $this->createForm(MonsterType::class, $monster);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->processSpriteForm($form, $monster, $request);
            $this->em->persist($monster);
            $this->em->flush();

            $this->addFlash('success', 'Monster "' . $monster->getName() . '" created!');
            return $this->redirectToRoute('monster_show', ['id' => $monster->getId()]);
        }

        return $this->render('monster/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/monsters/{id}', name: 'monster_show', requirements: ['id' => '\d+'])]
    public function show(Monster $monster): Response
    {
        return $this->render('monster/show.html.twig', [
            'monster' => $monster,
        ]);
    }

    #[Route('/monsters/{id}/edit', name: 'monster_edit', requirements: ['id' => '\d+'])]
    public function edit(Monster $monster, Request $request): Response
    {
        $form = $this->createForm(MonsterType::class, $monster, [
            'sprite_meta' => $monster->getSpriteMeta() ?? [],
            'credits' => $monster->getSpriteCredits() ?? [],
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->processSpriteForm($form, $monster, $request);
            $this->em->flush();

            $this->addFlash('success', 'Monster "' . $monster->getName() . '" updated!');
            return $this->redirectToRoute('monster_show', ['id' => $monster->getId()]);
        }

        return $this->render('monster/edit.html.twig', [
            'monster' => $monster,
            'form' => $form,
        ]);
    }

    #[Route('/monsters/{id}/delete', name: 'monster_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Monster $monster, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete' . $monster->getId(), $request->request->get('_token'))) {
            $name = $monster->getName();
            $this->spriteManager->deleteAllSprites($monster);
            $this->em->remove($monster);
            $this->em->flush();

            $this->addFlash('success', 'Monster "' . $name . '" deleted.');
        }

        return $this->redirectToRoute('monster_index');
    }

    private function processSpriteForm($form, Monster $monster, Request $request): void
    {
        $this->spriteManager->handleFormData(
            monster: $monster,
            sheetFile: $form->get('spriteSheetFile')->getData(),
            battleFile: $form->get('spriteBattleFile')->getData(),
            dungeonFile: $form->get('spriteDungeonFile')->getData(),
            frameWidth: $form->get('spriteFrameWidth')->getData(),
            frameHeight: $form->get('spriteFrameHeight')->getData(),
            columns: $form->get('spriteColumns')->getData(),
            rows: $form->get('spriteRows')->getData(),
            animationSpeed: $form->get('spriteAnimationSpeed')->getData(),
            animationsJson: $request->request->get('sprite_animations'),
        );

        $this->applyPoolCredits($monster, $request, 'battle');
        $this->applyPoolCredits($monster, $request, 'dungeon');
        $this->applyCreditFields($form, $monster, 'battle');
        $this->applyCreditFields($form, $monster, 'dungeon');
    }

    private function applyCreditFields($form, Monster $monster, string $type): void
    {
        $name = (string) ($form->get('sprite' . ucfirst($type) . 'CreditName')->getData() ?? '');
        $license = $form->get('sprite' . ucfirst($type) . 'CreditLicense')->getData();

        if ($name !== '' || $license !== null) {
            $monster->setSpriteCredit($type, $name, (string) ($license ?? ''));
        } elseif ($name === '' && $license === null) {
            // Clear credit if both fields are blank
            $credits = $monster->getSpriteCredits() ?? [];
            unset($credits[$type]);
            $monster->setSpriteCredits($credits ?: null);
        }
    }

    private function applyPoolCredits(Monster $monster, Request $request, string $type): void
    {
        $raw = $request->request->get('pool_' . $type . '_id', '');
        $poolItemId = (int) $raw;
        if ($poolItemId <= 0) {
            return;
        }

        $poolItem = $this->poolRepo->find($poolItemId);
        if (!$poolItem) {
            return;
        }

        $monster->setSpriteCredit(
            $type,
            $poolItem->getCreditName() ?? '',
            $poolItem->getLicense(),
        );

        $poolItem->setClaimedBy($monster);
    }
}
