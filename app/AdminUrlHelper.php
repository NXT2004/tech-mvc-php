<?php

class AdminUrlHelper
{
    /**
     * Build a return URL while dropping null and empty-string params.
     * @param string $base
     * @param array $params
     * @return string
     */
    public static function buildReturnUrl($base, array $params)
    {
        $query = http_build_query(array_filter($params, static function ($value) {
            return $value !== null && $value !== '';
        }));

        return $query ? ($base . '?' . $query) : $base;
    }
}
