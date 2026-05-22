<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Traits\SecureResponse;
use Illimi\Academics\Requests\BulkPromotionRequest;
use Illimi\Academics\Services\PromotionService;

class PromotionController extends BaseController
{
    use SecureResponse;

    public function __construct(
        protected PromotionService $service,
        protected CoreJsonResponse $response
    ) {
    }

    public function bulk(BulkPromotionRequest $request)
    {
        $result = $this->service->bulkPromote($request->validated());

        return $this->respondWithSecurity($result, 'Students promoted successfully');
    }
}

