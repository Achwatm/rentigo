<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class CategoryInputDto
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public ?string $name = null;
}
