<?php

declare(strict_types=1);

namespace App\Dto\Person;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class PersonBatchRequestDto
{
    public function __construct(
        /**
         * @var list<int>
         */
        #[Assert\All([new Assert\Positive()])]
        public array $ids = [],
    ) {
    }
}
