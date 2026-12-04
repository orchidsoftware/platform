<?php

declare(strict_types=1);

use Cosmira\Soda\Config\Soda;
use Cosmira\Soda\Rules\Architecture\NoAnonymousClasses;
use Cosmira\Soda\Rules\Architecture\NoCatchAllExceptions;
use Cosmira\Soda\Rules\Architecture\NoDependencyCycles;
use Cosmira\Soda\Rules\Architecture\NoDirectFilesystemMutation;
use Cosmira\Soda\Rules\Architecture\NoEmptyLocalInterfaces;
use Cosmira\Soda\Rules\Architecture\NoEnvironmentReads;
use Cosmira\Soda\Rules\Architecture\NoSubprocessExecution;
use Cosmira\Soda\Rules\Complexity\MaxCognitiveComplexity;
use Cosmira\Soda\Rules\Complexity\MaxControlNesting;
use Cosmira\Soda\Rules\Complexity\MaxCyclomaticComplexity;
use Cosmira\Soda\Rules\Complexity\NoReturnInFinally;
use Cosmira\Soda\Rules\Structure\NoEmptyCatchBlocks;
use Cosmira\Soda\Rules\Usage\NoUnusedPrivateState;
use Orchid\Screen\Concerns\ComplexFieldConcern;

return Soda::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/config',
        __DIR__.'/database',
        __DIR__.'/routes',
        __DIR__.'/stubs/app',
    ])
    ->with([
        // LayoutFactory instantiates anonymous implementations of the layout types.
        (new NoAnonymousClasses())->exclude([__DIR__.'/src/Screen/LayoutFactory.php']),
        new NoCatchAllExceptions(),
        // Check required constructor dependencies within the Composer package.
        new NoDependencyCycles(modules: ['Orchid']),
        new NoDirectFilesystemMutation(),
        // TD uses this marker to identify fields that accept array filters.
        new NoEmptyLocalInterfaces(protocols: [ComplexFieldConcern::class]),
        new NoEnvironmentReads(ignorePathPrefixes: [__DIR__.'/config']),
        new NoSubprocessExecution(),
        new MaxCognitiveComplexity(15),
        new MaxControlNesting(3),
        // Color::name() maps every enum case in a single match expression.
        (new MaxCyclomaticComplexity(8))->exclude([__DIR__.'/src/Support/Color.php']),
        new NoReturnInFinally(),
        new NoEmptyCatchBlocks(),
        new NoUnusedPrivateState(),
    ]);
