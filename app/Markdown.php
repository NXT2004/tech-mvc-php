<?php

class Markdown
{
    private static $parser = null;

    /**
     * Render safe HTML from Markdown input.
     * @param mixed $text
     * @return string
     */
    public static function toHtml($text)
    {
        return self::parser()->text((string)$text);
    }

    /**
     * Build the shared Parsedown instance lazily.
     * @return Parsedown
     */
    private static function parser()
    {
        if (self::$parser === null) {
            self::$parser = new Parsedown();
            if (method_exists(self::$parser, 'setSafeMode')) {
                self::$parser->setSafeMode(true);
            }
            if (method_exists(self::$parser, 'setBreaksEnabled')) {
                self::$parser->setBreaksEnabled(true);
            }
        }

        return self::$parser;
    }
}

if (!function_exists('markdown_to_html')) {
    /**
     * Transitional helper wrapper while views still call the legacy function.
     * @param mixed $text
     * @return string
     */
    function markdown_to_html($text)
    {
        return Markdown::toHtml($text);
    }
}
