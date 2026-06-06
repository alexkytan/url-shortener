<?php

$finder = PhpCsFixer\Finder::create()
    ->in([__DIR__ . '/src', __DIR__ . '/bin'])
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        // Standards
        '@PSR12'               => true,
        'declare_strict_types' => true,

        // Arrays
        'array_syntax'                => ['syntax' => 'short'],
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'arguments', 'parameters']],

        // Imports
        'ordered_imports'   => ['sort_algorithm' => 'alpha'],
        'no_unused_imports' => true,

        // Strings
        'single_quote' => true,

        // Blank lines
        'no_extra_blank_lines'       => true,
        'blank_line_before_statement' => ['statements' => ['return', 'throw', 'if', 'foreach']],
        'class_attributes_separation' => [
            'elements' => ['const' => 'one', 'method' => 'one', 'property' => 'one'],
        ],

        // PHPDoc
        'phpdoc_trim'          => true,
        'phpdoc_no_alias_tag'  => true,
        'phpdoc_order'         => true,
        'phpdoc_separation'    => true,
        'no_superfluous_phpdoc_tags' => ['remove_inheritdoc' => false],
    ])
    ->setFinder($finder);
