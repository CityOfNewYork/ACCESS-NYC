<?php

namespace Wpae\App\Controller;

use Wpae\Controller\BaseController;
use Wpae\Http\JsonResponse;
use Wpae\Http\Request;

class GoogleCategoriesController extends BaseController
{
    // Google's category list ships with WP All Export Pro; the locked panel shows one placeholder entry instead.
    public function getAction(Request $request)
    {
        if ($request->get('parent') && !$request->get('search')) {
            return new JsonResponse(array());
        }

        return new JsonResponse(array(
            'name' => 'Root',
            'children' => array(
                array(
                    'name' => __('Available in WP All Export Pro', 'wp-all-export'),
                    'hasChildren' => '0',
                    'parentName' => null,
                    'id' => '0',
                    'opened' => false,
                    'visible' => true
                )
            )
        ));
    }
}
