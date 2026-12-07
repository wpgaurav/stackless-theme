/*
 * Front-end test for the FAQ and Steps blocks.
 *
 * Needs a page built from tests/blocks/fixtures/ faq.html, steps.html, legacy/faq-attributes.html
 * and legacy/steps-attributes.html, in that order. Checks: closed answers use
 * hidden="until-found" and stay in the page's text; a click opens and closes an answer and keeps
 * aria-expanded in step; beforematch (find-in-page, text fragments) opens a closed answer;
 * steps without a typed number show their position; step titles are h4; no console errors.
 * Screenshots go to SHOTS.
 *
 * Usage:
 *   WP_URL=http://localhost:8896 PAGE=/md-parity-qa/ SHOTS=/tmp/shots node tests/blocks/md-parity.front.test.mjs
 */
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';
import { homedir } from 'node:os';

const require = createRequire(import.meta.url);
const expand = (p) => p.replace(/^~/, homedir());
const { chromium } = require(expand(process.env.PLAYWRIGHT_CORE || '~/Development/alpha-chat/node_modules/playwright-core'));
const CHROME = expand(process.env.CHROME || '~/Library/Caches/ms-playwright/chromium_headless_shell-1243/chrome-headless-shell-mac-arm64/chrome-headless-shell');
const URL = process.env.WP_URL || 'http://localhost:8896';
const PAGE = URL + (process.env.PAGE || '/md-parity-qa/');
const SHOTS = process.env.SHOTS || '';
if (SHOTS) mkdirSync(SHOTS, { recursive: true });

const failures = [];
const check = (ok, message) => {
	console.log(`${ok ? 'PASS' : 'FAIL'}  ${message}`);
	if (!ok) failures.push(message);
};
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

const browser = await chromium.launch({ executablePath: CHROME });

async function open(url, viewport = { width: 1280, height: 900 }) {
	const context = await browser.newContext({ viewport });
	const page = await context.newPage();
	const errors = [];
	page.on('console', (m) => m.type() === 'error' && !/^Failed to load resource/.test(m.text()) && errors.push(m.text()));
	page.on('pageerror', (e) => errors.push(String(e)));
	await page.goto(url, { waitUntil: 'load' });
	await wait(400);
	return { context, page, errors };
}

{
	const { context, page, errors } = await open(PAGE);
	const state = await page.evaluate(() => {
		const panels = Array.from(document.querySelectorAll('.faq-item .accordion-content'));
		return {
			total: panels.length,
			untilFound: panels.filter((p) => p.getAttribute('hidden') === 'until-found').length,
			plainHidden: panels.filter((p) => p.getAttribute('hidden') === '').length,
			// A closed until-found answer is rendered but skipped: its text is in the DOM.
			closedText: document.querySelector('#faq-2_1_answer')?.textContent.includes('Thirty days'),
			microdata: document.querySelectorAll('[itemscope], [itemprop]').length,
			schema: Array.from(document.querySelectorAll('script[type="application/ld+json"]')).filter((s) => s.textContent.includes('FAQPage')).length,
			h4: document.querySelectorAll('.stb-step h4.stb-step-title').length,
			h3: document.querySelectorAll('.stb-step h3').length,
		};
	});
	check(state.total === 10 && state.untilFound >= 1 && state.plainHidden === 0, `answers: closed ones are hidden="until-found", none plain hidden (${state.untilFound} of ${state.total})`);
	check(state.closedText, 'answers: a closed answer keeps its text in the page');
	check(state.microdata === 0 && state.schema === 1, `schema: no microdata, one FAQPage script (${state.schema})`);
	check(state.h4 === 9 && state.h3 === 0, `steps: titles are h4 (${state.h4})`);

	// Step badges: an empty badge shows its position.
	const badges = await page.evaluate(() => Array.from(document.querySelectorAll('.stb-steps')).map((list) => Array.from(list.querySelectorAll('.stb-step-number')).map((n) => n.textContent.trim() || getComputedStyle(n, '::before').content)));
	check(badges[0] && badges[0][0] === '1' && /counter/.test(String(badges[0][1])) && /counter/.test(String(badges[0][2])), `steps: empty badges are numbered by a counter (${JSON.stringify(badges[0])})`);
	const shot = await page.locator('.stb-steps').first().screenshot();
	check(shot.length > 0, 'steps: first list rendered');
	if (SHOTS) await page.locator('.stb-steps').first().screenshot({ path: `${SHOTS}/steps-counter.png` });

	// Click opens, a second click closes, and aria-expanded follows.
	const second = '#faq-1_2';
	await page.click(`${second} .accordion-title`);
	await wait(200);
	let item = await page.evaluate((s) => ({ active: document.querySelector(s).classList.contains('active'), hidden: document.querySelector(`${s} .accordion-content`).getAttribute('hidden'), expanded: document.querySelector(`${s} .accordion-title`).getAttribute('aria-expanded'), firstOpen: document.querySelector('#faq-1_1').classList.contains('active') }), second);
	check(item.active && item.hidden === null && item.expanded === 'true' && !item.firstOpen, 'click: opens the answer and closes the other one');
	if (SHOTS) await page.locator('#faq-1').screenshot({ path: `${SHOTS}/faq-open.png` });
	await page.click(`${second} .accordion-title`);
	await wait(200);
	item = await page.evaluate((s) => ({ active: document.querySelector(s).classList.contains('active'), hidden: document.querySelector(`${s} .accordion-content`).getAttribute('hidden'), expanded: document.querySelector(`${s} .accordion-title`).getAttribute('aria-expanded') }), second);
	check(!item.active && item.hidden === 'until-found' && item.expanded === 'false', 'click again: closes it back to hidden="until-found"');
	check(errors.length === 0, `no console errors ${errors.length ? JSON.stringify(errors.slice(0, 3)) : ''}`);
	await context.close();
}

// Find-in-page and text-fragment links reveal a closed until-found answer and fire beforematch on
// it. Automated browsers do not run either, so fire the event the browser would, and check the
// script opens the item properly (and closes the other one, as a click would).
{
	const { context, page, errors } = await open(PAGE);
	const item = await page.evaluate(() => {
		const panel = document.querySelector('#faq-1_3_answer');
		panel.dispatchEvent(new Event('beforematch', { bubbles: true }));
		return { supported: 'onbeforematch' in document.body, active: document.querySelector('#faq-1_3').classList.contains('active'), hidden: panel.getAttribute('hidden'), expanded: document.querySelector('#faq-1_3_question').getAttribute('aria-expanded'), firstOpen: document.querySelector('#faq-1_1').classList.contains('active') };
	});
	check(item.supported, 'beforematch: supported by this browser');
	check(item.active && item.hidden === null && item.expanded === 'true' && !item.firstOpen, `beforematch: opens the closed answer and closes the open one (${JSON.stringify(item)})`);
	check(errors.length === 0, `beforematch: no console errors ${errors.length ? JSON.stringify(errors.slice(0, 3)) : ''}`);
	await context.close();
}

// Phones.
{
	const { context, page, errors } = await open(PAGE, { width: 375, height: 812 });
	const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
	check(!overflow, '375px: no sideways scroll');
	if (SHOTS) await page.screenshot({ path: `${SHOTS}/md-parity-375.png`, fullPage: true });
	check(errors.length === 0, `375px: no console errors ${errors.length ? JSON.stringify(errors.slice(0, 3)) : ''}`);
	await context.close();
}

await browser.close();
console.log(failures.length ? `\n${failures.length} failed` : '\nAll passed');
process.exit(failures.length ? 1 : 0);
