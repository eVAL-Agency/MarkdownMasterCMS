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

namespace MarkdownMaster\Controllers;

use Exception;
use MarkdownMaster\Config;
use MarkdownMaster\Controller;

class RedirectController extends Controller {
	/**
	 * @throws Exception
	 */
	public function _exec() {
		$location = $this->params['location'] ?? null;
		$code = $this->params['code'] ?? 301;

		if (!$location) {
			throw new Exception('Redirect needs a location parameter');
		}

		if (str_contains($location, '://')) {
			// Absolute URL (e.g. https://other.com/page) – use as-is
			$resolved = $location;
		} else {
			$webPath = Config::GetHost() . Config::GetWebPath();
			if (str_starts_with($location, '/')) {
				// Relative-to-root path (e.g. /about)
				$resolved = $webPath . substr($location, 1);
			} else {
				// Relative path (e.g. about)
				$resolved = $webPath . '/' . $location;
			}
		}

		http_response_code($code);
		header('Location: ' . $resolved);
		exit;
	}

	public function get() {
		$this->_exec();
	}
	public function post() {
		$this->_exec();
	}
	public function put() {
		$this->_exec();
	}
	public function delete() {
		$this->_exec();
	}
}