<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Validates the sprite-sheet meta payload (rpg.actor base fields + `animations` map).
 * Returns null when valid, or a human-readable error string otherwise.
 */
final class SpriteMetaValidator
{
    public const int MAX_DIMENSION = 4096;
    public const int MIN_ANIMATION_SPEED_MS = 50;
    public const int MAX_ANIMATION_SPEED_MS = 2000;
    public const int MAX_ROWS = 15;
    public const int MAX_FRAMES_PER_ANIMATION = 16;

    public function validate(array $meta): ?string
    {
        foreach (['frameWidth', 'frameHeight', 'columns', 'rows'] as $field) {
            if (!isset($meta[$field])) {
                continue;
            }
            if (!\is_int($meta[$field]) || $meta[$field] < 1 || $meta[$field] > self::MAX_DIMENSION) {
                return sprintf('"%s" must be an integer between 1 and %d', $field, self::MAX_DIMENSION);
            }
        }

        if (isset($meta['animationSpeed'])) {
            if (!\is_int($meta['animationSpeed'])
                || $meta['animationSpeed'] < self::MIN_ANIMATION_SPEED_MS
                || $meta['animationSpeed'] > self::MAX_ANIMATION_SPEED_MS
            ) {
                return sprintf(
                    '"animationSpeed" must be an integer between %d and %d (ms)',
                    self::MIN_ANIMATION_SPEED_MS,
                    self::MAX_ANIMATION_SPEED_MS,
                );
            }
        }

        if (isset($meta['animations'])) {
            return $this->validateAnimations($meta['animations']);
        }

        return null;
    }

    private function validateAnimations(mixed $animations): ?string
    {
        if (!\is_array($animations)) {
            return '"animations" must be an object keyed by animation name';
        }

        foreach ($animations as $name => $anim) {
            if (!\is_string($name) || $name === '') {
                return 'Animation names must be non-empty strings';
            }
            if (!\is_array($anim)) {
                return sprintf('Animation "%s" must be an object', $name);
            }
            if (isset($anim['row']) && (!\is_int($anim['row']) || $anim['row'] < 0 || $anim['row'] > self::MAX_ROWS)) {
                return sprintf('Animation "%s": "row" must be an integer between 0 and %d', $name, self::MAX_ROWS);
            }
            if (isset($anim['frames']) && (!\is_int($anim['frames']) || $anim['frames'] < 1 || $anim['frames'] > self::MAX_FRAMES_PER_ANIMATION)) {
                return sprintf('Animation "%s": "frames" must be an integer between 1 and %d', $name, self::MAX_FRAMES_PER_ANIMATION);
            }
            if (isset($anim['speed'])
                && (!\is_int($anim['speed'])
                    || $anim['speed'] < self::MIN_ANIMATION_SPEED_MS
                    || $anim['speed'] > self::MAX_ANIMATION_SPEED_MS)
            ) {
                return sprintf(
                    'Animation "%s": "speed" must be an integer between %d and %d',
                    $name,
                    self::MIN_ANIMATION_SPEED_MS,
                    self::MAX_ANIMATION_SPEED_MS,
                );
            }
            if (isset($anim['loop']) && !\is_bool($anim['loop'])) {
                return sprintf('Animation "%s": "loop" must be a boolean', $name);
            }
        }

        return null;
    }
}
