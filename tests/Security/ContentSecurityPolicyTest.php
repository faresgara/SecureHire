<?php

namespace App\Tests\Security;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** SEC-01: even if a script were injected, the browser must refuse to run it. */
final class ContentSecurityPolicyTest extends WebTestCase
{
    public function testPolicyForbidsInlineCode(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $policy = (string) $client->getResponse()->headers->get('Content-Security-Policy');

        self::assertStringContainsString("default-src 'none'", $policy);
        self::assertStringContainsString("script-src 'self' 'nonce-", $policy);
        self::assertStringContainsString("frame-ancestors 'none'", $policy);
        self::assertStringNotContainsString('unsafe-inline', $policy);
        self::assertStringNotContainsString('unsafe-eval', $policy);
    }

    public function testPageContainsNoCodeTheBrowserWouldBlock(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');
        $policy = (string) $client->getResponse()->headers->get('Content-Security-Policy');

        $scripts = $crawler->filter('script');
        self::assertGreaterThan(0, $scripts->count());
        foreach ($scripts as $script) {
            self::assertInstanceOf(\DOMElement::class, $script);
            $nonce = $script->getAttribute('nonce');
            self::assertNotSame('', $nonce);
            self::assertStringContainsString("'nonce-$nonce'", $policy);
        }

        self::assertCount(0, $crawler->filter('style, [style], [onclick], [onload]'));
    }

    public function testNonceChangesOnEveryRequest(): void
    {
        $client = static::createClient();
        $first = $client->request('GET', '/')->filter('script')->first()->attr('nonce');
        $second = $client->request('GET', '/')->filter('script')->first()->attr('nonce');

        self::assertNotSame($first, $second);
    }
}
