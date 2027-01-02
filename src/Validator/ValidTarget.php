<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

/** A target must be written in the format of its type. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class ValidTarget extends Constraint
{
    public string $url = 'Enter a full address, for example https://shop.example.com';
    public string $ip = 'Enter an IP address or a range of 256 addresses at most, for example 203.0.113.10 or 203.0.113.0/24';
    public string $repository = 'Enter a repository address, for example https://git.example.com/team/project or git@git.example.com:team/project.git';
    public string $application = 'Enter the name or the identifier of the application, for example com.example.app';
    public string $credentials = 'Remove the user name and password from this address. Never send passwords here.';
    public string $local = 'This address points to the machine that reads it, so it cannot be a target.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
