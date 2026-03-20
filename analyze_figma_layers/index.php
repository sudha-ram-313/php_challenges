<?php

/**
 * Figma Layer Analyzer
 *
 * Fetches a Figma node and recursively analyzes its layer tree,
 * reporting each layer's type, name, visibility, and bounding box.
 *
 * Usage:
 *   FIGMA_TOKEN=<your_token> php index.php <file_key> <node_id>
 *
 * Example:
 *   FIGMA_TOKEN=figd_xxx php index.php U8LoqoEuQzcZJDoYjuSpxk 451-83649
 */

function get_figma_node(string $token, string $file_key, string $node_id): array {
    $node_id_encoded = urlencode($node_id);
    $url = "https://api.figma.com/v1/files/{$file_key}/nodes?ids={$node_id_encoded}";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ["X-Figma-Token: {$token}"],
        CURLOPT_TIMEOUT        => 15,
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        throw new RuntimeException("cURL error: {$curl_error}");
    }
    if ($http_code !== 200) {
        throw new RuntimeException("Figma API returned HTTP {$http_code}: {$response}");
    }

    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException("Invalid JSON response: " . json_last_error_msg());
    }

    return $data;
}

function analyze_layers(array $node, int $depth = 0): void {
    $indent  = str_repeat('  ', $depth);
    $type    = $node['type']    ?? 'UNKNOWN';
    $name    = $node['name']    ?? '(unnamed)';
    $visible = isset($node['visible']) ? ($node['visible'] ? 'visible' : 'hidden') : 'visible';

    // Bounding box (absoluteBoundingBox is present on most rendered nodes)
    $bbox = '';
    if (isset($node['absoluteBoundingBox'])) {
        $b    = $node['absoluteBoundingBox'];
        $bbox = sprintf(
            ' [x:%.1f y:%.1f w:%.1f h:%.1f]',
            $b['x'] ?? 0,
            $b['y'] ?? 0,
            $b['width'] ?? 0,
            $b['height'] ?? 0
        );
    }

    // Fill summary
    $fill_info = '';
    if (!empty($node['fills'])) {
        $fills = array_filter($node['fills'], fn($f) => ($f['visible'] ?? true));
        $fill_info = ' fills:' . count($fills);
    }

    echo "{$indent}[{$type}] \"{$name}\" ({$visible}){$bbox}{$fill_info}\n";

    // Recurse into children
    if (!empty($node['children'])) {
        foreach ($node['children'] as $child) {
            analyze_layers($child, $depth + 1);
        }
    }
}

function summarize_layers(array $node, array &$counts = []): array {
    $type = $node['type'] ?? 'UNKNOWN';
    $counts[$type] = ($counts[$type] ?? 0) + 1;

    if (!empty($node['children'])) {
        foreach ($node['children'] as $child) {
            summarize_layers($child, $counts);
        }
    }
    return $counts;
}

// ── Main ─────────────────────────────────────────────────────────────────────

$token    = getenv('FIGMA_TOKEN') ?: '';
$file_key = $argv[1] ?? 'U8LoqoEuQzcZJDoYjuSpxk';
$node_id  = $argv[2] ?? '451-83649';

if (empty($token)) {
    fwrite(STDERR, "Error: FIGMA_TOKEN environment variable is not set.\n");
    exit(1);
}

echo "Fetching Figma node '{$node_id}' from file '{$file_key}'...\n\n";

try {
    $data = get_figma_node($token, $file_key, $node_id);
} catch (RuntimeException $e) {
    fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
    exit(1);
}

// The response nests nodes under $data['nodes'][$node_id]['document']
$node_key = str_replace('-', ':', $node_id); // Figma uses colon internally
$root     = $data['nodes'][$node_key]['document']
         ?? $data['nodes'][$node_id]['document']
         ?? null;

if ($root === null) {
    // Try the first available node
    $first = reset($data['nodes']);
    $root  = $first['document'] ?? null;
}

if ($root === null) {
    fwrite(STDERR, "Error: Could not locate node document in API response.\n");
    fwrite(STDERR, "Available keys: " . implode(', ', array_keys($data['nodes'] ?? [])) . "\n");
    exit(1);
}

echo "=== Layer Tree ===\n";
analyze_layers($root);

echo "\n=== Layer Type Summary ===\n";
$counts = summarize_layers($root);
arsort($counts);
foreach ($counts as $type => $count) {
    printf("  %-20s %d\n", $type, $count);
}
echo "\nTotal layers: " . array_sum($counts) . "\n";
