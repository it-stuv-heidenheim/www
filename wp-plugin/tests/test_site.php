<?php
/**
 * Tests for the copyright-year and mail-address filters. Run: php wp-plugin/tests/test_site.php
 * The WordPress functions are stubbed and the registered filter is captured.
 */
require __DIR__ . '/harness.php';

define('ABSPATH', __DIR__);
$filters = [];
function add_action(...$args): void {}
function add_filter(string $hook, callable $cb, int $priority = 10, int $args = 1): void {
    global $filters;
    $filters[$hook] = $cb;
}
function wp_date(string $format): string { return '2031'; }

require __DIR__ . '/../stuv-site/stuv-site.php';

// --- stuv_site_copyright_year ---------------------------------------------
check('replaces the year after ©',
    stuv_site_copyright_year('<p>© 2026 StuV</p>', '2031'), '<p>© 2031 StuV</p>');

check('leaves other numbers alone',
    stuv_site_copyright_year('<p>© 2026 StuV, Raum 2024</p>', '2031'), '<p>© 2031 StuV, Raum 2024</p>');

check('no © means no change',
    stuv_site_copyright_year('<p>Seit 2026</p>', '2031'), '<p>Seit 2026</p>');

// --- the render_block filter -----------------------------------------------
$render = $filters['render_block_core/paragraph'];

check('paragraph with stuv-copyright gets the current year',
    $render('<p class="stuv-copyright">© 2026 StuV</p>', ['attrs' => ['className' => 'stuv-copyright']]),
    '<p class="stuv-copyright">© 2031 StuV</p>');

check('other paragraphs are untouched',
    $render('<p>© 2026 StuV</p>', ['attrs' => ['className' => 'stuv-footer-note']]),
    '<p>© 2026 StuV</p>');

check('paragraph without className is untouched',
    $render('<p>© 2026 StuV</p>', ['attrs' => []]),
    '<p>© 2026 StuV</p>');

// --- stuv_site_hide_emails -------------------------------------------------
$enc = fn (string $s): string => implode('', array_map(fn ($c) => '&#' . ord($c) . ';', str_split($s)));

check('encodes the address in the href and the link text',
    stuv_site_hide_emails('<a href="mailto:a.b@stuv-heidenheim.de">a.b@stuv-heidenheim.de</a>'),
    '<a href="mailto:' . $enc('a.b@stuv-heidenheim.de') . '">' . $enc('a.b@stuv-heidenheim.de') . '</a>');

check('encodes an address without a link and keeps the query string',
    stuv_site_hide_emails('<p>x@y.de</p><a href="mailto:x@y.de?subject=Hi">'),
    '<p>' . $enc('x@y.de') . '</p><a href="mailto:' . $enc('x@y.de') . '?subject=Hi">');

check('an encoded address passes the enclosing blocks unchanged',
    stuv_site_hide_emails(stuv_site_hide_emails('<p>x@y.de</p>')), stuv_site_hide_emails('<p>x@y.de</p>'));

check('handles and CSS at-rules stay',
    stuv_site_hide_emails('<p>@stuvheidenheim</p><style>}@media (min-width: 1px){}</style>'),
    '<p>@stuvheidenheim</p><style>}@media (min-width: 1px){}</style>');

check('the filter runs on render_block', $filters['render_block'], 'stuv_site_hide_emails');
