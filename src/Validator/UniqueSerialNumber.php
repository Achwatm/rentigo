<?php

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
class UniqueSerialNumber extends Constraint
{
    public string $message = 'Serial number "{{ value }}" is already in use.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
