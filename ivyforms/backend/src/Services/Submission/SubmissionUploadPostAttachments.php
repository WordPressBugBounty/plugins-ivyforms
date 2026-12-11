<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Repository\Media\PostAttachmentUsageRepositoryInterface;

/**
 * Keeps the Media Library attachments of deleted entries that a post still uses, so a permanent
 * entry delete ({@see SubmissionUploadCleaner}) does not take a post's image with it. Pro Post
 * Creation sets the uploaded image as the created post's featured image and attaches it to that post.
 * What "uses" means is up to {@see PostAttachmentUsageRepositoryInterface}.
 */
final class SubmissionUploadPostAttachments
{
    /**
     * Attachment IDs per lookup, so one `IN` list stays bounded.
     */
    private const CHUNK_SIZE = 50;

    private PostAttachmentUsageRepositoryInterface $usageRepository;

    public function __construct(PostAttachmentUsageRepositoryInterface $usageRepository)
    {
        $this->usageRepository = $usageRepository;
    }

    /**
     * @param array<string, int> $files Real file path => attachment ID, 0 for a plain file
     * @return array<string, int> The same files without the attachments a post uses
     */
    public function withoutUsedByPosts(array $files): array
    {
        $used = $this->usedByPosts(array_values(array_unique(array_filter($files))));

        return array_filter($files, static function (int $attachmentId) use ($used): bool {
            return !isset($used[$attachmentId]);
        });
    }

    /**
     * @param list<int> $attachmentIds
     * @return array<int, true>
     */
    private function usedByPosts(array $attachmentIds): array
    {
        $used = [];
        foreach (array_chunk($attachmentIds, self::CHUNK_SIZE) as $chunk) {
            try {
                $found = $this->usageRepository->findUsedByPosts($chunk);
            } catch (QueryExecutionException $e) {
                // When the lookup fails, keep every attachment of the chunk rather than guess.
                $found = $chunk;
            }

            foreach ($found as $attachmentId) {
                $used[$attachmentId] = true;
            }
        }

        return $used;
    }
}
