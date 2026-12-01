<?php

namespace Wpae\App\Service\VariationOptions;


interface VariationOptionsInterface
{
    public function preProcessPost(\WP_Post $entry);
}