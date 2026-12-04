<?php

declare(strict_types=1);

use Cosmira\Soda\Config\Soda;
use Cosmira\Soda\Rules\Architecture;
use Cosmira\Soda\Rules\Complexity;
use Cosmira\Soda\Rules\Documentation;
use Cosmira\Soda\Rules\Structure;
use Cosmira\Soda\Rules\Usage;

return Soda::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/config',
        __DIR__.'/database',
        __DIR__.'/routes',
        __DIR__.'/stubs/app',
    ])
    ->with([
        // LayoutFactory provides anonymous implementations of the layout types.
        (new Architecture\NoAnonymousClasses())->exclude([
            __DIR__.'/src/Screen/LayoutFactory.php',
        ]),
        new Architecture\NoBlockingSleep(),
        new Architecture\NoCatchAllExceptions(),
        new Architecture\NoClosureRebinding(),
        // Check required constructor dependencies within the Composer package.
        new Architecture\NoDependencyCycles(modules: ['Orchid']),
        new Architecture\NoDirectFilesystemMutation(),
        new Architecture\NoDynamicProperties(),
        new Architecture\NoEmptyLocalInterfaces(),
        new Architecture\NoEnvironmentReads(ignorePathPrefixes: [__DIR__.'/config']),
        new Architecture\NoErrorSuppression(),
        new Architecture\NoGlobalState(),
        new Architecture\NoImplicitArguments(),
        new Architecture\NoNativeDeserialization(),
        new Architecture\NoProcessConfigurationMutation(),
        new Architecture\NoRepeatedTypeDispatch(minMethods: 2),
        new Architecture\NoRuntimeCodeEvaluation(),
        new Architecture\NoRuntimeHooks(),
        new Architecture\NoRuntimeIncludes(),
        new Architecture\NoRuntimeTypeAliases(),
        new Architecture\NoSingletonAccess(),
        new Architecture\NoSubprocessExecution(),
        new Architecture\NoSymbolTableMutation(),

        new Complexity\MaxBooleanConditions(4),
        new Complexity\MaxCognitiveComplexity(15),
        new Complexity\MaxConsecutiveLocalAssignments(8),
        new Complexity\MaxControlNesting(3),
        // Color::name() maps every enum case in a single match expression.
        (new Complexity\MaxCyclomaticComplexity(8))->exclude([
            __DIR__.'/src/Support/Color.php',
        ]),
        new Complexity\MaxReturnStatements(4),
        new Complexity\MaxStatementsPerCallable(20),
        new Complexity\MaxTryCatchBlocks(2),
        new Complexity\NoAssignmentInCondition(),
        new Complexity\NoAssignmentInReturn(),
        new Complexity\NoChainedAssignments(),
        new Complexity\NoComplexControlConditions(),
        new Complexity\NoDeclarationsBeforeEarlyExit(),
        new Complexity\NoElseBranches(),
        new Complexity\NoEmptyFinallyBlocks(),
        new Complexity\NoIdenticalBranches(),
        new Complexity\NoNestedTernary(),
        new Complexity\NoRedundantBooleanComparisons(),
        new Complexity\NoRedundantBooleanReturns(),
        new Complexity\NoRedundantRethrow(),
        new Complexity\NoRepeatedCompoundConditions(),
        new Complexity\NoRepeatedStringLiterals(ignoredStrings: [
            // HTML attributes and Laravel validation syntax.
            'action', 'align', 'class', 'href', 'lang', 'multiple', 'name', 'required|string', 'value',
            // Larastan reads literal schema names from migrations.
            'attachments', 'cascade', 'notifications', 'role_id', 'user_id',
        ]),
        new Complexity\NoReturnInFinally(),
        new Complexity\NoUnneededTernary(),
        new Complexity\NoUselessConcat(),
        new Complexity\NoUselessReturn(),
        new Complexity\PreferCombinedConditions(),
        new Complexity\PreferContinue(),
        new Complexity\PreferNullCoalesceAssignment(),

        new Documentation\MultilineConstantPhpDoc(['public', 'protected', 'private']),
        new Documentation\NoConsecutiveBlockComments(),

        new Structure\MaxClassesPerFile(1),
        new Structure\MaxDependencies(8),
        new Structure\MaxEffectiveClassLength(500),
        new Structure\MaxEffectiveMethodsPerClass(40),
        new Structure\MaxFileLoc(700),
        new Structure\MaxInterfacesPerClass(5),
        new Structure\MaxLineLength(110),
        new Structure\MaxTraitsPerClass(10),
        new Structure\NoEmptyCatchBlocks(),
        new Structure\NoTrivialDelegatingClasses(),

        new Usage\NoNullableCollections(),
        new Usage\NoRedundantArrayKeys(),
        new Usage\NoUnusedPrivateState(),
        new Usage\PreferIncludes(),
        new Usage\PreferStringStartsEndsWith(),
    ]);
