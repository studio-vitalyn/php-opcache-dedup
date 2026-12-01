--TEST--
opcache.enable_dedup: two traits declaring an identical method still collide
--EXTENSIONS--
opcache
--INI--
opcache.enable=1
opcache.enable_cli=1
opcache.enable_dedup=1
opcache.file_update_protection=0
opcache.jit_buffer_size=0
--FILE--
<?php
require __DIR__ . '/dedup.inc';

/* Same line layout in both files: only the trait name differs */
$a = dedup_make_sites('dedup_traits', <<<'PHP'
<?php
trait DedupTraitA { public function f() { return 1; } }
PHP, ['a'])['a'];
$b = dedup_make_sites('dedup_traits', <<<'PHP'
<?php
trait DedupTraitB { public function f() { return 1; } }
PHP, ['b'])['b'];

include $a;
include $b;

/* zend_add_trait_method() takes two trait methods with the same opcodes for
 * the same method: sharing them would hide the collision */
class DedupTraitC { use DedupTraitA, DedupTraitB; }
echo "not reached\n";
?>
--CLEAN--
<?php
require __DIR__ . '/dedup.inc';
dedup_remove_sites('dedup_traits');
?>
--EXPECTF--
Fatal error: Trait method DedupTraitB::f has not been applied as DedupTraitC::f, because of collision with DedupTraitA::f in %s on line %d
