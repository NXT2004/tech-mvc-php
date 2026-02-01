<?php

require_once __DIR__ . '/libraries/Parsedown.php';

/**
 * Simple Markdown helper to render safe HTML across views.
 */
function markdown_to_html($text)
{
    static $parser = null;

    if ($parser === null) {
        $parser = new Parsedown();
        if (method_exists($parser, 'setSafeMode')) {
            $parser->setSafeMode(true);
        }
        if (method_exists($parser, 'setBreaksEnabled')) {
            $parser->setBreaksEnabled(true);
        }
    }

    return $parser->text((string) $text);
}
