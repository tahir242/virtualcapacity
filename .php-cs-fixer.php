<?php

/**
 * PHP-CS-Fixer configuration for Virtual Capacity GLPI plugin.
 *
 * Enforces the GLPI project coding standards (PSR-12 + GLPI-specific rules).
 *
 * Run:
 *   composer run cs          # Dry-run (show violations)
 *   composer run cs-fix      # Auto-fix all violations
 */

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/front',
    ])
    ->name('*.php')
    ->notPath('vendor')
    ->notPath('node_modules');

$config = new PhpCsFixer\Config();

return $config
    ->setRiskyAllowed(true)
    ->setRules([
        // ----- PSR-12 base set ----------------------------------------
        '@PSR12'                       => true,

        // ----- Array syntax -------------------------------------------
        'array_syntax'                 => ['syntax' => 'short'],

        // ----- Strict types -------------------------------------------
        'declare_strict_types'         => true,

        // ----- Imports ------------------------------------------------
        'ordered_imports'              => ['sort_algorithm' => 'alpha'],
        'no_unused_imports'            => true,
        'single_import_per_statement'  => true,

        // ----- Trailing commas ----------------------------------------
        'trailing_comma_in_multiline'  => ['elements' => ['arrays']],

        // ----- Strings ------------------------------------------------
        'single_quote'                 => true,

        // ----- Cast whitespace ----------------------------------------
        'cast_spaces'                  => ['space' => 'single'],

        // ----- No superfluous elseif ----------------------------------
        'no_superfluous_elseif'        => true,
        'no_useless_else'              => true,

        // ----- Binary operators spacing -------------------------------
        'binary_operator_spaces'       => [
            'default' => 'single_space',
        ],

        // ----- Blank lines --------------------------------------------
        'blank_line_before_statement'  => [
            'statements' => ['return', 'throw'],
        ],

        // ----- Comments -----------------------------------------------
        'phpdoc_align'                 => true,
        'phpdoc_separation'            => true,
        'phpdoc_trim'                  => true,
        'no_empty_phpdoc'              => true,

        // ----- New with parentheses -----------------------------------
        'new_with_parentheses'         => true,

        // ----- Self accessor -----------------------------------------
        'self_accessor'                => true,
    ])
    ->setFinder($finder)
    ->setCacheFile(__DIR__ . '/.php-cs-fixer.cache');
