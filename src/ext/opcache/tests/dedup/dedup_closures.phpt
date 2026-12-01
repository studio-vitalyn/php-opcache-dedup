--TEST--
opcache.enable_dedup: identical closures of two files remain distinct
--EXTENSIONS--
opcache
--SKIPIF--
<?php
if (PHP_VERSION_ID < 80600) {
    die('skip ReflectionMethod::invoke() checks the closure since PHP 8.6');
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

$paths = dedup_make_sites('dedup_closures', <<<'PHP'
<?php
return function () { return 1; };
PHP);

$a = include $paths['a'];
$b = include $paths['b'];

/* ReflectionMethod::invoke() on __invoke tells closures apart by their
 * opcodes: sharing them would accept another closure */
$invoke = new ReflectionMethod($a, '__invoke');
var_dump($invoke->invoke($a));
try {
    $invoke->invoke($b);
} catch (ReflectionException $e) {
    echo $e->getMessage(), "\n";
}
?>
--CLEAN--
<?php
require __DIR__ . '/dedup.inc';
dedup_remove_sites('dedup_closures');
?>
--EXPECT--
int(1)
Given Closure is not the same as the reflected Closure
