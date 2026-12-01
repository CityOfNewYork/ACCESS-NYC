<?php

namespace Wpae\App\Service\VariationOptions;

use Wpae\App\Service\VariationOptions\VariationOptions as BasicVariationOptions;

class VariationOptionsFactory
{
    public function createVariationOptions($pmxeEdition)
    {
        switch ($pmxeEdition){
            case 'free':
                return new BasicVariationOptions();
                break;
            default:
                throw new \Exception('Unknown PMXE edition');
        }
    }
}