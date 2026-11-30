<?php

namespace Wpae\App\Controller;

use Wpae\Controller\BaseController;
use Wpae\Http\JsonResponse;
use Wpae\Http\Request;

class CategoriesController extends BaseController
{
    public function indexAction(Request $request)
    {
        return new JsonResponse(array(
            'id' => 0,
            'title' => 'Root',
            'children' => $this->getProductCategories(0)
        ));
    }

    private function getProductCategories($parent)
    {
        $children = array();

        foreach (\get_categories(array('taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => $parent)) as $term) {
            $children[] = array(
                'id' => $term->term_id,
                'title' => $term->name,
                'children' => $this->getProductCategories($term->term_id)
            );
        }

        return $children;
    }
}
