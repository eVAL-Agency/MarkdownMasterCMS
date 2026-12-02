<?php

namespace backend\controllers;

use Exception;
use MarkdownMaster\Config;
use MarkdownMaster\Controllers\RedirectController;
use MarkdownMaster\Redirects;
use MarkdownMaster\Request;
use MarkdownMaster\Route;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[UsesClass(Request::class)]
#[UsesClass(Config::class)]
#[UsesClass(Route::class)]
#[CoversClass(RedirectController::class)]
#[CoversClass(Redirects::class)]
class RedirectControllerTest extends TestCase {

	/**
	 * Spoof a request for a redirect route.  The uri must include the site
	 * webpath prefix, mirroring how Request::getController() strips it.
	 *
	 * @param string $uri Request URI (with the webpath prefix)
	 * @return Request
	 */
	private function _setupRequest(string $uri = '/redirects/test'): Request {
		$request = new Request();
		$request->method = 'GET';
		$request->uri = $uri;
		$request->headers['Content-Type'] = 'text/html';

		return $request;
	}

	/**
	 * Spoof a fully-configured config so Config::GetHost()/GetWebPath() are safe.
	 * webpath '/' keeps the request URI and route key identical.
	 */
	private static function _spoofConfig(): void {
		Config::OverrideConfig([
			'host'     => 'http://localhost',
			'webpath'  => '/',
			'rootpath' => dirname(__DIR__, 2) . '/assets/',
			'theme'    => 'basic-blog',
			'types'    => ['tests'],
		]);
	}

	/**
	 * Create a temp redirects.yaml with the given content and return its path.
	 */
	private function _tempRedirects(string $content): string {
		$path = tempnam(sys_get_temp_dir(), 'redirects_.yaml');
		file_put_contents($path, $content);
		return $path;
	}

	public static function setUpBeforeClass(): void {
		// Register the routes the way routes.php does for each redirect entry:
		// the (webpath-relative) source maps to RedirectController with a
		// ["location" => ..., "code" => ...] payload.
		Route::RegisterRoute('/redirects/test', 'MarkdownMaster\Controllers\RedirectController', [
			'location' => '/posts.html',
			'code'     => 301,
		]);
		// A route registered with no payload (missing location param).
		Route::RegisterRoute('/redirects/none', 'MarkdownMaster\Controllers\RedirectController', []);
	}

	/**
	 * A registered redirect route resolves to a RedirectController carrying the
	 * location/code params, exactly as routes.php wires them up.
	 */
	public function testGetControllerResolvesRedirectRoute(): void {
		self::_spoofConfig();

		$request = $this->_setupRequest();
		$controller = $request->getController();

		self::assertInstanceOf(RedirectController::class, $controller);
		self::assertSame('/posts.html', $controller->params['location']);
		self::assertSame(301, $controller->params['code']);
	}

	/**
	 * _exec() throws (before any header() or exit()) when no location param
	 * is present.
	 */
	public function testMissingLocationThrows(): void {
		self::_spoofConfig();

		$request = $this->_setupRequest('/redirects/none');
		$controller = $request->getController();
		self::assertInstanceOf(RedirectController::class, $controller);

		$this->expectException(Exception::class);
		$this->expectExceptionMessage('Redirect needs a location parameter');
		$controller->get();
	}

	/**
	 * A default (no-arg) Load() is always safe — it returns an array whether
	 * or not a dist/redirects.yaml exists in this environment (that file is
	 * gitignored, so its presence is not guaranteed in CI).
	 */
	public function testLoadDefaultFileReturnsArray(): void {
		$data = Redirects::Load();
		self::assertTrue(is_array($data));
	}

	/**
	 * A valid redirects.yaml is parsed into ["location" => ..., "code" => ...]
	 * entries; a bare path defaults to 301 and an ", 30X" suffix is captured.
	 */
	public function testLoadParsesLocationsAndCodes(): void {
		$path = $this->_tempRedirects(
			'/old: /new' . PHP_EOL . '/temp: /home, 302' . PHP_EOL . '/ext: https://other.com/page'
		);

		$data = Redirects::Load($path);

		self::assertSame('/new', $data['/old']['location']);
		self::assertSame(301, (int) $data['/old']['code']);
		self::assertSame('/home', $data['/temp']['location']);
		self::assertSame(302, (int) $data['/temp']['code']);
		self::assertSame('https://other.com/page', $data['/ext']['location']);
		self::assertSame(301, (int) $data['/ext']['code']);
		self::assertCount(3, $data);

		@unlink($path);
	}

	/**
	 * When there is no redirects.yaml at all, Load() returns an empty array
	 * (site stays up) instead of erroring.
	 */
	public function testLoadMissingFileReturnsEmpty(): void {
		$data = Redirects::Load(sys_get_temp_dir() . '/redirects-never-exists-' . uniqid() . '.yaml');
		self::assertSame([], $data);
	}

	/**
	 * An empty (or whitespace-only) redirects.yaml yields no redirects.
	 */
	public function testLoadEmptyFileReturnsEmpty(): void {
		$path = $this->_tempRedirects('   ');

		self::assertSame([], Redirects::Load($path));

		@unlink($path);
	}

	/**
	 * Malformed YAML is treated as "no redirects" so a bad file never takes
	 * down the site.
	 */
	public function testLoadMalformedYamlReturnsEmpty(): void {
		$path = $this->_tempRedirects('foo: [bar');

		self::assertSame([], Redirects::Load($path));

		@unlink($path);
	}

	/**
	 * A redirects file whose top level is not a mapping (a bare YAML scalar)
	 * is ignored.  (Note: a YAML *sequence* is an array and is iterated by
	 * both the server and the client, so it is not tested here as "empty".)
	 */
	public function testLoadNonMappingYamlReturnsEmpty(): void {
		$path = $this->_tempRedirects('not-a-mapping');

		self::assertSame([], Redirects::Load($path));

		@unlink($path);
	}
}
