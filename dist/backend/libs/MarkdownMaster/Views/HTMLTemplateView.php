<?php
/**
 * MarkdownMaster CMS
 *
 * @version dev
 * @copyright 2025 eVAL Agency
 * @license MIT
 * @link https://github.com/eVAL-Agency/MarkdownMasterCMS
 * @package MarkdownMasterCMS
 *
 * The MIT License (MIT)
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
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
 */

namespace MarkdownMaster\Views;

use MarkdownMaster\Config;
use MarkdownMaster\View;
use MarkdownMaster\FileCollection;
use Exception;
use DOMDocument;
use DOMXPath;
use DOMElement;

class HTMLTemplateView extends View {
	/**
	 * @var string Title to render in <title>...</title> attribute; gets used directly by search crawlers
	 */
	public string $seoTitle = '';

	/**
	 * @var string Title to use internally within the site, usually populates the <h1>...</h1>
	 */
	public string $title = '';

	/**
	 * @var string Description for this page, used to generate SEO description at <meta name="description"/>
	 */
	public string $description = '';

	/**
	 * @var string Full rendered body to inject into the CMS output
	 */
	public string $body = '';

	/**
	 * @var string Fully resolved canonical URL of this page, useful for ignoring optional query strings
	 */
	public string $canonical = '';

	/**
	 * @var array<string, string> Key/Value pair of meta tags for the <head/>
	 *
	 * keys which start with 'og:' will be populated with <meta property={key} content={value}/>
	 * other keys will be populated with <meta name={key} content={value}/>
	 */
	public array $meta = [];

	/**
	 * @var array<array<string, string>> List of link definitions to insert into the <head/>
	 *
	 * Each item results in a direct key/value mapping to the resulting <link/>, eg:
	 *
	 * [
	 *   'type' => 'text/stylesheet',
	 *   'rel' => 'stylesheet',
	 *   'src' => 'somewhere.css'
	 * ]
	 */
	public array $links = [];

	/**
	 * @var string[] List of class names to inject into the <body/> tag
	 */
	public array $classes = [];

	/**
	 * @var string[] List of scripts to inject in the <head/> section
	 *
	 * Scripts do **NOT** need to be wrapped in <script>...</script> tags as that will be generated automatically.
	 * If a script IS wrapped however, the defined tag will be used in full, allowing for custom declarations to be used
	 */
	public array $headScripts = [];

	/**
	 * @var string[] List of scripts to append to the <body/>
	 *
	 * Scripts do **NOT** need to be wrapped in <script>...</script> tags as that will be generated automatically.
	 * If a script IS wrapped however, the defined tag will be used in full, allowing for custom declarations to be used
	 */
	public array $footScripts = [];

	/**
	 * @var string[] List of custom HTML to append to the <body/>
	 */
	public array $footContent = [];

	public function render() {
		header('Content-Type: text/html');
		echo $this->fetch();
	}

