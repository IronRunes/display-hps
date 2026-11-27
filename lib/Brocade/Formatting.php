<?php

namespace Loom73\Brocade;

use RuntimeException;

final class Formatting
{
    /**
     * Render plain text containing *bold* and _italic_ markers.
     *
     * Input HTML is escaped. Line breaks become <br> elements.
     * Formatting markers must open and close on the same line.
     */
    public static function renderBasic(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        $escaped = htmlspecialchars(
            $text,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $html = self::renderInline($escaped);

        return nl2br($html, false);
    }

    /**
     * Process already escaped text.
     *
     * Each matched block is rendered independently, allowing
     * properly nested bold and italic without crossing HTML tags.
     */
    private static function renderInline(string $text): string
    {
        $html = preg_replace_callback(
            '~\*([^*\r\n]+)\*|_([^_\r\n]+)_~u',
            static function (array $matches): string {
                $marker = $matches[0][0];

                if ($marker === '*'):
                    $content = $matches[1];
                    $tag = 'strong';
                else:
                    $content = $matches[2];
                    $tag = 'em';
                endif;

                // Preserve markers containing only whitespace.
                if (trim($content) === ''):
                    return $matches[0];
                endif;

                $content = self::renderInline($content);

                return '<' . $tag . '>'
                    . $content
                    . '</' . $tag . '>';
            },
            $text
        );

        if ($html === null):
            throw new RuntimeException(
                'Elaborazione della formattazione non riuscita: '
                . preg_last_error_msg()
            );
        endif;

        return $html;
    }
}