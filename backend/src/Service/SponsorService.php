<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Sponsor\SponsorRequestDto;
use App\Dto\Sponsor\SponsorResponseDto;
use App\Entity\Sponsor\Sponsor;
use App\Repository\PersonRepository;
use App\Repository\SponsorRepository;

final readonly class SponsorService
{
    public function __construct(
        private SponsorRepository $sponsorRepository,
        private PersonRepository $personRepository,
    ) {
    }

    public function getById(int $id): ?Sponsor
    {
        return $this->sponsorRepository->getById($id);
    }

    /**
     * Applique une requête déjà validée : l'existence du parrain et du filleul
     * est garantie par les contraintes #[EntityExists] du DTO.
     */
    public function applyRequest(Sponsor $sponsor, SponsorRequestDto $dto): void
    {
        $godFather = $this->personRepository->getById($dto->godFatherId)
            ?? throw new \LogicException('godFatherId should have been validated by #[EntityExists].');
        $godChild  = $this->personRepository->getById($dto->godChildId)
            ?? throw new \LogicException('godChildId should have been validated by #[EntityExists].');

        $sponsor->setGodFather($godFather)
            ->setGodChild($godChild)
            ->setType($dto->type->toEntity())
            ->setDescription($dto->description);

        if ($dto->date !== null) {
            $sponsor->setDate(new \DateTimeImmutable($dto->date));
        }

        $this->sponsorRepository->update($sponsor);
    }

    public function delete(Sponsor $sponsor): void
    {
        $this->sponsorRepository->delete($sponsor);
    }

    public function mapToResponseDto(Sponsor $sponsor): SponsorResponseDto
    {
        $godFather = $sponsor->getGodFather() ?? throw new \LogicException('Sponsor has no godFather.');
        $godChild  = $sponsor->getGodChild() ?? throw new \LogicException('Sponsor has no godChild.');

        return new SponsorResponseDto(
            id: (int) $sponsor->getId(),
            godFatherId: $godFather->getId(),
            godFatherName: $godFather->getFullName(),
            godChildId: $godChild->getId(),
            godChildName: $godChild->getFullName(),
            type: $sponsor->getType()->name ?? '',
            date: $sponsor->getDate()?->format('Y-m-d'),
            description: $sponsor->getDescription(),
        );
    }
}