	public function fetch(): string {
		$templateFile = Config::GetRootPath() . 'themes/' . Config::GetTheme() . '/index.html';
		if (!file_exists($templateFile)) {
			// Try the default (legacy) index.html in the root directory.
			$templateFile = 'index.html';
		}
		if (!file_exists($templateFile)) {
			throw new Exception('No theme index template found', 500);
		}

		$contents = file_get_contents($templateFile);
		// Do a basic find/replace for common variables
		$replacements = [
			'{{theme_dir}}' => Config::GetWebPath() . 'themes/' . Config::GetTheme() . '/',
			'{{webpath}}' => Config::GetWebPath(),
			'{{year}}' => date('Y'),
			'{{config}}' => Config::GetClientConfig(),
			'{{types}}' => json_encode(Config::GetTypesFull()),
			'{{version}}' => Config::GetVersion(),
		];
		$contents = str_replace(array_keys($replacements), array_values($replacements), $contents);

		libxml_use_internal_errors(true);
		$dom = new DOMDocument();
		$dom->loadHTML($contents);
		$xpath = new DOMXPath($dom);

		if (count($this->classes)) {
			$tag = $xpath->query('/html/body')->item(0);
			$classes = $tag->getAttribute('class');
			$classes .= ($classes ? ' ' : '') . implode(' ', $this->classes);
			$tag->setAttribute('class', $classes);
		}

		if ($this->seoTitle) {
			$xpath->query('//title')->item(0)->nodeValue = htmlspecialchars($this->seoTitle, ENT_XML1, 'UTF-8');
		}
		if ($this->description) {
			// Description is an alias for meta description,
			// Use the standard meta logic.
			$this->meta['description'] = $this->description;
		}
		if ($this->canonical) {
			$this->setLink([
				'rel' => 'canonical',
				'href' => $this->canonical,
			]);
		}

		foreach ($this->meta as $key => $value) {
			// Opengraph tags use property= instead of name=
			$keyAttribute = str_starts_with($key, 'og:') ? 'property' : 'name';

			$tag = $xpath->query('/html/head/meta[@' . $keyAttribute . '="' . $key . '"]');
			if ($tag->length == 0) {
				$tag = $dom->createElement('meta');
				$tag->setAttribute($keyAttribute, $key);
				$tag->setAttribute('content', $value);
				$xpath->query('/html/head')->item(0)->appendChild($tag);
			}
			else {
				$tag->item(0)->setAttribute('content', $value);
			}
		}

		foreach ($this->links as $attributes) {
			// Multiple links may have the same rel; this is valid.
			// eg: rel=stylesheet href=...
			$tag = $dom->createElement('link');
			$xpath->query('/html/head')->item(0)->appendChild($tag);

			foreach ($attributes as $attr => $value) {
				if ($attr !== false) {
					$tag->setAttribute($attr, $value);
				}
			}
		}

		// Ensure a div#cms tag exists within the body
		$tag = $xpath->query('//div[@id="cms"]');
		if ($tag->length == 0) {
			$tag = $dom->createElement('div');
			$tag->setAttribute('id', 'cms');
			$xpath->query('/html/body')->item(0)->appendChild($tag);
		}

		$fragment = new DOMDocument();
		$body = $this->body;
		if ($this->title && !str_contains($body, '<h1')) {
			// Add the title as an H1 if it's not already in the body
			$body = '<h1>' . $this->title . '</h1>' . $body;
		}
		$fragment->loadHTML('<div>' . $body . '</div>');
		$fragment = $dom->importNode($fragment->documentElement, true);
		$body = $fragment->getElementsByTagName('body')->item(0);
		$tag->item(0)->appendChild($body->childNodes[0]);

		// Render out any cms-pagelist elements to provide better SEO value to those sub pages
		$pageLists = $xpath->query('//cms-pagelist');
		foreach ($pageLists as $pageList) {
			$this->_renderPagelist($dom, $pageList);
		}

		// Add any head/foot scripts to the DOM
		foreach ($this->headScripts as $script) {
			$head = $xpath->query('/html/head')->item(0);
			$script = trim($script);
			// Snippet is already a complete <script> tag (with attributes).
			if (preg_match('/^<script[\s>]/i', $script)) {
				$fragmentDoc = new DOMDocument();
				libxml_use_internal_errors(true);
				$fragmentDoc->loadHTML('<html><body>' . $script . '</body></html>');
				libxml_clear_errors();

				$bodyDoc = $fragmentDoc->documentElement->firstElementChild;
				while ($bodyDoc !== null && $bodyDoc->hasChildNodes()) {
					$head->appendChild($dom->importNode($bodyDoc->firstChild, true));
					$bodyDoc->removeChild($bodyDoc->firstChild);
				}
			} else {
				// Plain script content — wrap it in a new element.
				$head->appendChild($dom->createElement('script', $script));
			}
		}

		foreach ($this->footScripts as $script) {
			$body = $xpath->query('/html/body')->item(0);
			$script = trim($script);
			// Snippet is already a complete <script> tag (with attributes).
			if (preg_match('/^<script[\s>]/i', $script)) {
				$fragmentDoc = new DOMDocument();
				libxml_use_internal_errors(true);
				$fragmentDoc->loadHTML('<html><body>' . $script . '</body></html>');
				libxml_clear_errors();

				$bodyDoc = $fragmentDoc->documentElement->firstElementChild;
				while ($bodyDoc !== null && $bodyDoc->hasChildNodes()) {
					$body->appendChild($dom->importNode($bodyDoc->firstChild, true));
					$bodyDoc->removeChild($bodyDoc->firstChild);
				}
			} else {
				// Plain script content — wrap it in a new element.
				$body->appendChild($dom->createElement('script', $script));
			}
		}

		// Add any foot content to the end of the body
		foreach ($this->footContent as $content) {
			$fragment = new DOMDocument();
			$fragment->loadHTML('<div>' . $content . '</div>');
			$fragment = $dom->importNode($fragment->documentElement, true);
			$body = $fragment->getElementsByTagName('body')->item(0);
			$xpath->query('/html/body')->item(0)->appendChild($body->childNodes[0]);
		}

		return $dom->saveHTML();
	}

