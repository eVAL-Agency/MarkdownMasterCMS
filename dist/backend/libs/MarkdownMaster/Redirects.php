<?php
/**
 * MarkdownMaster CMS
 *
 * @version dev
 * @copyright 2026 eVAL Agency
 * @license MIT
 * @link https://github.com/eVAL-Agency/MarkdownMasterCMS
 * @package MarkdownMasterCMS
 *
 * The MIT License (MIT)
 *
 * Copyright (c) 2026 eVAL Agency
 * https://github.com/eVAL-Agency/MarkdownMasterCMS
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy of this software and
 * associated documentation files (the "Software"), to deal in the Software without restriction,
 * including without limitation the rights to use, copy, modify, merge, publish, distribute,
 * sublicense, and/or sell copies of the Software, and to permit persons to whom the Software
 * is furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all copies
 * or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED,
 * INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE
 * AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM,
 * DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OR IN CONNECTION WITH THE USE OR OTHER DEALINGS IN THE SOFTWARE.
 */

namespace MarkdownMaster;

use Symfony\Component\Yaml\Parser as YamlParser;

/**
 * Redirect resolution from the flat-file `redirects.yaml` map.
 *
 * Both the server (this class) and the client (src/app/cms.js) read the same
 * file and resolve paths using the same rules:
 *
 *   1. An **exact** match always wins.
 *   2. Otherwise the **longest matching prefix** wins (prefix entries only).
 *
 * Supported value shapes in redirects.yaml:
 *
 *     /old.html: /new.html            // permenant, 301
 *     /old.html: /new.html, 302       // temporary, 302
 *
 * Keys and internal target paths are webpath-relative (begin with "/").
 * External targets are plain http(s) URLs.
 *
 * @package MarkdownMasterCMS
 */
class Redirects {

    /**
     * Parse redirects.yaml into an associative array.
     *
     * @param string|null $file Optional path to a YAML file to read.  When NULL, reads
     *                          the standard redirects.yaml in the site root.
     *
     * @return array<string, array<string, string|int>> Mapping of old path to a string or object target
     */
    public static function Load(?string $file = null): array {
        $file = $file ?? (BASE_DIR . '/redirects.yaml');
        if (!file_exists($file)) {
            return [];
        }

        $content = file_get_contents($file);
        if ($content === false || trim($content) === '') {
            return [];
        }

        try {
            $data = (new YamlParser())->parse($content);
        }
        catch (\Exception $e) {
            // Malformed YAML: treat as no redirects rather than taking down the site.
            if (Config::IsReady() && Config::GetDebug()) {
                error_log('Redirects: could not parse ' . basename($file) . ': ' . $e->getMessage());
            }
            return [];
        }

        // Only a top-level mapping is a valid redirects file.
        $data = is_array($data) ? $data : [];
		foreach($data as $k => $v) {
			if (preg_match('/^(.*),\s*(3\d\d)$/', $v, $m)) {
				// Matches ", 30X" redirect codes appended to URLs
				$data[$k] = [
					'location' => $m[1],
					'code' => (int) $m[2]
				];
			}
			else {
				$data[$k] = [
					'location' => $v,
					'code' => 301,
				];
			}
		}
		return $data;
    }
}
