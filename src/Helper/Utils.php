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

    /**
     * @param array $row
     * @param array $mapping
     * @return array
     */
    public static function convertKeys(array $row, array $mapping): array
    {
        $converted = [];
        foreach ($row as $key => $value) {
            $newKey = $mapping[$key] ?? $key;
            $converted[$newKey] = $value;
        }
        return $converted;
    }
}