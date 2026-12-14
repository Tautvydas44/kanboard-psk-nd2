<?php
require '/tools/vendor/autoload.php';
use TomasVotruba\CognitiveComplexity as CC;
$collector = new CC\DataCollector\CognitiveComplexityDataCollector();
$finder = new CC\NodeAnalyzer\ComplexityAffectingNodeFinder();
$factory = new CC\NodeTraverser\ComplexityNodeTraverserFactory(
    new CC\NodeVisitor\NestingNodeVisitor($collector, $finder),
    new CC\NodeVisitor\ComplexityNodeVisitor($collector, $finder)
);
$analyzer = new CC\AstCognitiveComplexityAnalyzer($factory, $collector);
$parser = (new PhpParser\ParserFactory())->createForNewestSupportedVersion();
foreach (array_slice($argv, 1) as $path) {
    $nodes = $parser->parse(file_get_contents($path));
    foreach ((new PhpParser\NodeFinder())->findInstanceOf($nodes, PhpParser\Node\Stmt\Class_::class) as $class) {
        foreach ($class->getMethods() as $method) {
            $result[$class->name->toString()][$method->name->toString()] = $analyzer->analyzeFunctionLike($method);
        }
    }
}
echo json_encode($result, JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR), PHP_EOL;
