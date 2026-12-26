<?php
/**
 * Unit tests for the logic that does not need WordPress: php tests/run.php
 * WordPress functions are replaced by the minimal stubs below.
 */

define('ABSPATH', __DIR__);
ini_set('error_log', '/dev/null');

$options = [];
function get_option($name, $default = false) { global $options; return $options[$name] ?? $default; }
function update_option($name, $value) { global $options; $options[$name] = $value; return true; }
function add_action() {}
function add_filter() {}
function add_shortcode() {}
function register_activation_hook() {}
function register_deactivation_hook() {}
function plugin_dir_path($file) { return dirname($file) . '/'; }
function plugin_dir_url() { return ''; }

// Domain redirect stubs.
$post_language = 'it';
function pll_get_post_language() { global $post_language; return $post_language; }
function is_singular() { return true; }
function esc_url_raw($url) { return $url; }
class Redirected extends Exception {}
function wp_redirect($url) { throw new Redirected($url); }

require dirname(__DIR__) . '/dr-business-entry.php';
require dirname(__DIR__) . '/includes/admin/class-dr-be-multilang-admin.php';

$failures = 0;
function check($label, $expected, $actual) {
    global $failures;
    if ($expected !== $actual) {
        $failures++;
        echo "FAIL $label\n  expected: " . var_export($expected, true) . "\n  actual:   " . var_export($actual, true) . "\n";
    }
}

// Phone prefix.
foreach ([
    '3331234567'    => '+393331234567',
    '3921234567'    => '+393921234567', // 39x mobile prefix, not the country code
    '393331234567'  => '+393331234567',
    '390551234567'  => '+390551234567',
    '055123456'     => '+39055123456',
    '+447700900000' => '+447700900000',
] as $in => $out) {
    check("prefix $in", $out, dr_be_add_phone_prefix((string) $in));
}

// Public helpers.
$options = [
    'udet_it_telefono' => '055 12.34.56',
    'udet_it_whatsapp' => '392 123 4567',
    'udet_it_dominio' => 'www.example.com',
    'udet_it_email' => 'info@example.com',
    'udet_it_nome_sito' => 'Studio Esempio',
    'udet_it_social_linkedin' => 'esempio',
    'udet_it_social_facebook' => 'https://facebook.com/pagina',
];
check('tel link', 'tel:+39055123456', dr_be_get_phone_link('telefono', 'it'));
check('empty tel link', '', dr_be_get_phone_link('cellulare', 'it'));
check('whatsapp link', 'https://wa.me/+393921234567?text=richiesta%20inviata%20da%20www.example.com', dr_be_get_whatsapp_link('it'));
check('email link', 'mailto:info@example.com?subject=Richiesta%20inviata%20da%20www.example.com', dr_be_get_email_link('it'));
check('social username', 'https://linkedin.com/company/esempio', dr_be_get_social_link('linkedin', 'it'));
check('social full URL', 'https://facebook.com/pagina', dr_be_get_social_link('facebook', 'it'));
check('Italian fallback', 'Studio Esempio', dr_be_get_data('nome_sito', 'en'));

// Sanitization and settings saving.
$admin = new DR_BE_Multilang_Admin();
check('encoded link survives saving', 'https://wa.me/39?text=a%20b', $admin->sanitize_field_value(' https://wa.me/39?text=a%20b'));
check('languages: unknown removed, it forced', ['en', 'it'], $admin->sanitize_active_languages('en, xx'));
check('languages: invalid type', ['it'], $admin->sanitize_active_languages(null));

$allowed = ['dr_be_multilang_options' => ['udet_it_email', 'udet_en_email'], 'general' => ['blogname']];
$_POST = ['option_page' => 'dr_be_multilang_options', 'udet_it_email' => ''];
$kept = $admin->keep_unsubmitted_options($allowed);
check('unsubmitted option not saved', ['udet_it_email'], array_values($kept['dr_be_multilang_options']));
$_POST = ['option_page' => 'general'];
check('other settings pages untouched', $allowed, $admin->keep_unsubmitted_options($allowed));

require dirname(__DIR__) . '/includes/admin/class-dr-be-admin.php';
$legacy = (new ReflectionClass('DR_BE_Admin'))->newInstanceWithoutConstructor();
check('phone display sanitizer', '+39 (055) 12-34', $legacy->sanitize_phone_display('+39 (055) 12-34<b>'));
check('phone link sanitizer', '+390551234', $legacy->sanitize_phone_link('+39 (055) 12-34'));

// Domain redirect: returns the target URL, or null when there is no redirect.
function redirect_for($host, $language, array $domains) {
    global $options, $post_language, $post;
    $options['dr_be_pdr_lang_domains'] = $domains;
    $post_language = $language;
    $post = (object) ['ID' => 1];
    $_SERVER['HTTP_HOST'] = $host;
    $_SERVER['REQUEST_URI'] = '/page/?a=1';
    try {
        (new DR_BE_Polylang_Domain_Redirect())->maybe_redirect();
    } catch (Redirected $redirect) {
        return $redirect->getMessage();
    }
    return null;
}
$sub = ['it' => 'https://example.com', 'en' => 'https://en.example.com'];
check('subdomain: already correct', null, redirect_for('en.example.com', 'en', $sub));
check('subdomain: wrong language', 'https://example.com/page/?a=1', redirect_for('en.example.com', 'it', $sub));
check('parent domain: wrong language', 'https://en.example.com/page/?a=1', redirect_for('example.com', 'en', $sub));
check('www of the parent domain', null, redirect_for('www.example.com', 'it', $sub));
check('same host, no loop', null, redirect_for('example.com', 'it', ['it' => 'https://example.com', 'en' => 'https://example.com/en']));
check('unknown host', null, redirect_for('staging.test', 'it', $sub));

echo $failures ? "$failures failed\n" : "All tests passed\n";
exit($failures ? 1 : 0);
