<?php

namespace App\Trait;

use App\Helper\Utils;

trait Hydrator
{
    /**
     * @param object|array $data
     * @return void
     */
    public function hydrate(object|array $data=[]): void
    {
        foreach($data as $key => $value)
        {
            $method = $this->checkPotentialMethod($key);
            if(isset($method))
            {
                if(empty($value)) continue;

                if (is_string($value)) {
                    $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                }

                $this->$method($value);
            }
        }
    }

    /**
     * @param string $potential_method
     * @return string|null
     */
    private function checkPotentialMethod(string $potential_method): string|null
    {
        $first_method_type = Utils::snake_to_camel('set'.ucfirst($potential_method));
        if(method_exists($this, $first_method_type)) return $first_method_type;

        $second_method_type = Utils::snake_to_camel('add'.ucfirst($potential_method));
        if(method_exists($this, $second_method_type)) return $second_method_type;

        return null;
    }

}