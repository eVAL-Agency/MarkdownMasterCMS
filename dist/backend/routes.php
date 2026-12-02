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

/**
 * All routes for the backend application
 */

use MarkdownMaster\Config;
use MarkdownMaster\Route;
use MarkdownMaster\Redirects;

// Default index page; re-routes to the defaultView internally
// and returns that content along with the resolved canonical URL.
Route::RegisterRoute('/', 'MarkdownMaster\\Controllers\\PageController', '__DEFAULT__');

// Sitemap route
Route::RegisterRoute('/sitemap.xml', 'MarkdownMaster\\Controllers\\SitemapController');

// Meta content route, provides information about pages
Route::RegisterRoute('/meta.json', 'MarkdownMaster\\Controllers\\MetaController');

if (Config::IsServiceWorkerEnabled()) {
	// Service worker is configured for default (TRUE) or custom, load those routes

	// Route for service worker configuration parameters
	Route::RegisterRoute('/sw-config.json', 'MarkdownMaster\\Controllers\\SwConfigController');

	// Web App Manifest route (PWA), served as application/manifest+json
	Route::RegisterRoute('/manifest.json', 'MarkdownMaster\\Controllers\\ManifestController');
}

// Form submission route, handles all forms
Route::RegisterRoute('/form', 'MarkdownMaster\\Controllers\\FormController');

// Search content route, provides full text searches
Route::RegisterRoute('/search.json', 'MarkdownMaster\\Controllers\\SearchController');

// Install route for performing initial setup and database upgrades
Route::RegisterRoute('/install', 'MarkdownMaster\\Controllers\\InstallController');

// Register the webcron
Route::RegisterRoute('/cron', 'MarkdownMaster\\Controllers\\CronController');

// Load defined redirects before content declarations
$redirects = Redirects::Load();
foreach($redirects as $source => $redirect) {
	Route::RegisterRoute($source, 'MarkdownMaster\\Controllers\\RedirectController', $redirect);
}

// Add any routes for each content type configured
$types = Config::GetTypes();
foreach($types as $type) {
	// Route for the listing page
	Route::RegisterRoute("/$type.html", 'MarkdownMaster\\Controllers\\ListingController', $type);
	Route::RegisterRoute("/$type.rss", 'MarkdownMaster\\Controllers\\RssController', $type);

	// Route for the individual page
	Route::RegisterRegexRoute("#/$type/.*\.html#", 'MarkdownMaster\\Controllers\\PageController', $type);
}
