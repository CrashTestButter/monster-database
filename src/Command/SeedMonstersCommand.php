<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Monster;
use App\Repository\MonsterRepository;
use App\Service\SpriteManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsCommand(
    name: 'app:seed-monsters',
    description: 'Seed database with Lufia 2 monsters scraped from rpgclassics.com (copyrighted material - personal/educational use only)',
)]
class SeedMonstersCommand extends Command
{
    private const BASE_URL = 'https://shrines.rpgclassics.com/snes/lufia2/monsters/';
    private const PAGES = [
        'elcid', 'sundletan', 'alunze1', 'alunze2', 'tanbel', 'clamento',
        'parcelyte', 'merix', 'bound1', 'bound2', 'aleyn', 'narcyssus',
        'karlloon', 'treadool', 'dankirk', 'ferim', 'portravia', 'eserikto',
        'barnan', 'durale', 'chaed', 'preamarl', 'gratze', 'narvick',
        'end', 'sea', 'ancientcave', 'eggdrag',
    ];
    private const BATCH_SIZE = 50;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MonsterRepository $repo,
        private readonly SpriteManager $spriteManager,
        private readonly HttpClientInterface $httpClient,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('skip-sprites', null, InputOption::VALUE_NONE, 'Skip downloading sprite images')
            ->addOption('pages', null, InputOption::VALUE_OPTIONAL, 'Comma-separated list of pages to scrape (default: all)')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Seeding Lufia 2 Monsters');

        $io->caution([
            'This command scrapes monster data and sprites from rpgclassics.com.',
            'Lufia 2 content is copyrighted by Natsume/Square Enix.',
            'Intended for personal and educational use only - do not redistribute the scraped data.',
        ]);

        if (!$io->confirm('Continue?', false)) {
            $io->info('Aborted.');
            return Command::SUCCESS;
        }

        $skipSprites = $input->getOption('skip-sprites');
        $pages = $input->getOption('pages')
            ? explode(',', $input->getOption('pages'))
            : self::PAGES;

        $created = 0;
        $skipped = 0;
        $spriteCount = 0;
        $seenNames = [];
        $batchCount = 0;

        foreach ($pages as $page) {
            $page = trim($page);
            $url = self::BASE_URL . $page . '.shtml';
            $io->section("Fetching: $url");

            $html = $this->fetchPage($url);
            if (!$html) {
                $io->warning("Failed to fetch $url, skipping");
                continue;
            }

            $monsters = $this->parsePage($html, $page, $io);
            $io->text(sprintf('Found %d monsters', \count($monsters)));

            foreach ($monsters as $data) {
                $dedupKey = $data['name'] . '|' . $data['hp'] . '|' . $data['atk'];
                if (isset($seenNames[$dedupKey])) {
                    continue;
                }
                $seenNames[$dedupKey] = true;

                $existing = $this->repo->findOneBy(['name' => $data['name']]);
                if ($existing) {
                    $existingLocation = $existing->getLocation() ?? '';
                    if ($data['location'] && !str_contains($existingLocation, $data['location'])) {
                        $merged = $existingLocation ? $existingLocation . ', ' . $data['location'] : $data['location'];
                        $existing->setLocation($merged);
                    }
                    $skipped++;
                    continue;
                }

                $monster = new Monster();
                $monster->setName($data['name']);
                $monster->setHp($data['hp']);
                $monster->setMaxHp($data['hp']);
                $monster->setMp($data['mp']);
                $monster->setMaxMp($data['mp']);
                $monster->setAtk($data['atk']);
                $monster->setDef($data['def']);
                $monster->setXp($data['exp']);
                $monster->setGold($data['gold']);
                $monster->setLocation($data['location']);
                $monster->setHit(95);
                $monster->setEva(5);
                $monster->setCri(4);
                $monster->setAgi(1);
                $monster->setLuk(1);
                $monster->setMaxTp(100);
                $monster->setLevel(1);

                if (!empty($data['special_attacks'])) {
                    $monster->setSpecialAttacks($data['special_attacks']);
                }
                if (!empty($data['items'])) {
                    $monster->setItemsDropped($data['items']);
                }

                $this->em->persist($monster);
                $batchCount++;

                if ($batchCount % self::BATCH_SIZE === 0) {
                    $this->em->flush();
                }

                if (!$skipSprites) {
                    if ($data['sprite_battle']) {
                        $spriteUrl = self::BASE_URL . $data['sprite_battle'];
                        if ($this->spriteManager->saveFromUrl($monster, 'battle', $spriteUrl)) {
                            $spriteCount++;
                        }
                    }
                    if ($data['sprite_dungeon']) {
                        $spriteUrl = self::BASE_URL . $data['sprite_dungeon'];
                        if ($this->spriteManager->saveFromUrl($monster, 'dungeon', $spriteUrl)) {
                            $spriteCount++;
                        }
                    }
                }

                $created++;
                $io->text("  + {$data['name']}");
            }
        }

        $this->em->flush();
        $this->em->clear();

        $io->success(sprintf(
            'Done! Created: %d, Skipped (duplicates): %d, Sprites downloaded: %d',
            $created, $skipped, $spriteCount
        ));

