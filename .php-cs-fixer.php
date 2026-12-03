<?php

/**
 * PHP-CS-Fixer Configuration.
 *
 * Diselaraskan dengan phpcs.xml (PSR-12 + ruleset kustom):
 * - Basis @PSR12; aturan bawaan @PSR12 (braces_position, constant_case,
 *   dll.) tidak dioverride agar tidak bertentangan dengan phpcs.
 * - Aturan tambahan dipilih yang aman terhadap konvensi repo:
 *   * tanpa perombakan docblock (phpcs mengatur padding/urutan tag);
 *   * tanpa perubahan semantik (tidak ada fixer ber-risiko);
 *   * tanpa format baris tunggal yang bisa melampaui batas 150 char.
 */

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/app',
    ])
    ->append([__DIR__ . '/public/index.php'])
    ->exclude([
        'vendor',
        'storage',
        'public/setup',
        // Template HTML/PHP tidak dilint (kebijakan repo, selaras phpcs/phpstan)
        'Views',
    ]);

return (new PhpCsFixer\Config())
    // Risky diizinkan HANYA untuk 5 fixer terkurasi di bawah (no_alias_functions,
    // pow_to_exponentiation, void_return, set_type_to_cast, string_line_ending)
    // — semuanya menjaga semantik. Fixer risky yang benar-benar berisiko
    // (static_lambda, no_unreachable_default_argument_value, self_accessor)
    // sengaja tidak dipakai.
    ->setRiskyAllowed(true)
    ->setCacheFile(sys_get_temp_dir() . '/.php-cs-fixer.appsekolah01.cache')
    ->setRules([
        // PSR-12 standard rules
        '@PSR12' => true,

        // Whitespace & spacing
        'array_syntax' => ['syntax' => 'short'],
        'binary_operator_spaces' => true,
        'cast_spaces' => true,
        'concat_space' => ['spacing' => 'one'],
        'declare_parentheses' => true,
        'indentation_type' => true,
        'line_ending' => true,
        'method_argument_space' => true,
        'method_chaining_indentation' => true,
        'no_extra_blank_lines' => [
            'tokens' => ['extra'],
        ],
        'no_multiline_whitespace_around_double_arrow' => true,
        'no_singleline_whitespace_before_semicolons' => true,
        'no_spaces_around_offset' => true,
        'no_trailing_comma_in_singleline' => true,
        'no_trailing_whitespace' => true,
        'no_trailing_whitespace_in_comment' => true,
        'no_whitespace_before_comma_in_array' => true,
        'object_operator_without_whitespace' => true,
        'operator_linebreak' => [
            'position' => 'beginning',
        ],
        'single_quote' => true,
        'space_after_semicolon' => true,
        'ternary_operator_spaces' => true,
        'trailing_comma_in_multiline' => [
            'elements' => ['arrays'],
        ],
        'trim_array_spaces' => true,
        'type_declaration_spaces' => true,
        'types_spaces' => true,
        'unary_operator_spaces' => true,
        'whitespace_after_comma_in_array' => true,

        // PHP syntax & casing
        'elseif' => true,
        'encoding' => true,
        'full_opening_tag' => true,
        'function_declaration' => true,
        'linebreak_after_opening_tag' => true,
        'lowercase_keywords' => true,
        'lowercase_static_reference' => true,
        'magic_constant_casing' => true,
        'magic_method_casing' => true,
        'native_function_casing' => true,
        'no_alias_functions' => true,
        'no_empty_statement' => true,
        'no_mixed_echo_print' => true,
        'no_short_bool_cast' => true,
        'no_unneeded_control_parentheses' => true,
        'no_useless_else' => true,
        'no_useless_return' => true,
        'normalize_index_brace' => true,
        'pow_to_exponentiation' => true,
        'self_static_accessor' => true,
        'semicolon_after_instruction' => true,
        'set_type_to_cast' => true,
        'short_scalar_cast' => true,
        'simple_to_complex_string_variable' => true,
        'single_class_element_per_statement' => true,
        'single_import_per_statement' => true,
        'single_line_comment_style' => true,
        'standardize_increment' => true,
        'standardize_not_equals' => true,
        'string_implicit_backslashes' => true,
        'string_line_ending' => true,
        'switch_case_semicolon_to_colon' => true,
        'switch_case_space' => true,
        'switch_continue_to_break' => true,
        'visibility_required' => [
            'elements' => ['property', 'method', 'const'],
        ],
        'void_return' => true,

        // Imports
        'no_leading_import_slash' => true,
        'no_leading_namespace_whitespace' => true,
        'ordered_imports' => [
            'imports_order' => ['class', 'function', 'const'],
            'sort_algorithm' => 'alpha',
        ],

        // PHPDoc (minimal — phpcs yang mengatur format docblock)
        'no_blank_lines_after_phpdoc' => true,
        'no_empty_phpdoc' => true,
        'phpdoc_indent' => true,
        'phpdoc_no_access' => true,
        'phpdoc_no_package' => true,
        'phpdoc_trim' => true,
        'phpdoc_types' => true,
        'phpdoc_var_without_name' => true,
    ])
    ->setFinder($finder);
