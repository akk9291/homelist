<?php
/**
 * One-time sync for Hostinger shared hosting.
 *
 * Hostinger's Git deploy clones this repository into public/_deploy. Opening
 * this script (with the right token) copies the new code over the live app,
 * keeps .env, storage and vendor, backs up the old code, runs migrations,
 * clears caches and then deletes the clone (including this file).
 */

declare(strict_types=1);

const TOKEN_SHA256 = '078d66c03b085fab7dc1a37de3858070a032f18b991c3cfed3aafe0aec7af4d5';

header('Content-Type: text/plain; charset=utf-8');

if (!hash_equals(TOKEN_SHA256, hash('sha256', (string) ($_GET['token'] ?? '')))) {
    http_response_code(404);
    exit("Not found\n");
}

@set_time_limit(600);
@ini_set('memory_limit', '512M');

$src = realpath(__DIR__ . '/..');            // .../public/_deploy
$app = realpath(__DIR__ . '/../../..');      // live app root (public_html)

if (!$src || !$app || !is_file($app . '/artisan') || !is_file($app . '/.env')) {
    exit("Live app not found next to the clone. Nothing changed.\n");
}

$log = function (string $m) { echo $m, "\n"; @ob_flush(); @flush(); };
$rm = function (string $path) use (&$rm) {
    if (is_link($path) || is_file($path)) return @unlink($path);
    foreach (scandir($path) ?: [] as $e) if ($e !== '.' && $e !== '..') $rm("$path/$e");
    return @rmdir($path);
};
if (isset($_GET['cleanup'])) {
    $rm($src);
    exit(is_dir($src) ? "Warning: could not fully delete public/_deploy\n" : "Clone removed.\n");
}
$log("Source: $src");
$log("App:    $app");

// What to copy from the clone. .env, storage, vendor and public/storage are never touched.
$dirs  = ['app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'public', 'tests'];
$files = ['artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json',
          'tailwind.config.cjs', 'vite.config.js', 'phpunit.xml', 'README.md', '.env.example', '.gitignore'];
$skip  = ['public/storage', 'public/_deploy', 'bootstrap/cache'];

$isSkipped = function (string $rel) use ($skip): bool {
    foreach ($skip as $s) {
        if ($rel === $s || str_starts_with($rel, $s . '/')) return true;
    }
    return false;
};

// 1. Back up the code that will be replaced
$stamp = date('Ymd-His');
$backup = $app . "/storage/app/code-backup-$stamp.zip";
if (class_exists(ZipArchive::class)) {
    $zip = new ZipArchive();
    if ($zip->open($backup, ZipArchive::CREATE) === true) {
        $n = 0;
        foreach ($dirs as $d) {
            if (!is_dir("$app/$d")) continue;
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$app/$d", FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                $rel = substr($f->getPathname(), strlen($app) + 1);
                $rel = str_replace('\\', '/', $rel);
                if ($isSkipped($rel) || $f->isLink() || !$f->isFile()) continue;
                $zip->addFile($f->getPathname(), $rel); $n++;
            }
        }
        foreach ($files as $f) if (is_file("$app/$f")) { $zip->addFile("$app/$f", $f); $n++; }
        $zip->close();
        $log("Backup: storage/app/code-backup-$stamp.zip ($n files)");
    } else {
        exit("Could not create backup zip. Nothing changed.\n");
    }
} else {
    $log('ZipArchive not available: skipping backup.');
}

// 2. Copy new code
$copied = 0;
$copy = function (string $from, string $to) use (&$copied) {
    if (!is_dir(dirname($to))) mkdir(dirname($to), 0755, true);
    if (!copy($from, $to)) throw new RuntimeException("Copy failed: $to");
    $copied++;
};
foreach ($dirs as $d) {
    if (!is_dir("$src/$d")) continue;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$src/$d", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($src) + 1));
        if ($isSkipped($rel)) continue;
        $copy($f->getPathname(), "$app/$rel");
    }
}
foreach ($files as $f) if (is_file("$src/$f")) $copy("$src/$f", "$app/$f");
$log("Copied: $copied files");

// 3. Remove local helper files that should not be on a live server
foreach (['find_wordpress_db.php', 'check_csv_attachments.php', 'check_csv_post_types.php', 'details.docx', 'grep.exe.stackdump'] as $junk) {
    if (is_file("$app/$junk") && @unlink("$app/$junk")) $log("Removed: $junk");
}

// 4. Clear compiled caches, then boot Laravel and run migrations
foreach (glob("$app/bootstrap/cache/*.php") ?: [] as $c) {
    if (basename($c) !== '.gitignore') @unlink($c);
}
foreach (glob("$app/storage/framework/views/*.php") ?: [] as $v) @unlink($v);
// Filament keeps its own list of admin pages; a stale copy hides newly added sections
foreach (glob("$app/bootstrap/cache/filament/panels/*.php") ?: [] as $f) @unlink($f);

$root = $app;
require $root . '/vendor/autoload.php';
$laravel = (static fn (string $r) => require $r . '/bootstrap/app.php')($root);
$app = $root;
$kernel = $laravel->make(Illuminate\Contracts\Console\Kernel::class);

foreach ([['migrate', ['--force' => true]], ['optimize:clear', []], ['filament:clear-cached-components', []]] as [$cmd, $args]) {
    try {
        $code = $kernel->call($cmd, $args);
        $log("artisan $cmd (exit $code)");
        $log(trim($kernel->output()));
    } catch (Throwable $e) {
        $log("artisan $cmd FAILED: " . $e->getMessage());
    }
}
if (!file_exists("$app/public/storage")) {
    try { $kernel->call('storage:link'); $log('artisan storage:link'); } catch (Throwable $e) { $log('storage:link failed: ' . $e->getMessage()); }
}

// 5. Delete the clone (this script included)
$rm($src);
$log(is_dir($src) ? 'Warning: could not fully delete public/_deploy' : 'Clone removed.');
$log('Done.');