        return Command::SUCCESS;
    }

    private function fetchPage(string $url): ?string
    {
        try {
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 15,
                'headers' => ['User-Agent' => 'MonsterDatabase/1.0 (Lufia 2 fan project)'],
            ]);

            return $response->getContent();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<array{name: string, hp: int, mp: int, atk: int, def: int, exp: int, gold: int, location: ?string, special_attacks: array, items: array, sprite_battle: ?string, sprite_dungeon: ?string}>
     */
    private function parsePage(string $html, string $page, SymfonyStyle $io): array
    {
        libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $doc->loadHTML($html, LIBXML_NOWARNING);
        libxml_clear_errors();

        $xpath = new \DOMXPath($doc);
        $monsters = [];

        $tables = $xpath->query('//table');
        foreach ($tables as $table) {
            $rows = $xpath->query('.//tr', $table);
            if ($rows->length < 2) {
                continue;
            }

            $firstRow = $rows->item(0);
            $headerText = strtolower(trim($firstRow->textContent));
            if (!str_contains($headerText, 'hp') && !str_contains($headerText, 'exp')) {
                continue;
            }

            $headers = [];
            $headerCells = $xpath->query('.//td|.//th', $firstRow);
            foreach ($headerCells as $i => $cell) {
                $headers[$i] = strtolower(trim($cell->textContent));
            }

            for ($r = 1; $r < $rows->length; $r++) {
                $row = $rows->item($r);
                $cells = $xpath->query('.//td', $row);
                if ($cells->length < 4) {
                    continue;
                }

                $monster = $this->parseRow($cells, $headers, $xpath, $page);
                if ($monster && $monster['name'] !== '') {
                    $monsters[] = $monster;
                }
            }
        }

        return $monsters;
    }

    private function parseRow(\DOMNodeList $cells, array $headers, \DOMXPath $xpath, string $page): ?array
    {
        $data = [
            'name' => '',
            'hp' => 0,
            'mp' => 0,
            'atk' => 0,
            'def' => 0,
            'exp' => 0,
            'gold' => 0,
            'location' => null,
            'special_attacks' => [],
            'items' => [],
            'sprite_battle' => null,
            'sprite_dungeon' => null,
        ];

        foreach ($cells as $i => $cell) {
            $text = trim($cell->textContent);
            $header = $headers[$i] ?? '';

            $imgs = $xpath->query('.//img', $cell);
            if ($imgs->length > 0) {
                $src = $imgs->item(0)->getAttribute('src');
                if ($src) {
                    $src = ltrim($src, './');
                    if (str_contains($header, 'dungeon') || str_contains($header, 'walking') || ($i === 1 && $imgs->length > 0 && !$data['sprite_dungeon'])) {
                        $data['sprite_dungeon'] = $src;
                        continue;
                    } elseif (str_contains($header, 'battle') || str_contains($header, 'fighting') || ($i === 2 && !$data['sprite_battle'])) {
                        $data['sprite_battle'] = $src;
                        continue;
                    }
                }
            }

            if (str_contains($header, 'monster') || str_contains($header, 'name') || str_contains($header, 'enemy')) {
                $data['name'] = $text;
            } elseif ($header === '' && $i === 0 && $text !== '' && !is_numeric($text)) {
                $data['name'] = $text;
            } elseif (str_contains($header, 'hp') && str_contains($header, 'mp')) {
                $this->parseSlashPair($text, $data, 'hp', 'mp');
            } elseif (str_contains($header, 'atk') && str_contains($header, 'def')) {
                $this->parseSlashPair($text, $data, 'atk', 'def');
            } elseif ($header === 'hp') {
                $data['hp'] = $this->parseInt($text);
            } elseif ($header === 'mp') {
                $data['mp'] = $this->parseInt($text);
            } elseif ($header === 'atk' || $header === 'attack') {
                $data['atk'] = $this->parseInt($text);
            } elseif ($header === 'def' || $header === 'defense') {
                $data['def'] = $this->parseInt($text);
            } elseif ($header === 'exp' || $header === 'experience') {
                $data['exp'] = $this->parseInt($text);
            } elseif ($header === 'gold' || $header === 'gp') {
                $data['gold'] = $this->parseInt($text);
            } elseif (str_contains($header, 'special') || str_contains($header, 'attack') && !str_contains($header, 'atk')) {
                if ($text !== '' && strtolower($text) !== 'none') {
                    $data['special_attacks'] = array_map('trim', explode(',', $text));
                }
            } elseif (str_contains($header, 'item') || str_contains($header, 'drop')) {
                if ($text !== '' && strtolower($text) !== 'none') {
                    $data['items'] = array_map('trim', preg_split('/[,;]/', $text));
                }
            } elseif (str_contains($header, 'location') || str_contains($header, 'area') || str_contains($header, 'where')) {
                $data['location'] = $text !== '' ? $text : null;
            }
        }

        if ($data['name'] === '') {
            $data['name'] = trim($cells->item(0)->textContent);
        }

        return $data['name'] !== '' ? $data : null;
    }

    private function parseSlashPair(string $text, array &$data, string $key1, string $key2): void
    {
        if (str_contains($text, '/')) {
            $parts = explode('/', $text);
            $data[$key1] = $this->parseInt($parts[0] ?? '0');
            $data[$key2] = $this->parseInt($parts[1] ?? '0');
        } else {
            $data[$key1] = $this->parseInt($text);
        }
    }

    private function parseInt(string $text): int
    {
        return (int) preg_replace('/[^0-9-]/', '', $text);
    }
}
