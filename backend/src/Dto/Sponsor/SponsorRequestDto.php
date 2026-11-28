<?php

declare(strict_types=1);

namespace App\Dto\Sponsor;

use App\Entity\Person\Person;
use Symfony\Bridge\Doctrine\Validator\Constraints\EntityExists;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SponsorRequestDto
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Positive]
        #[EntityExists(entityClass: Person::class, message: "Le parrain demandé n'existe pas")]
        public int $godFatherId,
        #[Assert\NotBlank]
        #[Assert\Positive]
        #[EntityExists(entityClass: Person::class, message: "Le filleul demandé n'existe pas")]
        public int $godChildId,
        public SponsorTypeDto $type = SponsorTypeDto::CLASSIC,
        public ?string $description = null,
        public ?string $date = null,
    ) {
    }
}
