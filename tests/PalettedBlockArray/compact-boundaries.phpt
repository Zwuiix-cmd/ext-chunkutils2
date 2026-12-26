--TEST--
Palette compaction ignores nonzero padding and preserves 4096 distinct values
--SKIPIF--
<?php
if(!extension_loaded("chunkutils2")) die("skip extension not loaded");
if(PHP_INT_SIZE !== 8) die("skip only for 64-bit");
?>
--FILE--
<?php

use pocketmine\world\format\PalettedBlockArray;

foreach([3, 5, 6] as $bits){
	$slots = intdiv(32, $bits);
	$words = array_fill(0, intdiv(4096 + $slots - 1, $slots), 0);
	$last = array_key_last($words);
	$lastSlot = 4095 % $slots;
	$words[$last] = 1 << ($lastSlot * $bits);
	// Offset 2 must only appear in unused slots.
	for($slot = $lastSlot + 1; $slot < $slots; ++$slot){
		$words[$last] |= 2 << ($slot * $bits);
	}
	$array = PalettedBlockArray::fromData($bits, pack("V*", ...$words), [17, 23, 42]);
	$array->collectGarbage(true);
	if($array->getBitsPerBlock() !== 1 || count($array->getPalette()) !== 2){
		throw new RuntimeException("Padding affected compaction at $bits bits");
	}
	for($i = 0; $i < 4096; ++$i){
		if($array->get($i >> 8, $i & 15, ($i >> 4) & 15) !== ($i === 4095 ? 23 : 17)){
			throw new RuntimeException("Wrong value at cell $i (input depth $bits)");
		}
	}
}

$palette = range(0xfffff000, 0xffffffff);
$words = [];
for($i = 0; $i < 4096; $i += 2){
	$words[] = $i | (($i + 1) << 16);
}
$array = PalettedBlockArray::fromData(16, pack("V*", ...$words), $palette);
$array->collectGarbage(true);
if($array->getBitsPerBlock() !== 16 || count($array->getPalette()) !== 4096){
	throw new RuntimeException("Compaction changed the full palette size");
}
foreach($palette as $i => $value){
	if($array->get($i >> 8, $i & 15, ($i >> 4) & 15) !== $value){
		throw new RuntimeException("Wrong value at cell $i of the full palette");
	}
}
echo "OK\n";
?>
--EXPECT--
OK
