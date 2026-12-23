<?php
// Actualise uniquement les galeries de la version statique.
if (PHP_SAPI !== 'cli') {
    exit;
}
ob_start();
require __DIR__ . '/porte_fo.php';
ob_end_clean();

$path = __DIR__ . '/docs/index.html';
$html = file_get_contents($path);
$pattern = '~(<script id="projects-data" type="application/json">)(.*?)(</script>)~s';
if (!preg_match($pattern, $html, $match)) {
    throw new RuntimeException('Bloc projects-data introuvable.');
}
$data = json_decode($match[2], true, 512, JSON_THROW_ON_ERROR);
if (array_column($data, 'title') !== array_column($projects, 'title')) {
    throw new RuntimeException('Verifier la liste et l’ordre des projets dans docs/index.html.');
}
foreach ($projects as $i => $entry) {
    $data[$i]['images'] = array_map(fn($url) => substr($url, strlen('docs/')), $entry['images']);
}
$json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
$result = str_replace($match[0], $match[1] . $json . $match[3], $html);
if ($result !== $html && file_put_contents($path, $result, LOCK_EX) === false) {
    throw new RuntimeException('Impossible de modifier docs/index.html.');
}
echo count($data) . " galeries synchronisees.\n";