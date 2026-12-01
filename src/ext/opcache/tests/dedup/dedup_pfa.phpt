--TEST--
opcache.enable_dedup: partial function application with shared opcodes
--EXTENSIONS--
opcache
--SKIPIF--
<?php
if (PHP_VERSION_ID < 80600) {
    die('skip partial function application requires PHP 8.6');
}
?>
--INI--
opcache.enable=1
opcache.enable_cli=1
opcache.enable_dedup=1
opcache.file_update_protection=0
opcache.jit_buffer_size=0
--FILE--
<?php
require __DIR__ . '/dedup.inc';

/* Two functions sharing their opcodes, in files with the same line layout */
$a = dedup_make_sites('dedup_pfa', <<<'PHP'
<?php
function dedup_pfa_caller_a($x, $y) { return (new Exception)->getTrace()[0]['function']; }
PHP, ['a'])['a'];
$b = dedup_make_sites('dedup_pfa', <<<'PHP'
<?php
function dedup_pfa_caller_b($x, $y) { return (new Exception)->getTrace()[0]['function']; }
PHP, ['b'])['b'];
include $a;
include $b;

/* The call-site cache must tell the called functions apart, not their
 * opcodes: each PFA must call its own function */
function t(string $f) {
    $p = $f(?, 1);
    return $p(0);
}
$f = ['dedup_pfa_caller_a', 'dedup_pfa_caller_b'];
foreach ([0, 1, 0, 1] as $i) {
    echo t($f[$i]), "\n";
}

/* An op_array that creates a PFA is not shared: the PFA cache is keyed by
 * the address of the call site */
$paths = dedup_make_sites('dedup_pfa_site', <<<'PHP'
<?php
if (!function_exists('dedup_pfa_pad')) {
    function dedup_pfa_pad() { return str_pad(?, 5, '*'); }
    function dedup_pfa_plain($s) { return str_pad($s, 5, '*'); }
}
PHP);
var_dump(opcache_compile_file($paths['a']));
$before = dedup_stats();
var_dump(opcache_compile_file($paths['b']));
/* the main script and dedup_pfa_plain() */
var_dump(dedup_stats()['hits'] - $before['hits']);
include $paths['b'];
var_dump(dedup_pfa_pad()('x'), dedup_pfa_plain('x'));
?>
--CLEAN--
<?php
require __DIR__ . '/dedup.inc';
dedup_remove_sites('dedup_pfa');
dedup_remove_sites('dedup_pfa_site');
?>
--EXPECT--
dedup_pfa_caller_a
dedup_pfa_caller_b
dedup_pfa_caller_a
dedup_pfa_caller_b
bool(true)
bool(true)
int(2)
string(5) "x****"
string(5) "x****"
