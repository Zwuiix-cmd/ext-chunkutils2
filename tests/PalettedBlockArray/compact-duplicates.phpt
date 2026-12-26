--TEST--
Compaction counts distinct values, ignoring unused slots and duplicate palette offsets
--SKIPIF--
<?php
if(!extension_loaded("chunkutils2")) die("skip extension not loaded");
?>
--FILE--
<?php
use pocketmine\world\format\PalettedBlockArray;

foreach([5, 17, 33, 257] as $size){
	$array = new PalettedBlockArray(0);
	for($i = 1; $i < $size; ++$i){
		$array->set($i >> 8, $i & 15, ($i >> 4) & 15, $i);
	}
	$array->set(15, 15, 15, $size - 1);
	$palette = array_fill(0, $size, 17);
	$palette[$size - 1] = 23;
	$palette[1] = 42;
	$array->set(0, 1, 0, 0); //leave offset 1 unused
	$array = PalettedBlockArray::fromData($array->getBitsPerBlock(), $array->getWordArray(), $palette);
	$array->collectGarbage(true);
	var_dump($array->getBitsPerBlock(), $array->get(0, 0, 0), $array->get(15, 15, 15));
}
?>
--EXPECT--
int(1)
int(17)
int(23)
int(1)
int(17)
int(23)
int(1)
int(17)
int(23)
int(1)
int(17)
int(23)
