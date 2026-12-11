<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Field;

use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Field\DynamicChoicesSettings;
use WP_Post;
use WP_Term;

/**
 * Reads public post types, taxonomies, and their live choice rows.
 */
class DynamicChoicesCatalog
{
    private const QUERY_LIMIT = 500;

    /** @var array<string, array<int, array<string, mixed>>> */
    private static $choiceCache = [];

    /**
     * @var array<int, string>
     */
    private const EXCLUDED_POST_TYPES = [
        'attachment',
        'revision',
        'nav_menu_item',
        'custom_css',
        'customize_changeset',
        'oembed_cache',
        'user_request',
        'wp_block',
        'wp_template',
        'wp_template_part',
        'wp_navigation',
        'wp_global_styles',
        'wp_font_family',
        'wp_font_face',
    ];

    /**
     * @var array<int, string>
     */
    private const EXCLUDED_TAXONOMIES = [
        'nav_menu',
        'link_category',
        'post_format',
        'wp_pattern_category',
        'wp_theme',
        'wp_template_part_area',
    ];

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function listPostTypes(): array
    {
        return $this->listPublicObjects('post_type', self::EXCLUDED_POST_TYPES, ['post', 'page']);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function listTaxonomies(): array
    {
        return $this->listPublicObjects('taxonomy', self::EXCLUDED_TAXONOMIES, ['category', 'post_tag']);
    }

    /**
     * @return array<int, array{id: int, label: string, value: string, isDefault: bool, position: int}>
     */
    public function getChoices(string $source, string $target): array
    {
        $settings = $this->settingsFor($source, $target);
        if (!$settings->isActive()) {
            return [];
        }

        $cacheKey = $settings->getSource() . ':' . $settings->getTarget();
        if (isset(self::$choiceCache[$cacheKey])) {
            return self::$choiceCache[$cacheKey];
        }

        $choices = $settings->getSource() === DynamicChoicesSettings::SOURCE_POST_TYPE
            ? $this->choicesFromPostType($settings->getTarget())
            : $this->choicesFromTaxonomy($settings->getTarget());

        $filtered = apply_filters(
            'ivyforms/dynamic_choices/choices',
            $choices,
            $settings->getSource(),
            $settings->getTarget()
        );
        self::$choiceCache[$cacheKey] = is_array($filtered) ? $filtered : $choices;

        return self::$choiceCache[$cacheKey];
    }

    private function settingsFor(string $source, string $target): DynamicChoicesSettings
    {
        $postType = $source === DynamicChoicesSettings::SOURCE_POST_TYPE ? $target : '';
        $taxonomy = $source === DynamicChoicesSettings::SOURCE_TAXONOMY ? $target : '';

        return new DynamicChoicesSettings($source, $postType, $taxonomy);
    }

    /**
     * @param array<int, string> $excluded
     * @param array<int, string> $priority
     * @return array<int, array{value: string, label: string}>
     */
    private function listPublicObjects(string $kind, array $excluded, array $priority): array
    {
        $objects = $kind === 'post_type'
            ? get_post_types(['public' => true], 'objects')
            : get_taxonomies(['public' => true], 'objects');

        $items = [];
        foreach ($objects as $name => $object) {
            $slug = (string) $name;
            if (in_array($slug, $excluded, true)) {
                continue;
            }

            $items[] = [
                'value' => $slug,
                'label' => $this->objectLabel($object, $slug),
            ];
        }

        usort(
            $items,
            function (array $left, array $right) use ($priority): int {
                return $this->compareSources($left, $right, $priority);
            }
        );

        return $items;
    }

    /**
     * @param object $object
     */
    private function objectLabel($object, string $slug): string
    {
        $name = '';
        if (isset($object->labels->name)) {
            $name = (string) $object->labels->name;
        }

        return $name !== '' ? $name : $slug;
    }

    /**
     * @param array{value: string, label: string} $left
     * @param array{value: string, label: string} $right
     * @param array<int, string> $priority
     */
    private function compareSources(array $left, array $right, array $priority): int
    {
        $leftRank = $this->sourceRank($left['value'], $priority);
        $rightRank = $this->sourceRank($right['value'], $priority);
        if ($leftRank !== $rightRank) {
            return $leftRank <=> $rightRank;
        }

        return strcasecmp($left['label'], $right['label']);
    }

    /**
     * @param array<int, string> $priority
     */
    private function sourceRank(string $value, array $priority): int
    {
        $rank = array_search($value, $priority, true);

        return $rank === false ? 99 : (int) $rank;
    }

    /**
     * @return array<int, array{id: int, label: string, value: string, isDefault: bool, position: int}>
     */
    private function choicesFromPostType(string $postType): array
    {
        if (!$this->slugIsListed($postType, $this->listPostTypes())) {
            return [];
        }

        $posts = get_posts([
            'post_type' => $postType,
            'post_status' => 'publish',
            'posts_per_page' => $this->queryLimit(DynamicChoicesSettings::SOURCE_POST_TYPE, $postType),
            'orderby' => 'title',
            'order' => 'ASC',
            'no_found_rows' => true,
            'suppress_filters' => false,
        ]);

        return $this->choicesFromPosts($posts);
    }

    /**
     * @param array<int, mixed> $posts
     * @return array<int, array{id: int, label: string, value: string, isDefault: bool, position: int}>
     */
    private function choicesFromPosts(array $posts): array
    {
        $choices = [];
        $position = 1;
        foreach ($posts as $post) {
            if (!$post instanceof WP_Post) {
                continue;
            }

            $choices[] = $this->choice((int) $post->ID, get_the_title($post), $position);
            $position++;
        }

        return $choices;
    }

    /**
     * @return array<int, array{id: int, label: string, value: string, isDefault: bool, position: int}>
     */
    private function choicesFromTaxonomy(string $taxonomy): array
    {
        if (!$this->slugIsListed($taxonomy, $this->listTaxonomies())) {
            return [];
        }

        $terms = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => false,
            'number' => $this->queryLimit(DynamicChoicesSettings::SOURCE_TAXONOMY, $taxonomy),
            'orderby' => 'name',
            'order' => 'ASC',
        ]);

