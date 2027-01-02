<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;

/** For buttons that change something without a Symfony form, such as "Delete" (SEC-03). */
trait ChecksCsrfToken
{
    private function denyUnlessCsrfTokenIsValid(string $id, Request $request): void
    {
        if (!$this->isCsrfTokenValid($id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
