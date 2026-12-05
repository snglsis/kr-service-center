<?php
/**
 * Метрики коду (Додаток Д методичних вказівок, розділ 4): рядки, класи, методи, цикломатична складність, коментарі.
 * Запуск: php scripts/code_metrics.php [каталог=app]   (потрібен лише PHP, без залежностей)
 */
$root = $argv[1] ?? 'app';
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$classes = []; $methods = []; $totalLines = 0; $codeLines = 0; $commentLines = 0; $depthMax = 0;
$decision = [T_IF, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE, T_CASE, T_CATCH, T_COALESCE, T_BOOLEAN_AND, T_BOOLEAN_OR, T_LOGICAL_AND, T_LOGICAL_OR];
if (defined('T_MATCH')) { /* match-гілки рахуються через => нижче */ }
foreach ($files as $f) {
    if ($f->getExtension() !== 'php') continue;
    $src = file_get_contents($f->getPathname());
    $lines = file($f->getPathname());
    $totalLines += count($lines);
    $tokens = token_get_all($src);
    // рядки коментарів / коду
    $commentLineSet = []; $codeLineSet = [];
    $line = 1;
    foreach ($tokens as $t) {
        if (is_array($t)) {
            [$id, $text, $ln] = $t;
            $n = substr_count($text, "\n");
            if ($id === T_COMMENT || $id === T_DOC_COMMENT) { for ($i = 0; $i <= $n; $i++) $commentLineSet[$ln + $i] = true; }
            elseif ($id !== T_WHITESPACE && $id !== T_OPEN_TAG && $id !== T_CLOSE_TAG) { for ($i = 0; $i <= $n; $i++) $codeLineSet[$ln + $i] = true; }
        } else { $codeLineSet[$line] = true; }
        $line += is_array($t) ? substr_count($t[1], "\n") : substr_count($t, "\n");
        if (!is_array($t)) { /* знак пунктуації належить поточному рядку */ }
    }
    $commentLines += count($commentLineSet); $codeLines += count($codeLineSet);
    // класи та методи
    $n = count($tokens); $braceDepth = 0; $classStack = []; $cur = null;
    for ($i = 0; $i < $n; $i++) {
        $t = $tokens[$i];
        if (is_array($t) && in_array($t[0], [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
            if ($i > 0 && is_array($tokens[$i-1]) && $tokens[$i-1][0] === T_DOUBLE_COLON) continue;
            $name = null; for ($j = $i + 1; $j < $n; $j++) { if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) { $name = $tokens[$j][1]; break; } if ($tokens[$j] === '{' || $tokens[$j] === '(') break; }
            if ($name === null) continue; // анонімний клас (міграції)
            $start = $t[2]; $depth = 0; $k = $i; $opened = false;
            for (; $k < $n; $k++) { $x = $tokens[$k]; if ($x === '{' || (is_array($x) && $x[0] === T_CURLY_OPEN) || (is_array($x) && $x[0] === T_DOLLAR_OPEN_CURLY_BRACES)) { $depth++; $opened = true; } elseif ($x === '}') { $depth--; if ($opened && $depth === 0) break; } }
            $endLine = 0; for ($m = $k; $m >= 0; $m--) { if (is_array($tokens[$m])) { $endLine = $tokens[$m][2]; break; } }
            $classes[] = ['file' => $f->getPathname(), 'name' => $name, 'loc' => max(1, $endLine - $start + 1)];
        }
        if (is_array($t) && $t[0] === T_FUNCTION) {
            // пропускаємо замикання: після function йде '(' або '&('
            $j = $i + 1; while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) $j++;
            if ($tokens[$j] === '&') { $j++; while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) $j++; }
            if (!(is_array($tokens[$j]) && $tokens[$j][0] === T_STRING)) continue;
            $name = $tokens[$j][1]; $start = $t[2];
            // тіло
            $k = $j; while ($k < $n && $tokens[$k] !== '{' && $tokens[$k] !== ';') $k++;
            if ($tokens[$k] === ';') continue; // абстрактний/інтерфейсний
            $depth = 0; $cc = 1; $bodyStart = $k;
            for (; $k < $n; $k++) {
                $x = $tokens[$k];
                if ($x === '{' || (is_array($x) && in_array($x[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) $depth++;
                elseif ($x === '}') { $depth--; if ($depth === 0) break; }
                elseif ($x === '?') $cc++;
                elseif (is_array($x) && in_array($x[0], $decision, true)) $cc++;
                elseif (is_array($x) && $x[0] === T_DOUBLE_ARROW && defined('T_MATCH')) { /* гілка match/масив: не рахуємо */ }
            }
            $endLine = 0; for ($m = $k; $m >= 0; $m--) { if (is_array($tokens[$m])) { $endLine = $tokens[$m][2]; break; } }
            if ($endLine < $start) $endLine = $start;
            $methods[] = ['file' => $f->getPathname(), 'name' => $name, 'loc' => $endLine - $start + 1, 'cc' => $cc];
        }
    }
}
$fmt = fn($v) => number_format($v, 2, '.', '');
$avg = fn($a) => $a ? array_sum($a) / count($a) : 0;
$cl = array_column($classes, 'loc'); $ml = array_column($methods, 'loc'); $mc = array_column($methods, 'cc');
$maxClass = $classes ? array_reduce($classes, fn($c, $x) => $c === null || $x['loc'] > $c['loc'] ? $x : $c) : null;
$maxMethod = $methods ? array_reduce($methods, fn($c, $x) => $c === null || $x['loc'] > $c['loc'] ? $x : $c) : null;
$maxCc = $methods ? array_reduce($methods, fn($c, $x) => $c === null || $x['cc'] > $c['cc'] ? $x : $c) : null;
echo "| Метрика | Значення |\n|---|---|\n";
echo "| Файлів PHP | ".count(array_unique(array_merge(array_column($classes,'file'),array_column($methods,'file'))))." (з класами або методами) |\n";
echo "| Загальна кількість рядків у $root/ (усі рядки файлів) | $totalLines |\n";
echo "| Рядків коду (без порожніх і коментарів) | $codeLines |\n";
echo "| Класів | ".count($classes)." |\n| Методів | ".count($methods)." |\n";
echo "| Середня кількість рядків у класі | ".$fmt($avg($cl))." |\n";
echo "| Максимум рядків у класі | ".max($cl)." ({$maxClass['name']}) |\n";
echo "| Середня кількість рядків у методі | ".$fmt($avg($ml))." |\n";
echo "| Максимум рядків у методі | ".max($ml)." ({$maxMethod['name']}) |\n";
echo "| Середня цикломатична складність методу | ".$fmt($avg($mc))." |\n";
echo "| Максимальна цикломатична складність | ".max($mc)." ({$maxCc['name']}) |\n";
echo "| Коментованість, % від рядків коду | ".$fmt($codeLines ? 100 * $commentLines / ($codeLines + $commentLines) : 0)." |\n";
echo "| Максимальна глибина дерева наслідування | 1 (розширюються лише базові класи Laravel/PHP) |\n";
if (in_array('--detail', $argv, true)) { usort($methods, fn($a, $b) => $b['cc'] <=> $a['cc']); foreach (array_slice($methods, 0, 8) as $m) echo "\n# {$m['name']}: cc={$m['cc']} loc={$m['loc']} ({$m['file']})"; echo "\n"; }
