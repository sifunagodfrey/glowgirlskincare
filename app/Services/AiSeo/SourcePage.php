<?php

namespace App\Services\AiSeo;

use DOMDocument;
use DOMXPath;
use RuntimeException;

class SourcePage
{
    public function fetch(string $url, int $timeout = 12): string
    {
        $parts = parse_url($url);
        if (!$parts || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || (($parts['port'] ?? 443) !== 443)) {
            throw new RuntimeException('Enter a public HTTPS page without credentials, a fragment, or a custom port.');
        }
        $host = strtolower($parts['host'] ?? '');
        if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/D', $host)
            || !in_array($host, config('ai_seo.import_hosts', []), true)) {
            throw new RuntimeException('This host is not approved for imports. Paste the source text instead.');
        }
        if (!extension_loaded('curl')) {
            throw new RuntimeException('The server needs PHP cURL for URL imports. You can paste the source text.');
        }

        $addresses = gethostbynamel($host) ?: [];
        if (!$addresses || collect($addresses)->contains(fn ($ip) =>
            !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE))) {
            throw new RuntimeException('The source host did not resolve to a public IPv4 address.');
        }

        $url = 'https://'.$host.($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
        if (preg_match('/[\\x00-\\x20\\x7f]/', $url)) {
            throw new RuntimeException('Use an encoded HTTPS URL from an approved source.');
        }

        $handle = curl_init($url);
        if (!$handle) {
            throw new RuntimeException('Could not start the URL import.');
        }

        $html = '';
        try {
            $options = [
                CURLOPT_RESOLVE => [$host.':443:'.$addresses[0]],
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_PROXY => '', CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => $timeout,
                CURLOPT_HTTPHEADER => ['Accept: text/html, application/xhtml+xml'],
                CURLOPT_WRITEFUNCTION => function ($handle, $chunk) use (&$html) {
                    if (strlen($html) + strlen($chunk) > 2_000_000) {
                        return 0;
                    }
                    $html .= $chunk;

                    return strlen($chunk);
                },
            ];
            if (defined('CURLOPT_PROTOCOLS_STR')) {
                $options[CURLOPT_PROTOCOLS_STR] = 'HTTPS';
            } else {
                $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
            }
            if (!curl_setopt_array($handle, $options)) {
                throw new RuntimeException('The server could not configure the source fetch.');
            }
            $ok = curl_exec($handle);
            $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $contentType = curl_getinfo($handle, CURLINFO_CONTENT_TYPE);
            if (!$ok || $status !== 200 || !preg_match('~^(text/html|application/xhtml\\+xml)\\b~i', $contentType ?: '')) {
                throw new RuntimeException('The source did not return a readable HTML page. Paste the text or try its final URL.');
            }

            return $html;
        } finally {
            curl_close($handle);
        }
    }

    public function extract(string $html): array
    {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        $xpath = new DOMXPath($dom);
        $result = ['name' => '', 'description' => '', 'specs' => []];
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $data = json_decode($script->textContent, true, 40);
            $rows = is_array($data) ? (array_is_list($data) ? $data : [$data, ...(is_array($data['@graph'] ?? null) ? array_values($data['@graph']) : [])]) : [];
            foreach ($rows as $row) {
                if (!is_array($row) || !in_array('Product', (array) ($row['@type'] ?? null), true)) {
                    continue;
                }
                $result['name'] = $this->text($row['name'] ?? '', 180);
                $result['description'] = $this->text($row['description'] ?? '', 4500);
                $properties = (array) ($row['additionalProperty'] ?? []);
                if (isset($properties['name'])) {
                    $properties = [$properties];
                }
                foreach ($properties as $property) {
                    if (is_array($property)) {
                        $this->spec($result, $property['name'] ?? '', $property['value'] ?? '');
                    }
                }
                break 2;
            }
        }
        if ($result['name'] === '') {
            $result['name'] = $this->text($xpath->query('//h1')->item(0)?->textContent ?? '', 180);
        }
        if ($result['description'] === '') {
            $result['description'] = $this->text($xpath->query('//meta[@name="description"]/@content')->item(0)?->nodeValue ?? '', 4500);
        }
        foreach ($xpath->query('//main//table//tr | //article//table//tr') as $tr) {
            $cells = $xpath->query('./th | ./td', $tr);
            if ($cells->length === 2) {
                $this->spec($result, $cells->item(0)->textContent, $cells->item(1)->textContent);
            }
        }
        return $result;
    }

    public function articleText(string $html): string
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        $xpath = new DOMXPath($document);
        $root = $xpath->query('//article|//main')->item(0) ?? $document->getElementsByTagName('body')->item(0);
        if (!$root) {
            return '';
        }
        foreach (iterator_to_array($xpath->query('.//script|.//style|.//nav|.//header|.//footer|.//aside', $root)) as $node) {
            $node->parentNode?->removeChild($node);
        }
        $parts = [];
        foreach ($xpath->query('.//h1|.//h2|.//h3|.//p|.//li|.//tr', $root) as $node) {
            $parts[] = trim($node->textContent);
        }

        return mb_substr(implode("\n", $parts) ?: trim($root->textContent), 0, 6500);
    }

    public function listedVariants(string $html): array
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        $xpath = new DOMXPath($document);
        $variants = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $data = json_decode($script->textContent, true, 24);
            if (!is_array($data)) {
                continue;
            }
            $rows = array_is_list($data) ? $data : [$data, ...(is_array($data['@graph'] ?? null) ? array_values($data['@graph']) : [])];
            foreach ($rows as $row) {
                $listed = is_array($row['hasVariant'] ?? null) ? $row['hasVariant'] : [];
                if ($listed && !array_is_list($listed)) {
                    $listed = [$listed];
                }
                foreach ($listed as $variant) {
                    if (!is_array($variant)) {
                        continue;
                    }
                    $parts = [];
                    foreach (['name', 'color', 'size', 'model'] as $key) {
                        $value = $this->text($variant[$key] ?? null, 160);
                        if ($value !== '') {
                            $parts[] = $key.': '.$value;
                        }
                    }
                    foreach (array_slice((array) ($variant['additionalProperty'] ?? []), 0, 8) as $property) {
                        if (!is_array($property)) {
                            continue;
                        }
                        $name = $this->text($property['name'] ?? null, 60);
                        $value = $this->text($property['value'] ?? null, 120);
                        if ($name !== '' && $value !== '') {
                            $parts[] = $name.': '.$value;
                        }
                    }
                    if ($parts) {
                        $variants[] = 'Variant: '.implode('; ', $parts);
                    }
                    if (count($variants) >= 32) {
                        return $variants;
                    }
                }
            }
        }

        return $variants;
    }

    public function paste(string $input): array
    {
        $result = ['name' => '', 'description' => '', 'specs' => []];
        foreach (preg_split('/\R/u', $input) ?: [] as $line) {
            if (preg_match('/^([^:]{2,90}):[ \t]*(.+)$/u', trim($line), $match)) {
                $key = strtolower(trim($match[1]));
                if (in_array($key, ['name', 'product name', 'model'], true)) {
                    $result['name'] = $this->text($match[2], 180);
                } elseif (in_array($key, ['description','overview'], true)) {
                    $result['description'] .= $match[2].' ';
                } else {
                    $this->spec($result, $match[1], $match[2]);
                }
            } else {
                $result['description'] .= $line.' ';
            }
        }
        $result['description'] = $this->text($result['description'], 4500);
        return $result;
    }

    private function spec(array &$result, mixed $name, mixed $value): void
    {
        $name = $this->text($name, 90);
        $value = $this->text($value, 240);
        if ($name !== '' && $value !== '' && count($result['specs']) < 45
            && !preg_match('/price|warranty|stock|availability|offer|shipping|delivery/i', $name)) {
            $result['specs'][] = ['name' => $name, 'value' => $value];
        }
    }

    private function text(mixed $value, int $max): string
    {
        return is_scalar($value) ? mb_substr(trim(strip_tags((string) $value)), 0, $max) : '';
    }
}
