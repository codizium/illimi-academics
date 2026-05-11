<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Illimi\Academics\Requests\BulkPromotionRequest;
use Illimi\Academics\Services\PromotionService;

class PromotionController extends BaseController
{
    public function __construct(
        protected PromotionService $service,
        protected CoreJsonResponse $response
    ) {
    }

    public function bulk(BulkPromotionRequest $request)
    {
        $result = $this->service->bulkPromote($request->validated());

        return $this->response->success($result, 'Students promoted successfully');
    }
}

