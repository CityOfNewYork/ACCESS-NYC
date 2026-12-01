<?php

namespace Wpae\App\Controller;

use Wpae\Controller\BaseController;
use Wpae\Http\JsonResponse;
use Wpae\Http\Request;

class ExportController extends BaseController
{
    public function getAction(Request $request)
    {
        return new JsonResponse(null);
    }
}
