<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Model\Preview;

/**
 * Previews render widget directives only: a single {{widget ...}} directive, nothing around it, so that a preview
 * request can't be used to render other directives ({{block}}, {{config}}, {{customvar}}...) or content.
 */
class DirectiveValidator
{
    public const MAX_ITEMS = 200;
    public const MAX_LENGTH = 65536;

    /**
     * Whether the value is a single widget directive
     *
     * @param mixed $directive
     */
    public function isValid(mixed $directive): bool
    {
        return is_string($directive)
            && strlen($directive) <= self::MAX_LENGTH
            // values with braces are url-encoded in the directive, so a widget directive contains no other brace
            && preg_match('/^\{\{widget\s[^{}]*\}\}$/s', trim($directive)) === 1;
    }

    /**
     * Whether the value is a valid preview id
     *
     * @param mixed $id
     */
    public function isValidId(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) === 1;
    }
}
