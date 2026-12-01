<?php

namespace Wpae\App\Service\VariationOptions;

class VariationOptions implements VariationOptionsInterface
{
    public function preProcessPost(\WP_Post $entry)
    {
        return $entry;
    }
}
