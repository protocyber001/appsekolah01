<?php
/**
 * FINAL BULK FIX: Replace ALL url() calls with direct paths
 */

$viewDir = __DIR__ . '/app/Views';

function recursiveFixUrls($dir) {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    $fixed = [];
    
    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $path = $file->getRealPath();
            $content = file_get_contents($path);
            $original = $content;
            
            // Pattern 1: <?= url('...') ?> → '...'
            $content = preg_replace_callback(
                '/href="<\?=\s*url\s*\(\s*[\'"]([^"\']+)["\']\s*\)\s*\?>"/m',
                function($m){ return 'href="' . $m[1] . '"'; },
                $content
            );
            
            // Pattern 2: href="<?= url('/path' . $var) ?>" → href="/path<?= $var ?>"
            $content = preg_replace_callback(
                '/href="<\?=\s*url\s*\(\s*[\'"]([^\'"]+)["\']\s*\.\s*(.+?)\s*\)\s*\?>"/m',
                function($m){ return 'href="' . $m[1] . '<?= ' . $m[2] . ' ?>"'; },
                $content
            );
            
            // Pattern 3: href="<?= url(...) . ... ?>" → href="<?= ... ?>"
            $content = preg_replace_callback(
                '/href="<\?=\s*url\s*\(\s*[\'"]([^\'"]+)["\']\s*\)\s*\.\s*(.+?)\s*\?>"/m',
                function($m){ return 'href="<?= \'' . $m[1] . '\' . ' . $m[2] . ' ?>"'; },
                $content
            );
            
            $count = substr_count($original, 'url(') - substr_count($content, 'url(');
            
            if ($count > 0) {
                file_put_contents($path, $content);
                $fixed[$path] = $count;
            }
        }
    }
    
    return $fixed;
}

$results = recursiveFixUrls($viewDir);

echo "FINAL FIX COMPLETE\n";
echo "Files patched: " . count($results) . "\n";
foreach ($results as $f => $c) {
    echo "  - " . basename($f) . ": $c fixes\n";
}
?>
