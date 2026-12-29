<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertCompareOnCountableWithMethodToAssertCountRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertEqualsToSameRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertInstanceOfComparisonRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertTrueFalseToSpecificMethodRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\FlipAssertRector;
use Rector\PHPUnit\PHPUnit120\Rector\Class_\AllowMockObjectsForDataProviderRector;
use Rector\Renaming\Rector\MethodCall\RenameMethodRector;
use Rector\Symfony\CodeQuality\Rector\BinaryOp\ResponseStatusCodeRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\Class_\TypedPropertyFromDocblockSetUpDefinedRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddMethodCallBasedStrictParamTypeRector;
use Rector\TypeDeclaration\Rector\Closure\AddClosureNeverReturnTypeRector;
use Rector\TypeDeclaration\Rector\Closure\AddClosureVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeRector;
use Rector\TypeDeclaration\Rector\Property\TypedPropertyFromAssignsRector;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\SafeDeclareStrictTypesRector;
use RectorLaravel\Rector\ClassMethod\MigrateToSimplifiedAttributeRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/config',
        __DIR__.'/database',
        __DIR__.'/src',
        __DIR__.'/tests',
        __DIR__.'/workbench',
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: false,
        privatization: true,
    )
    ->withComposerBased(
        phpunit: true,
        laravel: true,
    )
    ->withParallel(
        timeoutSeconds: 120,
        maxNumberOfProcess: 8,
        jobSize: 20,
    )
    ->withRules([
        AddArrowFunctionReturnTypeRector::class,
        AddClosureNeverReturnTypeRector::class,
        AddClosureVoidReturnTypeWhereNoReturnRector::class,
        AddMethodCallBasedStrictParamTypeRector::class,
        AssertCompareOnCountableWithMethodToAssertCountRector::class,
        AssertEqualsToSameRector::class,
        AssertInstanceOfComparisonRector::class,
        AssertTrueFalseToSpecificMethodRector::class,
        ClosureReturnTypeRector::class,
        FlipAssertRector::class,
        ResponseStatusCodeRector::class,
        TypedPropertyFromAssignsRector::class,
        TypedPropertyFromDocblockSetUpDefinedRector::class,
    ])
    ->withSkip([
        // Keep the suite compatible with PHPUnit 11.
        AllowMockObjectsForDataProviderRector::class,
        ClosureToArrowFunctionRector::class,
        // Adding strict types can change runtime behavior and deserves its own decision.
        SafeDeclareStrictTypesRector::class,
        // These accessors are part of the public Attachment API.
        MigrateToSimplifiedAttributeRector::class => [
            __DIR__.'/src/Attachment/Models/Attachment.php',
        ],
        // Blade::component registers class components; aliasComponent registers views.
        RenameMethodRector::class => [
            __DIR__.'/src/Platform/Providers/FoundationServiceProvider.php',
        ],
    ])
    ->withMemoryLimit('3G')
    ->withPhpSets(php83: true);
