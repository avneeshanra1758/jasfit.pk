<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$skip = ['vendor', 'node_modules', '.git', 'rebrand-jasfit.php', 'credentials.php'];

$replacements = [
    'JSFIT Essentials' => 'JASFIT Essentials',
    'Join JSFIT' => 'Join JASFIT',
    'Welcome to JSFIT' => 'Welcome to JASFIT',
    'Why Choose <span>JSFIT?</span>' => 'Why Choose <span>JASFIT?</span>',
    'Why JSFIT' => 'Why JASFIT',
    'JSFIT hero' => 'JASFIT hero',
    'JSFIT catalog' => 'JASFIT catalog',
    'JSFIT Support' => 'JASFIT Support',
    'Reach JSFIT' => 'Reach JASFIT',
    'JSFIT Invoice' => 'JASFIT Invoice',
    'JSFIT Admin' => 'JASFIT Admin',
    'JSFIT Setup' => 'JASFIT Setup',
    'alt="JSFIT"' => 'alt="JASFIT"',
    ' · JSFIT' => ' · JASFIT',
    ' | JSFIT' => ' | JASFIT',
    "'JSFIT'" => "'JASFIT'",
    '"JSFIT"' => '"JASFIT"',
    '>JSFIT<' => '>JASFIT<',
    'stocked at JSFIT' => 'stocked at JASFIT',
    'from the JSFIT' => 'from the JASFIT',
    'under JSFIT' => 'under JASFIT',
    'Most loved JSFIT' => 'Most loved JASFIT',
    'JSFIT is ' => 'JASFIT is ',
    'JSFIT collects' => 'JASFIT collects',
    'the JSFIT website' => 'the JASFIT website',
    'Contact JSFIT' => 'Contact JASFIT',
    'About JSFIT' => 'About JASFIT',
    'Account Name: JSFIT' => 'Account Name: JASFIT',
    "('JSFIT10'" => "('JASFIT10'",
    'JSFIT curated' => 'JASFIT curated',
    'JSFIT Omega' => 'JASFIT Omega',
    'JSFIT Pro Shaker' => 'JASFIT Pro Shaker',
    'JSFIT storefront' => 'JASFIT storefront',
    '# JSFIT' => '# JASFIT',
    '-- JSFIT' => '-- JASFIT',
    "'JSFIT Essentials' => 'JS'" => "'JASFIT Essentials' => 'JA'",
    "'name' => 'JSFIT'" => "'name' => 'JASFIT'",
    'Fuel Your Fitness. Unlock Your Potential.' => 'Train Harder. Recover Faster. Live Stronger.',
];

$extOk = ['php' => true, 'js' => true, 'sql' => true, 'md' => true, 'svg' => true, 'html' => true];
$updated = 0;

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile()) {
        continue;
    }
    $path = $file->getPathname();
    foreach ($skip as $s) {
        if (str_contains($path, DIRECTORY_SEPARATOR . $s) || str_ends_with($path, $s)) {
            continue 2;
        }
    }
    $ext = strtolower($file->getExtension());
    if (!isset($extOk[$ext])) {
        continue;
    }

    $c = file_get_contents($path);
    if ($c === false) {
        continue;
    }
    $n = str_replace(array_keys($replacements), array_values($replacements), $c);
    // Brand mark map leftover
    $n = str_replace("'JASFIT Essentials' => 'JS'", "'JASFIT Essentials' => 'JA'", $n);
    if ($n !== $c) {
        file_put_contents($path, $n);
        $updated++;
        echo str_replace($root . DIRECTORY_SEPARATOR, '', $path) . PHP_EOL;
    }
}

echo "Updated files: {$updated}\n";