        if (is_wp_error($terms) || !is_array($terms)) {
            return [];
        }

        return $this->choicesFromTerms($terms);
    }

    /**
     * @param array<int, mixed> $terms
     * @return array<int, array{id: int, label: string, value: string, isDefault: bool, position: int}>
     */
    private function choicesFromTerms(array $terms): array
    {
        $choices = [];
        $position = 1;
        foreach ($terms as $term) {
            if (!$term instanceof WP_Term) {
                continue;
            }

            $choices[] = $this->choice((int) $term->term_id, (string) $term->name, $position);
            $position++;
        }

        return $choices;
    }

    /**
     * @param array<int, array{value: string, label: string}> $items
     */
    private function slugIsListed(string $slug, array $items): bool
    {
        foreach ($items as $item) {
            if ($item['value'] === $slug) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{id: int, label: string, value: string, isDefault: bool, position: int}
     */
    private function choice(int $id, string $label, int $position): array
    {
        return [
            'id' => $id,
            'label' => $this->plainLabel($label),
            'value' => (string) $id,
            'isDefault' => false,
            'position' => $position,
        ];
    }

    /**
     * Titles and term names come HTML-encoded (e.g. &#8217;, &amp;). Options are shown as text and
     * entries store the label, so it is kept as plain text.
     */
    private function plainLabel(string $label): string
    {
        $plain = trim(html_entity_decode(wp_strip_all_tags($label), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $plain !== '' ? $plain : BackendStrings::getNewFormStrings()['dynamic_choices_no_title'];
    }

    private function queryLimit(string $source, string $target): int
    {
        $limit = (int) apply_filters('ivyforms/dynamic_choices/query_limit', self::QUERY_LIMIT, $source, $target);

        return max(1, min(2000, $limit));
    }
}
