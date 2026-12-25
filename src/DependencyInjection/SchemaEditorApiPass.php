<?php

namespace App\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class SchemaEditorApiPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if ($container->hasDefinition('doctrine.orm.default_configuration')) {
            $container->getDefinition('doctrine.orm.default_configuration')
                ->addMethodCall('setUseSchemaEditorApi', [true]);
        }
    }
}
