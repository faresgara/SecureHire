<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel implements CompilerPassInterface
{
    use MicroKernelTrait;

    /**
     * KnpPaginator lets any visitor sort and filter a list by any database column through the URL.
     * Filtering on a hidden column, such as a password hash, would reveal it letter by letter.
     * Our lists only accept the filters written in the repositories.
     */
    public function process(ContainerBuilder $container): void
    {
        $container->removeDefinition('knp_paginator.subscriber.sortable');
        $container->removeDefinition('knp_paginator.subscriber.filtration');
    }
}
