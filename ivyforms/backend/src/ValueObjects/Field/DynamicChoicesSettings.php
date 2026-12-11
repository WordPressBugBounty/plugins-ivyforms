<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\ValueObjects\Field;

/**
 * Source configuration for choice fields populated from WordPress content.
 */
final class DynamicChoicesSettings
{
    public const SOURCE_OFF = 'off';
    public const SOURCE_POST_TYPE = 'post_type';
    public const SOURCE_TAXONOMY = 'taxonomy';

    private string $source;
    private string $postType;
    private string $taxonomy;

    public function __construct(string $source, string $postType, string $taxonomy)
    {
        $this->source = self::normalizeSource($source);
        $this->postType = self::normalizeSlug($postType);
        $this->taxonomy = self::normalizeSlug($taxonomy);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromFieldData(array $data): self
    {
        return new self(
            isset($data['dynamicChoicesSource']) ? (string) $data['dynamicChoicesSource'] : self::SOURCE_OFF,
            isset($data['dynamicChoicesPostType']) ? (string) $data['dynamicChoicesPostType'] : '',
            isset($data['dynamicChoicesTaxonomy']) ? (string) $data['dynamicChoicesTaxonomy'] : ''
        );
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getPostType(): string
    {
        return $this->postType;
    }

    public function getTaxonomy(): string
    {
        return $this->taxonomy;
    }

    public function isActive(): bool
    {
        if ($this->source === self::SOURCE_POST_TYPE) {
            return $this->postType !== '';
        }

        if ($this->source === self::SOURCE_TAXONOMY) {
            return $this->taxonomy !== '';
        }

        return false;
    }

    public function getTarget(): string
    {
        if ($this->source === self::SOURCE_POST_TYPE) {
            return $this->postType;
        }

        if ($this->source === self::SOURCE_TAXONOMY) {
            return $this->taxonomy;
        }

        return '';
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'dynamicChoicesSource'   => $this->source,
            'dynamicChoicesPostType' => $this->postType,
            'dynamicChoicesTaxonomy' => $this->taxonomy,
        ];
    }

    private static function normalizeSource(string $source): string
    {
        if (
            $source === self::SOURCE_POST_TYPE
            || $source === self::SOURCE_TAXONOMY
            || $source === self::SOURCE_OFF
        ) {
            return $source;
        }

        return self::SOURCE_OFF;
    }

    /**
     * @param mixed $value
     */
    private static function normalizeSlug($value): string
    {
        $slug = strtolower(trim((string) $value));
        $normalized = preg_replace('/[^a-z0-9_-]/', '', $slug);

        return is_string($normalized) ? $normalized : '';
    }
}
