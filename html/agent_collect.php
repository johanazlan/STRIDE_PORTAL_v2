<?php
declare(strict_types=1);

function usage(): void {
  echo "Usage:\n";
  echo "  php agent_collect.php --docroot=/var/www/site/public --base=https://example.com \\\n";
  echo "      [--out=manifest.json] [--probe=1] [--timeout=8]\n";
  exit(1);
}

$args = [];
foreach ($argv as $a) {
  if (str_starts_with($a, '--') && str_contains($a, '=')) {
    [$k,$v] = explode('=', substr($a,2), 2);
    $args[$k] = $v;
  }
}

$docroot = $args['docroot'] ?? '';
$base    = $args['base'] ?? '';
$out     = $args['out'] ?? 'manifest.json';
$probe   = (int)($args['probe'] ?? 1);
$timeout = (int)($args['timeout'] ?? 8);

if ($docroot === '' || $base === '') usage();
$docroot = rtrim(realpath($docroot) ?: $docroot, DIRECTORY_SEPARATOR);
$base = rtrim($base, '/');

if (!is_dir($docroot)) {
  fwrite(STDERR, "ERROR: docroot not found: {$docroot}\n");
  exit(2);
}

$excludeDirs = [
  '.git','node_modules','vendor','storage','cache','logs','runtime','tmp','temp',
  'resources','database','tests','__pycache__'
];

$includeExt = ['php','html','htm']; // MVP: only pages
$items = [];

$it = new RecursiveIteratorIterator(
  new RecursiveDirectoryIterator($docroot, FilesystemIterator::SKIP_DOTS),
  RecursiveIteratorIterator::SELF_FIRST
);

foreach ($it as $file) {
  /** @var SplFileInfo $file */
  $path = $file->getPathname();

  // exclude folders by name
  foreach ($excludeDirs as $ex) {
    if (str_contains($path, DIRECTORY_SEPARATOR . $ex . DIRECTORY_SEPARATOR)) {
      continue 2;
    }
  }

  if (!$file->isFile()) continue;

  $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
  if (!in_array($ext, $includeExt, true)) continue;

  // Map filesystem path -> URL
  $rel = substr($path, strlen($docroot));
  $rel = str_replace(DIRECTORY_SEPARATOR, '/', $rel);

  // Normalize: /index.php -> /
  $urlPath = $rel;
  if (preg_match('~/index\.(php|html?)$~i', $urlPath)) {
    $urlPath = preg_replace('~/index\.(php|html?)$~i', '/', $urlPath);
  }

  // Remove .php extension mapping? (ONLY if your server supports /page without .php)
  // For safety, keep actual path:
  $url = $base . $urlPath;

  $items[] = [
    'url' => $url,
    'path' => $path,
    'type' => 'page',
    'discovered_by' => 'filesystem',
  ];
}

$items = array_values(array_unique($items, SORT_REGULAR));

function probeUrl(string $url, int $timeout): array {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_NOBODY => true,        // HEAD-like (no body)
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 5,
    CURLOPT_TIMEOUT => $timeout,
    CURLOPT_USERAGENT => 'SkorWeb-Agent/1.0',
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
  ]);
  $resp = curl_exec($ch);
  $err  = curl_error($ch) ?: null;
  $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  $finalUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
  curl_close($ch);

  return [
    'status' => $code ?: null,
    'final_url' => $finalUrl ?: null,
    'error' => $err,
  ];
}

if ($probe === 1) {
  foreach ($items as &$itx) {
    $r = probeUrl($itx['url'], $timeout);
    $itx['http'] = $r;

    // simple “protected?” heuristic
    $st = (int)($r['status'] ?? 0);
    $itx['likely_protected'] =
      ($st === 401 || $st === 403) ||
      ($st >= 300 && $st < 400); // redirects often go to login
  }
  unset($itx);
}

$manifest = [
  'meta' => [
    'generated_utc' => gmdate('c'),
    'docroot' => $docroot,
    'base' => $base,
    'probe' => $probe,
  ],
  'items' => $items
];

file_put_contents($out, json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
echo "OK: wrote {$out} (" . count($items) . " items)\n";
