<?php

declare(strict_types=1);

namespace App\Dto\Person;

final readonly class AccountUpdateRequestDto
{
    public function __construct(
        public ?string $email = null,
        public ?string $currentPassword = null,
        public ?string $newPassword = null,
    ) {
    }
}