	/**
	 * Set a link for the head content of this page.
	 *
	 * Populates the `<link rel="..." href="..."/>` elements in the HTML.
	 *
	 * This function forces only **ONE** link with the given rel,
	 * useful for links such as `canonical` where it should only have one.
	 *
	 * If `rel` is not present in the attributes, this function ignores the request.
	 *
	 * @param array $attributes Key/value pair of attributes to set
	 * @return void
	 */
	public function setLink(array $attributes): void {
		if (!isset($attributes['rel'])) {
			// Cannot search for duplicates if a rel is not present.
			return;
		}

		// Search through $this->links for a duplicate rel entry.
		// If found, that entry should be replaced with the incoming $attributes.
		// no match, the new attributes just get appended.
		$key = array_search($attributes['rel'], array_column($this->links, 'rel'));
		if ($key !== false) {
			$this->links[$key] = $attributes;
		} else {
			$this->links[] = $attributes;
		}
	}

	/**
	 * Add a new link to this HTML's head section.
	 *
	 * Populates the `<link rel="..." href="..."/>` elements in the HTML.
	 *
	 * This function **DOES NOT** check for duplicates, it just appends.
	 *
	 * @param array $attributes
	 * @return void
	 */
	public function addLink(array $attributes): void {
		$this->links[] = $attributes;
	}

	/**
	 * Render a `cms-pagelist` element into the DOM
	 *
	 * This will not have the styling expected, but is required for SEO purposes.
	 *
	 * @param DOMDocument $dom
	 * @param DOMElement $element
	 * @return void
	 * @throws Exception
	 */
	private function _renderPagelist(DOMDocument $dom, DOMElement $element) {

		// Defaults
		$limit = 5;
		$type = null;
		$sort = null;
		$filters = [];

		foreach ($element->attributes as $attr) {
			$key = $attr->name;
			$val = $attr->value;
			if ($key === 'limit') {
				$limit = (int)$val;
			}
			elseif ($key === 'type') {
				$type = $val;
			}
			elseif ($key === 'sort') {
				$sort = $val;
			}
			elseif (str_starts_with($key, 'filter-')) {
				$filters[substr($key, 7)] = $val;
			}
		}

		if (!in_array($type, Config::GetTypes())) {
			// The requested type is not within the defined types, simply skip.
			return;
		}

		$collection = new FileCollection($type);
		$files = $collection->getFiles($filters, $sort, $limit);
		$html = '';
		foreach ($files as $file) {
			$html .= $file->getListing();
		}

		$fragment = new DOMDocument();
		$fragment->loadHTML('<div>' . $html . '</div>');
		$fragment = $dom->importNode($fragment->documentElement, true);
		$body = $fragment->getElementsByTagName('body')->item(0);
		$element->nodeValue = '';
		$element->appendChild($body->childNodes[0]);
	}
}
