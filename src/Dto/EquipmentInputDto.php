<?php

declare(strict_types=1);

namespace App\Dto;

use App\Validator\UniqueSerialNumber;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueSerialNumber]
class EquipmentInputDto
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $name = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $producer = null;

    #[Assert\NotBlank]
    #[Assert\LessThanOrEqual('today', message: 'Production date must not be in the future.')]
    public ?\DateTimeImmutable $productionDate = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $serialNumber = null;

    public bool $active = true;

    /** @var list<int> */
    public array $categoryIds = [];

    /**
     * Set when updating to exclude the current equipment from uniqueness check.
     * Not populated from request input — passed via constructor only.
     */
    public function __construct(public readonly ?int $excludeId = null)
    {
    }
}
