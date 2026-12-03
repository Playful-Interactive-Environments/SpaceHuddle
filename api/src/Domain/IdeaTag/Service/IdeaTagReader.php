<?php

namespace App\Domain\IdeaTag\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all idea_tags for one task.
 */
class IdeaTagReader
{
    use ServiceReaderTrait;
    use IdeaTagServiceTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     *
     * @param array $data Data to be verified.
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validateRead($data);
    }
}
