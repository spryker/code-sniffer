<?php

namespace Spryker\Zed\Foo;

use Spryker\Zed\Kernel\AbstractBundleDependencyProvider;
use Spryker\Zed\Kernel\Container;

class FooDependencyProvider extends AbstractBundleDependencyProvider
{
    public function provideBusinessLayerDependencies(Container $container): Container
    {
        return $this->addFooPlugins($container);
    }

    protected function addFooPlugins(Container $container): Container
    {
        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\Foo\Dependency\Plugin\FooPluginInterface>
     */
    protected function getFooPlugins(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\Foo\Dependency\Plugin\BarPluginInterface>
     */
    protected function getBarPlugins(): array
    {
        return [];
    }

    /**
     * @api
     */
    protected function getBazPluginStack(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\Foo\Dependency\Plugin\QuxPluginInterface>
     */
    protected function getQuxCollection(): array
    {
        return [];
    }

    /**
     * Specification:
     * - Provides plugins.
     *
     * @api
     *
     * @return \Spryker\Zed\Foo\Dependency\Plugin\SinglePluginInterface
     */
    public function getSinglePlugin()
    {
        return null;
    }

    /**
     * @return string
     */
    protected function getName(): string
    {
        return '';
    }

    private function getPrivatePlugins(): array
    {
        return [];
    }
}
