<?php

namespace App\Helper;

class Utils
{
    /**
     * @param string $string
     * @return string camelCase
     */
    public static function snake_to_camel(string $string): string
    {
        return lcfirst(str_replace('_', '', ucwords($string, '_')));
    }

}