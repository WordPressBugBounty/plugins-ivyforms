<?php

namespace IvyForms\Common\Helpers;

/**
 * Lets add-ons adjust a confirmation or notification message right before it is stored.
 */
class MessageBeforeSaveFilter
{
    public static function confirmation(string $message, int $formId): string
    {
        /**
         * Filters a confirmation message before it is stored.
         *
         * @since 1.7.0
         *
         * Arguments:
         * - string $message Message HTML from the editor.
         * - int $formId Owning form ID.
         */
        $filtered = apply_filters('ivyforms/confirmation/message_before_save', $message, $formId);

        return is_string($filtered) ? $filtered : $message;
    }

    public static function notification(string $message, int $formId): string
    {
        /**
         * Filters a notification message before it is stored.
         *
         * @since 1.7.0
         *
         * Arguments:
         * - string $message Message HTML from the editor.
         * - int $formId Owning form ID.
         */
        $filtered = apply_filters('ivyforms/notification/message_before_save', $message, $formId);

        return is_string($filtered) ? $filtered : $message;
    }
}
