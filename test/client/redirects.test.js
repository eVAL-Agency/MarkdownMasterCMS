/**
 * Test suite for Redirects (client-side)
 *
 * Covers CMS.initRedirects() (loading/parsing/normalising redirects.yaml)
 * and the link-rewriting performed by remarkable.links.
 *
 * @module CMS
 * @license The MIT License (MIT)
 * @copyright (c) 2023 - 2024 Charlie Powell
 * @copyright (c) 2025 eVAL Agency
 * @copyright (c) 2026 eVAL Agency
 * @author Charlie Powell
 * @see https://github.com/eVAL-Agency/MarkdownMasterCMS
 */

import {describe, expect, it, jest, test} from '@jest/globals';
import {JSDOM} from 'jsdom';
import {FakeResponse} from './fakeresponse';
import CMS from '../../src/app/cms';
import renderer from '../../src/app/addons/loader-remarkable';

// Deterministic origin so expected full URLs are stable across environments.
const dom = new JSDOM('<html></html>', { url: 'http://localhost/cms/' });
global.window = dom.window;
global.document = dom.window.document;

const yamlContent = '/old: /new\n/temp: /home, 302\n/ext: https://other.com/page\n';
const webpath = '/cms/';

/**
 * Build a CMS instance with the webpath set.  The CMS constructor registers
 * a "cms:config" listener, which is harmless in tests.
 */
function makeCMS() {
	const cms = new CMS(global.window);
	cms.config.webpath = webpath;
	return cms;
}

describe('CMS.initRedirects', () => {
	/**
	 * A valid redirects.yaml is parsed and stored under both a webpath-relative
	 * base key and a full-origin key.  Bare targets default to 301; an
	 * ", 30X" suffix is stripped from the stored target.
	 */
	it('stores normalised base and full-origin keys', async () => {
		const cms = makeCMS();

		fetch = jest.fn((url) => {
			const response = new FakeResponse();
			response._setSuccessfulContent(yamlContent, 'text/yaml');
			return Promise.resolve(response);
		});

		await cms.initRedirects();
		expect(fetch).toHaveBeenCalledWith('/cms/redirects.yaml');

		// webpath-relative keys -> fully resolved targets
		expect(cms.redirects['/cms/old']).toBe('http://localhost/cms/new');
		expect(cms.redirects['/cms/temp']).toBe('http://localhost/cms/home');
		expect(cms.redirects['/cms/ext']).toBe('https://other.com/page');

		// full-origin keys (used for in-app link navigation)
		expect(cms.redirects['http://localhost/cms/old']).toBe('http://localhost/cms/new');
		expect(cms.redirects['http://localhost/cms/temp']).toBe('http://localhost/cms/home');
		expect(cms.redirects['http://localhost/cms/ext']).toBe('https://other.com/page');

		fetch.mockRestore();
	});

	/**
	 * When redirects.yaml 404s, the redirects dict stays empty.
	 */
	it('leaves redirects empty on 404', async () => {
		const cms = makeCMS();

		fetch = jest.fn(() => {
			const response = new FakeResponse();
			response._setErrorNotFound();
			return Promise.resolve(response);
		});

		await cms.initRedirects();
		expect(Object.keys(cms.redirects)).toHaveLength(0);

		fetch.mockRestore();
	});

	/**
	 * A malformed redirects.yaml is treated as "no redirects" rather than
	 * failing the page load.
	 */
	it('leaves redirects empty on malformed yaml', async () => {
		const cms = makeCMS();

		fetch = jest.fn((url) => {
			const response = new FakeResponse();
			response._setSuccessfulContent('foo: [bar', 'text/yaml');
			return Promise.resolve(response);
		});

		await cms.initRedirects();
		expect(Object.keys(cms.redirects)).toHaveLength(0);

		fetch.mockRestore();
	});

	/**
	 * A non-mapping top level (a plain YAML scalar) yields no redirects.
	 */
	it('leaves redirects empty on a non-mapping yaml', async () => {
		const cms = makeCMS();

		fetch = jest.fn((url) => {
			const response = new FakeResponse();
			response._setSuccessfulContent('not-a-mapping\n', 'text/yaml');
			return Promise.resolve(response);
		});

		await cms.initRedirects();
		expect(Object.keys(cms.redirects)).toHaveLength(0);

		fetch.mockRestore();
	});

	/**
	 * A key and target that lack a leading "/" are still prefixed with the
	 * webpath / origin.
	 */
	it('stores redirects for keys and targets without a leading slash', async () => {
		const cms = makeCMS();

		fetch = jest.fn((url) => {
			const response = new FakeResponse();
			response._setSuccessfulContent('old: new\n', 'text/yaml');
			return Promise.resolve(response);
		});

		await cms.initRedirects();
		// key 'old' -> '/cms/old'; target 'new' -> 'http://localhost/cms/new'
		expect(cms.redirects['/cms/old']).toBe('http://localhost/cms/new');
		expect(cms.redirects['http://localhost/cms/old']).toBe('http://localhost/cms/new');

		fetch.mockRestore();
	});

	/**
	 * A fetch that throws is swallowed and leaves redirects empty.
	 */
	it('swallows fetch errors without throwing', async () => {
		const cms = makeCMS();

		fetch = jest.fn(() => {
			throw new Error('network');
		});

		await cms.initRedirects();
		expect(Object.keys(cms.redirects)).toHaveLength(0);

		fetch.mockRestore();
	});
});

describe('remarkable.links redirect replacement', () => {
	it('rewrites a rendered href found in window.CMS.redirects', () => {
		window.CMS = {
			redirects: {
				'http://localhost/cms/old.html': 'http://localhost/cms/new.html'
			}
		};

		const html = renderer('[old](http://localhost/cms/old.html)');
		expect(html).toContain('<a href="http://localhost/cms/new.html">old</a>');

		delete window.CMS;
	});

	/**
	 * A relative (webpath-relative) href that was stored as a base key is
	 * also rewritten, because initRedirects records both key forms.
	 */
	it('rewrites a relative href stored under a base key', () => {
		window.CMS = {
			redirects: {
				'/cms/old': 'http://localhost/cms/new'
			}
		};

		const html = renderer('[old](/cms/old)');
		expect(html).toContain('<a href="http://localhost/cms/new">old</a>');

		delete window.CMS;
	});

	/**
	 * With no window.CMS (or no redirects map), the href is left untouched.
	 */
	it('does not rewrite when there is no window.CMS', () => {
		delete window.CMS;

		const html = renderer('[old](http://localhost/cms/old.html)');
		expect(html).toContain('<a href="http://localhost/cms/old.html">old</a>');
	});

	/**
	 * A CMS whose redirects map does not include the href is left untouched.
	 */
	it('does not rewrite a href that is not in the redirects map', () => {
		window.CMS = {
			redirects: {
				'http://localhost/cms/other.html': 'http://localhost/cms/x.html'
			}
		};

		const html = renderer('[old](http://localhost/cms/old.html)');
		expect(html).toContain('<a href="http://localhost/cms/old.html">old</a>');

		delete window.CMS;
	});
});
