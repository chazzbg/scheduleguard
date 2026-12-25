<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class ValidHostValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidHost) {
            throw new UnexpectedTypeException($constraint, ValidHost::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!is_string($value)
            || !preg_match('/^(?<host>\[[0-9a-fA-F:]+\]|[^:\[\]\/?#@\s]+)(?::(?<port>\d+))?$/', $value, $matches)
        ) {
            $this->context->buildViolation($constraint->message)->addViolation();
            return;
        }

        $host = trim($matches['host'], '[]');
        $port = isset($matches['port']) ? (int) $matches['port'] : null;
        $validHost = filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            || filter_var($host, FILTER_VALIDATE_IP) !== false;
        $validPort = $port === null || ($port >= 1 && $port <= 65535);

        if (!$validHost || !$validPort) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
