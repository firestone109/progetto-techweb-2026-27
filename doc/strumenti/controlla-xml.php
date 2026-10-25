<?php
libxml_use_internal_errors(true);
$ok = 0;
foreach (glob($argv[1] . '/*.html') as $f) {
    $xml = file_get_contents($f);
    if ($xml === "") { echo basename($f), ": VUOTO
"; continue; }
    $doc = new DOMDocument();
    if (!$doc->loadXML($xml)) {
        echo basename($f), ":\n";
        foreach (array_slice(libxml_get_errors(), 0, 3) as $e) echo "  riga {$e->line}: ", trim($e->message), "\n";
        libxml_clear_errors();
        continue;
    }
    // controlli extra: id duplicati, un solo h1, img senza alt
    $xp = new DOMXPath($doc); $xp->registerNamespace('h', 'http://www.w3.org/1999/xhtml');
    $ids = []; foreach ($xp->query('//*[@id]') as $n) { $ids[] = $n->getAttribute('id'); }
    $dup = array_keys(array_filter(array_count_values($ids), fn($c) => $c > 1));
    $h1 = $xp->query('//h:h1')->length;
    $noalt = $xp->query('//h:img[not(@alt)]')->length;
    $title = $xp->query('//h:title')->item(0)->textContent;
    if ($dup || $h1 !== 1 || $noalt) echo basename($f), ": dup=", implode(',', $dup), " h1=$h1 noalt=$noalt\n";
    $ok++;
}
echo "XML ben formati: $ok\n";
