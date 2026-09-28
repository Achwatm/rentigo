<?php

declare(strict_types=1);

namespace App\Validator;

use App\Dto\EquipmentInputDto;
use App\Repository\EquipmentRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

class UniqueSerialNumberValidator extends ConstraintValidator
{
    public function __construct(private readonly EquipmentRepository $equipmentRepository)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueSerialNumber) {
            throw new UnexpectedTypeException($constraint, UniqueSerialNumber::class);
        }

        if (!$value instanceof EquipmentInputDto) {
            throw new UnexpectedValueException($value, EquipmentInputDto::class);
        }

        if ($value->serialNumber === null || $value->serialNumber === '') {
            return;
        }

        $existing = $this->equipmentRepository->findOneBy(['serialNumber' => $value->serialNumber]);

        if ($existing === null) {
            return;
        }

        // On update, exclude the current equipment from the uniqueness check
        if ($value->excludeId !== null && $existing->getId() === $value->excludeId) {
            return;
        }

        $this->context->buildViolation($constraint->message)
            ->atPath('serialNumber')
            ->setParameter('{{ value }}', $value->serialNumber)
            ->addViolation();
    }
}
