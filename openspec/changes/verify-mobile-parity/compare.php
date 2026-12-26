<?php
// Ejecutar desde la copia de referencia con la candidata en v13/.
function delta(string $a, string $b): int {
    if (hash_file('sha256', $a) === hash_file('sha256', $b)) return 0;
    $left = imagecreatefrompng($a);
    $right = imagecreatefrompng($b);
    $count = 0;
    for ($y=0; $y<844; $y++) {
        for ($x=0; $x<390; $x++) {
            if (imagecolorat($left,$x,$y) !== imagecolorat($right,$x,$y)) $count++;
        }
    }
    return $count;
}
echo "idioma\tpantalla\trepeticion11\trepeticion13\tentre_versiones_1\tentre_versiones_2\tancho11\tancho13\tcontroles11\tcontroles13\n";
$rows = file('mobile952.tsv', FILE_IGNORE_NEW_LINES);
$other = file('v13/mobile952.tsv', FILE_IGNORE_NEW_LINES);
if (count($rows)!==44 || count($other)!==44) throw new Exception('Muestra incompleta');
foreach ($rows as $i=>$line) {
    $a = explode("\t",$line);
    $b = explode("\t",$other[$i]);
    if ($a !== $b || $a[8] !== '-' || $a[4] !== '390') {
        fwrite(STDERR,"Revisar $line / $other[$i]\n");
    }
    if ($a[2]!=='1') continue;
    $prefix = "mobile952-$a[0]-$a[1]-";
    $one = $prefix.'1.png';
    $two = $prefix.'2.png';
    foreach ([$one,$two,"v13/$one","v13/$two"] as $path) {
        if (array_slice(getimagesize($path),0,2)!==[390,844]) throw new Exception('Dimensiones');
    }
    echo implode("\t",[$a[0],$a[1],delta($one,$two),delta("v13/$one","v13/$two"),
        delta($one,"v13/$one"),delta($two,"v13/$two"),$a[5],$b[5],$a[7],$b[7]])."\n";
}
