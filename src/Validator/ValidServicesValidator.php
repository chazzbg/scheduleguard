<?php

namespace App\Validator;

use App\ApiClient\AdGuardHomeClient;
use App\Entity\Rule;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ValidServicesValidator extends ConstraintValidator
{
    public function __construct(private readonly HttpClientInterface $httpClient)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidServices) {
            throw new UnexpectedTypeException($constraint, ValidServices::class);
        }

        $rule = $this->context->getObject();
        if (!$value || !$rule instanceof Rule || $rule->getServers()->isEmpty()) {
            return;
        }

        $client = new AdGuardHomeClient($this->httpClient);
        $client->setServer($rule->getServers()->first());

        try {
            $available = array_column($client->services()['blocked_services'], 'id');
        } catch (\Throwable) {
            $this->context->buildViolation('Could not validate services against the selected server')
                ->addViolation();
            return;
        }

        foreach (array_diff($value, $available) as $service) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ service }}', $service)
                ->addViolation();
        }
    }
}
