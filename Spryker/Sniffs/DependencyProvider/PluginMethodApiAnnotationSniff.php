<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

namespace Spryker\Sniffs\DependencyProvider;

use PHP_CodeSniffer\Files\File;
use Spryker\Sniffs\AbstractSniffs\AbstractSprykerSniff;

/**
 * Methods of a core DependencyProvider that provide plugins are the extension points of a module,
 * projects override them, so they must be marked with `@api`.
 *
 * Note: This sniff will only run on Spryker Core files.
 */
class PluginMethodApiAnnotationSniff extends AbstractSprykerSniff
{
    protected const string API_TAG = '@api';

    protected const string PROVIDER_SUFFIX = 'DependencyProvider';

    protected const string PLUGIN_TYPE_MARKER = 'PluginInterface';

    /**
     * @var array<string>
     */
    protected const array EXCLUDED_METHOD_PREFIXES = ['add', 'provide'];

    /**
     * @inheritDoc
     */
    public function register(): array
    {
        return [
            T_FUNCTION,
        ];
    }

    /**
     * @inheritDoc
     */
    public function process(File $phpCsFile, $stackPointer): void
    {
        if (!$this->isCoreProvider($phpCsFile) || !$this->isPluginProvidingMethod($phpCsFile, $stackPointer)) {
            return;
        }

        if ($this->hasApiTag($phpCsFile, $stackPointer)) {
            return;
        }

        $methodName = (string)$phpCsFile->getDeclarationName($stackPointer);
        $fix = $phpCsFile->addFixableError(
            sprintf('@api annotation is missing for plugin providing method `%s()`.', $methodName),
            $stackPointer,
            'ApiAnnotationMissing',
        );

        if (!$fix) {
            return;
        }

        $this->addApiTag($phpCsFile, $stackPointer);
    }

    protected function isCoreProvider(File $phpCsFile): bool
    {
        if (!$this->isCore($phpCsFile)) {
            return false;
        }

        $className = $this->getClassName($phpCsFile);

        return substr($className, -strlen(static::PROVIDER_SUFFIX)) === static::PROVIDER_SUFFIX
            && $className !== static::PROVIDER_SUFFIX;
    }

    protected function isPluginProvidingMethod(File $phpCsFile, int $stackPointer): bool
    {
        $tokens = $phpCsFile->getTokens();
        if (empty($tokens[$stackPointer]['conditions'])) {
            return false;
        }

        $properties = $phpCsFile->getMethodProperties($stackPointer);
        if ($properties['scope'] === 'private' || $properties['is_abstract']) {
            return false;
        }

        $methodName = (string)$phpCsFile->getDeclarationName($stackPointer);
        foreach (static::EXCLUDED_METHOD_PREFIXES as $prefix) {
            if (strpos($methodName, $prefix) === 0 && ctype_upper($methodName[strlen($prefix)] ?? '')) {
                return false;
            }
        }

        if (preg_match('/^get\w*Plugin/', $methodName)) {
            return true;
        }

        return $this->isReturnTypeDocumentedAsPlugins($phpCsFile, $stackPointer);
    }

    protected function isReturnTypeDocumentedAsPlugins(File $phpCsFile, int $stackPointer): bool
    {
        $docBlockCloser = $this->findRelatedDocBlock($phpCsFile, $stackPointer);
        if ($docBlockCloser === null) {
            return false;
        }

        $tokens = $phpCsFile->getTokens();
        for ($i = $tokens[$docBlockCloser]['comment_opener']; $i < $docBlockCloser; $i++) {
            if ($tokens[$i]['code'] !== T_DOC_COMMENT_TAG || $tokens[$i]['content'] !== '@return') {
                continue;
            }

            $type = $phpCsFile->findNext(T_DOC_COMMENT_STRING, $i + 1, $docBlockCloser);

            return $type !== false && strpos($tokens[$type]['content'], static::PLUGIN_TYPE_MARKER) !== false;
        }

        return false;
    }

    protected function hasApiTag(File $phpCsFile, int $stackPointer): bool
    {
        $docBlockCloser = $this->findRelatedDocBlock($phpCsFile, $stackPointer);
        if ($docBlockCloser === null) {
            return false;
        }

        $tokens = $phpCsFile->getTokens();
        for ($i = $tokens[$docBlockCloser]['comment_opener']; $i < $docBlockCloser; $i++) {
            if ($tokens[$i]['code'] === T_DOC_COMMENT_TAG && $tokens[$i]['content'] === static::API_TAG) {
                return true;
            }
        }

        return false;
    }

    protected function addApiTag(File $phpCsFile, int $stackPointer): void
    {
        $docBlockCloser = $this->findRelatedDocBlock($phpCsFile, $stackPointer);
        if ($docBlockCloser === null) {
            $this->addDocBlockWithApiTag($phpCsFile, $stackPointer);

            return;
        }

        $tokens = $phpCsFile->getTokens();
        $docBlockOpener = $tokens[$docBlockCloser]['comment_opener'];
        if ($tokens[$docBlockOpener]['line'] === $tokens[$docBlockCloser]['line']) {
            return;
        }

        $firstTag = $phpCsFile->findNext(T_DOC_COMMENT_TAG, $docBlockOpener + 1, $docBlockCloser);
        $indent = $this->getDocBlockLineIndent($tokens, $firstTag !== false ? $firstTag : $docBlockCloser);

        $phpCsFile->fixer->beginChangeset();
        if ($firstTag !== false) {
            $lineStart = $this->getFirstTokenOfLine($tokens, $firstTag);
            $phpCsFile->fixer->addContentBefore($lineStart, $indent . '* ' . static::API_TAG . "\n" . $indent . "*\n");
        } else {
            $lineStart = $this->getFirstTokenOfLine($tokens, $docBlockCloser);
            $phpCsFile->fixer->addContentBefore($lineStart, $indent . "*\n" . $indent . '* ' . static::API_TAG . "\n");
        }
        $phpCsFile->fixer->endChangeset();
    }

    protected function addDocBlockWithApiTag(File $phpCsFile, int $stackPointer): void
    {
        $tokens = $phpCsFile->getTokens();
        $firstMethodToken = $stackPointer;
        while (isset($tokens[$firstMethodToken - 2]) && in_array($tokens[$firstMethodToken - 2]['code'], [T_PUBLIC, T_PROTECTED, T_STATIC, T_FINAL], true)) {
            $firstMethodToken -= 2;
        }

        $lineStart = $this->getFirstTokenOfLine($tokens, $firstMethodToken);
        $indent = $lineStart === $firstMethodToken ? '' : $tokens[$lineStart]['content'];

        $phpCsFile->fixer->beginChangeset();
        $phpCsFile->fixer->addContentBefore(
            $firstMethodToken,
            "/**\n" . $indent . ' * ' . static::API_TAG . "\n" . $indent . " */\n" . $indent,
        );
        $phpCsFile->fixer->endChangeset();
    }

    /**
     * @param array<int, array<string, mixed>> $tokens
     */
    protected function getDocBlockLineIndent(array $tokens, int $position): string
    {
        $lineStart = $this->getFirstTokenOfLine($tokens, $position);

        return $tokens[$lineStart]['code'] === T_DOC_COMMENT_WHITESPACE ? $tokens[$lineStart]['content'] : '    ' . ' ';
    }
}
