<?php

namespace App\Validator;

use App\Entity\Scope;
use App\Enum\ScopeType;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * Only the text is checked. The server never connects to a target and never resolves its name:
 * otherwise a visitor could use it to reach machines that only the server can see (SSRF).
 */
final class ValidTargetValidator extends ConstraintValidator
{
    /** Loopback, link-local, multicast and reserved. Private networks stay allowed for internal audits. */
    private const LOCAL_RANGES = ['0.0.0.0/8', '127.0.0.0/8', '169.254.0.0/16', '224.0.0.0/3', '::/128', '::1/128', '::ffff:0:0/96', 'fe80::/10', 'ff00::/8'];

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidTarget) {
            throw new UnexpectedTypeException($constraint, ValidTarget::class);
        }
        if (!$value instanceof Scope) {
            throw new UnexpectedValueException($value, Scope::class);
        }

        $target = $value->getValue();
        if (null === $target || '' === $target) {
            return;
        }

        $error = match ($value->getType()) {
            null => null,
            ScopeType::Url => $this->checkUrl($target, $constraint, $constraint->url),
            ScopeType::Ip => $this->checkIp($target, $constraint),
            ScopeType::Repository => 1 === preg_match('~^git@[a-z0-9.-]+:[\w./-]+$~iD', $target)
                ? null
                : $this->checkUrl($target, $constraint, $constraint->repository),
            ScopeType::Application => 1 === preg_match('~^[\p{L}\p{N}][\p{L}\p{N} ._-]{1,99}$~uD', $target) ? null : $constraint->application,
        };

        if (null !== $error) {
            $this->context->buildViolation($error)->atPath('value')->addViolation();
        }
    }

    private function checkUrl(string $url, ValidTarget $constraint, string $message): ?string
    {
        $rule = new Assert\Url(protocols: ['http', 'https'], requireTld: false);
        if (0 < \count($this->context->getValidator()->validate($url, $rule))) {
            return $message;
        }

        $parts = parse_url($url);
        if (!\is_array($parts) || !isset($parts['host'])) {
            return $message;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return $constraint->credentials;
        }

        $host = strtolower(trim($parts['host'], '[]'));

        return $this->isLocal($host) ? $constraint->local : null;
    }

    private function checkIp(string $value, ValidTarget $constraint): ?string
    {
        [$ip, $prefix] = [...explode('/', $value, 2), null];
        if (false === filter_var($ip, \FILTER_VALIDATE_IP)) {
            return $constraint->ip;
        }
        $bits = str_contains($ip, ':') ? 128 : 32;
        if (null !== $prefix && (1 !== preg_match('/^\d{1,3}$/D', $prefix) || $prefix < $bits - 8 || $prefix > $bits)) {
            return $constraint->ip;
        }

        return $this->isLocal($ip) ? $constraint->local : null;
    }

    private function isLocal(string $host): bool
    {
        if (false !== filter_var($host, \FILTER_VALIDATE_IP)) {
            return IpUtils::checkIp($host, self::LOCAL_RANGES);
        }

        return 'localhost' === rtrim($host, '.') || str_ends_with(rtrim($host, '.'), '.localhost');
    }
}
