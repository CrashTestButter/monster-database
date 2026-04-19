<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:split-sprite-map',
    description: 'Split a sprite map PNG into individual sprite files',
)]
class SplitSpriteMapCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'Path to the sprite map PNG')
            ->addOption('frame-width', 'fw', InputOption::VALUE_REQUIRED, 'Width of each frame in pixels')
            ->addOption('frame-height', 'fh', InputOption::VALUE_REQUIRED, 'Height of each frame in pixels')
            ->addOption('columns', 'c', InputOption::VALUE_OPTIONAL, 'Number of columns (auto-detected from image width if omitted)')
            ->addOption('rows', 'r', InputOption::VALUE_OPTIONAL, 'Number of rows (auto-detected from image height if omitted)')
            ->addOption('padding', 'p', InputOption::VALUE_OPTIONAL, 'Padding between frames in pixels', '0')
            ->addOption('margin', 'm', InputOption::VALUE_OPTIONAL, 'Margin around the entire sheet in pixels', '0')
            ->addOption('output', 'o', InputOption::VALUE_OPTIONAL, 'Output directory', null)
            ->addOption('prefix', null, InputOption::VALUE_OPTIONAL, 'Filename prefix for output files', 'sprite')
            ->addOption('skip-empty', null, InputOption::VALUE_NONE, 'Skip frames that are fully transparent')
            ->addOption('preview', null, InputOption::VALUE_NONE, 'Generate an HTML preview of the grid before splitting')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would be extracted without writing files')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!\extension_loaded('gd')) {
            $io->error('The GD extension is required. Install it with: docker-php-ext-install gd');
            return Command::FAILURE;
        }

        $filePath = $input->getArgument('file');
        if (!file_exists($filePath)) {
            $io->error("File not found: $filePath");
            return Command::FAILURE;
        }

        $imageInfo = getimagesize($filePath);
        if (!$imageInfo) {
            $io->error('Not a valid image file.');
            return Command::FAILURE;
        }

        $imgWidth = $imageInfo[0];
        $imgHeight = $imageInfo[1];
        $io->text(sprintf('Image: %dx%d pixels', $imgWidth, $imgHeight));

        $padding = (int) $input->getOption('padding');
        $margin = (int) $input->getOption('margin');

        $frameWidth = $input->getOption('frame-width');
        $frameHeight = $input->getOption('frame-height');

        if (!$frameWidth || !$frameHeight) {
            $detected = $this->detectFrameSize($imgWidth, $imgHeight, $margin, $padding);
            if (!$detected) {
                $io->error('Cannot auto-detect frame size. Please provide --frame-width and --frame-height.');
                return Command::FAILURE;
            }
            $frameWidth = (int) ($frameWidth ?: $detected['width']);
            $frameHeight = (int) ($frameHeight ?: $detected['height']);
            $io->text(sprintf('Auto-detected frame size: %dx%d', $frameWidth, $frameHeight));
        } else {
            $frameWidth = (int) $frameWidth;
            $frameHeight = (int) $frameHeight;
        }

        $usableWidth = $imgWidth - (2 * $margin);
        $usableHeight = $imgHeight - (2 * $margin);

        $columns = $input->getOption('columns')
            ? (int) $input->getOption('columns')
            : (int) floor(($usableWidth + $padding) / ($frameWidth + $padding));

        $rows = $input->getOption('rows')
            ? (int) $input->getOption('rows')
            : (int) floor(($usableHeight + $padding) / ($frameHeight + $padding));

        $totalFrames = $columns * $rows;
        $io->text(sprintf('Grid: %d columns x %d rows = %d frames', $columns, $rows, $totalFrames));
        $io->text(sprintf('Frame: %dx%d, padding: %dpx, margin: %dpx', $frameWidth, $frameHeight, $padding, $margin));

        $source = $this->loadImage($filePath, $imageInfo[2]);
        if (!$source) {
            $io->error('Failed to load image.');
            return Command::FAILURE;
        }

        if ($input->getOption('preview')) {
            $previewPath = $this->generatePreview($filePath, $source, $columns, $rows, $frameWidth, $frameHeight, $padding, $margin);
            $io->success("Preview generated: $previewPath");
            $io->text('Open in a browser to verify the grid before splitting.');

            if (!$io->confirm('Continue with extraction?', true)) {
                imagedestroy($source);
                return Command::SUCCESS;
            }
        }

        $skipEmpty = $input->getOption('skip-empty');
        $dryRun = $input->getOption('dry-run');
        $prefix = $input->getOption('prefix');

        $outputDir = $input->getOption('output') ?? \dirname($filePath) . '/split';
        if (!$dryRun && !is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $extracted = 0;
        $skipped = 0;
        $index = 1;

        for ($row = 0; $row < $rows; $row++) {
            for ($col = 0; $col < $columns; $col++) {
                $sx = $margin + $col * ($frameWidth + $padding);
                $sy = $margin + $row * ($frameHeight + $padding);

                $frame = imagecreatetruecolor($frameWidth, $frameHeight);
                imagesavealpha($frame, true);
                imagefill($frame, 0, 0, imagecolorallocatealpha($frame, 0, 0, 0, 127));

                imagecopy($frame, $source, 0, 0, $sx, $sy, $frameWidth, $frameHeight);

                if ($skipEmpty && $this->isFullyTransparent($frame, $frameWidth, $frameHeight)) {
                    $io->text(sprintf('  [%d] row %d, col %d - empty, skipping', $index, $row, $col));
                    imagedestroy($frame);
                    $skipped++;
                    $index++;
                    continue;
                }

                $filename = sprintf('%s_%03d.png', $prefix, $index);
                $outPath = $outputDir . '/' . $filename;

                if ($dryRun) {
                    $io->text(sprintf('  [%d] row %d, col %d → %s', $index, $row, $col, $filename));
                } else {
                    imagepng($frame, $outPath, 9);
                    $io->text(sprintf('  [%d] %s', $index, $filename));
                }

                imagedestroy($frame);
                $extracted++;
                $index++;
            }
        }

        imagedestroy($source);

        $action = $dryRun ? 'Would extract' : 'Extracted';
        $io->success(sprintf('%s: %d sprites, skipped: %d empty. Output: %s', $action, $extracted, $skipped, $outputDir));

        return Command::SUCCESS;
    }

    private function loadImage(string $path, int $type): ?\GdImage
    {
        return match ($type) {
            IMAGETYPE_PNG => imagecreatefrompng($path) ?: null,
            IMAGETYPE_JPEG => imagecreatefromjpeg($path) ?: null,
            IMAGETYPE_WEBP => imagecreatefromwebp($path) ?: null,
            IMAGETYPE_GIF => imagecreatefromgif($path) ?: null,
            default => null,
        };
    }

    /**
     * @return array{width: int, height: int}|null
     */
    private function detectFrameSize(int $imgWidth, int $imgHeight, int $margin, int $padding): ?array
    {
        $usableW = $imgWidth - (2 * $margin);
        $usableH = $imgHeight - (2 * $margin);

        $commonSizes = [128, 96, 64, 48, 32, 24, 16];

        foreach ($commonSizes as $size) {
            $fitW = ($usableW + $padding) % ($size + $padding) === 0;
            $fitH = ($usableH + $padding) % ($size + $padding) === 0;

            if ($fitW && $fitH) {
                return ['width' => $size, 'height' => $size];
            }
        }

        // Try non-square: common RPG Maker battler sizes
        $commonPairs = [[48, 48], [64, 64], [96, 96], [48, 64], [32, 48]];
        foreach ($commonPairs as [$w, $h]) {
            $fitW = ($usableW + $padding) % ($w + $padding) === 0;
            $fitH = ($usableH + $padding) % ($h + $padding) === 0;

            if ($fitW && $fitH) {
                return ['width' => $w, 'height' => $h];
            }
        }

        return null;
    }

    private function isFullyTransparent(\GdImage $image, int $width, int $height): bool
    {
        for ($y = 0; $y < $height; $y += 4) {
            for ($x = 0; $x < $width; $x += 4) {
                $rgba = imagecolorat($image, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                if ($alpha < 127) {
                    return false;
                }
            }
        }
        return true;
    }

    private function generatePreview(
        string $originalPath,
        \GdImage $source,
        int $columns,
        int $rows,
        int $frameWidth,
        int $frameHeight,
        int $padding,
        int $margin,
    ): string {
        $previewDir = \dirname($originalPath);
        $baseName = pathinfo($originalPath, PATHINFO_FILENAME);
        $previewPath = $previewDir . '/' . $baseName . '_preview.html';

        // Encode image as base64 for self-contained HTML
        $imageData = base64_encode(file_get_contents($originalPath));
        $mimeType = image_type_to_mime_type(getimagesize($originalPath)[2]);

        $imgW = imagesx($source);
        $imgH = imagesy($source);

        // Build grid overlay rectangles
        $rects = '';
        $index = 1;
        for ($row = 0; $row < $rows; $row++) {
            for ($col = 0; $col < $columns; $col++) {
                $x = $margin + $col * ($frameWidth + $padding);
                $y = $margin + $row * ($frameHeight + $padding);
                $rects .= sprintf(
                    '<div class="frame" style="left:%dpx;top:%dpx;width:%dpx;height:%dpx;" title="Frame %d (row %d, col %d)"><span>%d</span></div>' . "\n",
                    $x, $y, $frameWidth, $frameHeight, $index, $row, $col, $index,
                );
                $index++;
            }
        }

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Sprite Map Preview - {$baseName}</title>
<style>
body { background: #1a1a2e; color: #e0e0f0; font-family: system-ui; margin: 2rem; }
h1 { font-size: 1.2rem; margin-bottom: 0.5rem; }
.info { color: #8888aa; font-size: 0.85rem; margin-bottom: 1rem; }
.container { position: relative; display: inline-block; }
.container img { display: block; image-rendering: pixelated; }
.frame {
    position: absolute;
    border: 2px solid rgba(124, 92, 191, 0.7);
    box-sizing: border-box;
    cursor: pointer;
    transition: border-color 0.1s;
}
.frame:hover {
    border-color: #9b7dd4;
    background: rgba(124, 92, 191, 0.15);
}
.frame span {
    position: absolute;
    top: 2px; left: 4px;
    font-size: 10px;
    color: rgba(255,255,255,0.6);
    pointer-events: none;
}
.scale-controls { margin-bottom: 1rem; }
.scale-controls button {
    background: #222240; color: #e0e0f0; border: 1px solid #333355;
    padding: 0.3rem 0.8rem; border-radius: 4px; cursor: pointer; margin-right: 0.3rem;
}
.scale-controls button:hover { border-color: #7c5cbf; }
.scale-controls button.active { background: #7c5cbf; }
</style>
</head>
<body>
<h1>Sprite Map Preview: {$baseName}</h1>
<div class="info">
    Image: {$imgW}x{$imgH}px | Grid: {$columns}x{$rows} | Frame: {$frameWidth}x{$frameHeight}px | Padding: {$padding}px | Margin: {$margin}px
</div>
<div class="scale-controls">
    <button onclick="setScale(1)">1x</button>
    <button onclick="setScale(2)" class="active">2x</button>
    <button onclick="setScale(3)">3x</button>
    <button onclick="setScale(4)">4x</button>
</div>
<div class="container" id="container" style="transform: scale(2); transform-origin: top left;">
    <img src="data:{$mimeType};base64,{$imageData}" width="{$imgW}" height="{$imgH}">
    {$rects}
</div>
<script>
function setScale(s) {
    document.getElementById('container').style.transform = 'scale(' + s + ')';
    document.querySelectorAll('.scale-controls button').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
}
</script>
</body>
</html>
HTML;

        file_put_contents($previewPath, $html);
        return $previewPath;
    }
}
