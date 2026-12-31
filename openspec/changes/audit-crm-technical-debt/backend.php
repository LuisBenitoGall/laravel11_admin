<?php
// Solo lectura de código. Cargar exclusivamente el analizador, nunca el bootstrap del CRM.
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;

$lib=realpath($argv[1].'/vendor/nikic/php-parser/lib');
if (!$lib || PHP_VERSION_ID < 80400 || PHP_VERSION_ID >= 80500) exit(2);
spl_autoload_register(function($class) use ($lib) {
    if (str_starts_with($class,'PhpParser\\')) require $lib.'/'.str_replace('\\','/',$class).'.php';
});
$parser=(new ParserFactory)->createForHostVersion();
$finder=new NodeFinder;
$printer=new Standard;
$out=['parsed'=>0,'errors'=>[],'debug'=>[],'methods'=>[],'classes'=>[],'emptyCatch'=>[],'emptyFiles'=>[],'views'=>[],'possibleUnused'=>[]];
$all='';
$private=[];
$out['catches']=[];
$out['emptyViews']=[];
$out['routes']=[];
$out['lifecycle']=[];
$resolver=new PhpParser\NodeTraverser(new PhpParser\NodeVisitor\NameResolver(null,['replaceNodes'=>false]));
foreach(json_decode(stream_get_contents(STDIN),true,flags:JSON_THROW_ON_ERROR) as $f){
    $s=file_get_contents($f);
    if(trim($s)==='') $out['emptyFiles'][]=$f;
    try {
        token_get_all($s,TOKEN_PARSE);
        $nodes=$parser->parse($s);
        ++$out['parsed'];
    } catch(Throwable $e) {
        $out['errors'][]=[$f,$e instanceof PhpParser\Error ? $e->getStartLine() : $e->getLine()];
        continue;
    }
    if (!str_starts_with($f,'app/')) continue;
    $resolver->traverse($nodes);
    foreach($finder->findInstanceOf($nodes,Node\Stmt\Catch_::class) as $catch){
        foreach ($catch->types as $t) {
            $resolved=(string)$t->getAttribute('resolvedName');
            if (str_starts_with($resolved,'App\\') && !file_exists('app/'.str_replace('\\','/',substr($resolved,4)).'.php'))
                $out['catches'][]=[$f,$catch->getStartLine(),$resolved];
        }
    }
    $all.="\n".$s;
    foreach($finder->findInstanceOf($nodes,Node\Stmt\Class_::class) as $c){
        if (!$c->name) continue;
        $out['classes'][$f]=[(string)$c->name,$c->getStartLine(),array_map(fn($m)=>$m->name->name,$c->getMethods())];
    }
    foreach($finder->findInstanceOf($nodes,Node\Stmt\ClassMethod::class) as $m){
        $n=$m->name->name;
        $body=$m->stmts ?? [];
        $len=$m->getEndLine()-$m->getStartLine()+1;
        $points=count($finder->find($body,static fn($x)=>$x instanceof Node\Stmt\If_ || $x instanceof Node\Stmt\ElseIf_ ||
            $x instanceof Node\Stmt\Foreach_ || $x instanceof Node\Stmt\For_ || $x instanceof Node\Stmt\While_ ||
            $x instanceof Node\Stmt\Case_ || $x instanceof Node\Stmt\Catch_ || $x instanceof Node\Expr\Ternary));
        $norm=$printer->prettyPrint($body);
        $out['methods'][]=[$f,$m->getStartLine(),$n,$len,$points,strlen($norm),hash('sha256',$norm),count($body)];
        if($m->isPrivate() && !str_starts_with($n,'__')) $private[]=[$f,$m->getStartLine(),$n];
    }
    foreach($finder->findInstanceOf($nodes,Node\Stmt\Catch_::class) as $c) if(!$c->stmts) $out['emptyCatch'][]=[$f,$c->getStartLine()];
    foreach($finder->findInstanceOf($nodes,Node\Expr\FuncCall::class) as $call) {
        if ($call->name instanceof Node\Name && $call->name->getLast()==='route' && ($call->args[0]->value??null) instanceof Node\Scalar\String_)
            $out['routes'][]=[$f,$call->getStartLine(),$call->args[0]->value->value];
        if ($call->name instanceof Node\Name && in_array($call->name->getLast(),['dd','dump','var_dump','print_r','ray','die'],true))
            $out['debug'][]=[$f,$call->getStartLine(),$call->name->getLast()];
    }
    foreach($finder->findInstanceOf($nodes,Node\Expr\StaticCall::class) as $call){
        if($call->class instanceof Node\Name && $call->class->getLast()==='Inertia' && $call->name instanceof Node\Identifier &&
            $call->name->name==='render' && ($call->args[0]->value??null) instanceof Node\Scalar\String_)
            $out['views'][]=[$f,$call->getStartLine(),$call->args[0]->value->value];
    }
}
foreach($private as $p) if(substr_count($all,$p[2])===1) $out['possibleUnused'][]=$p;
echo json_encode($out,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
