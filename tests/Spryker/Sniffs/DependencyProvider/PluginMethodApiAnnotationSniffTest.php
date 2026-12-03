<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

namespace Spryker\Test\Spryker\Sniffs\DependencyProvider;

use Spryker\Sniffs\DependencyProvider\PluginMethodApiAnnotationSniff;
use Spryker\Test\TestCase;

class PluginMethodApiAnnotationSniffTest extends TestCase
{
    public function testGivenPluginProvidingMethodsWithoutApiTagWhenSniffedThenFixableErrorsAreReported(): void
    {
        // Arrange
        $sniff = new PluginMethodApiAnnotationSniff();

        // Act & Assert
        $this->assertSnifferFindsFixableErrors($sniff, 4, 4);
    }

    public function testGivenPluginProvidingMethodsWithoutApiTagWhenFixedThenApiTagIsAdded(): void
    {
        // Arrange
        $sniff = new PluginMethodApiAnnotationSniff();

        // Act & Assert
        $this->assertSnifferCanFixErrors($sniff, 4);
    }
}
