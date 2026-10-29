const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');

const CHROME_PATH = 'C:\\Users\\Axioo Pongo\\AppData\\Local\\hermes\\tools\\chromium-1208\\chrome-win64\\chrome.exe';
const BASE_URL = 'http://temukampus.test';
const SCREENSHOT_DIR = path.resolve(__dirname, '..', 'docs', 'screenshots');

if (!fs.existsSync(SCREENSHOT_DIR)) {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

const VIEWPORTS = [
  { name: 'mobile', width: 360, height: 800, scale: 1 },
  { name: 'tablet', width: 768, height: 1024, scale: 1 },
  { name: 'desktop', width: 1440, height: 900, scale: 1 },
];

const PAGES = [
  { id: 'beranda', path: '/', auth: null },
  { id: 'acara', path: '/acara', auth: null },
  { id: 'detail-event', path: '/e/seminar-ai-2026', auth: null },
  { id: 'login', path: '/login', auth: null },
  { id: 'register', path: '/register', auth: null },
  { id: 'tiket-saya', path: '/tiket', auth: 10 },
  { id: 'tiket-detail', path: '/tiket/TK-D9K49Q', auth: 10 },
  { id: 'panitia-wizard', path: '/panitia/acara/buat', auth: 2 },
  { id: 'admin-dashboard', path: '/admin', auth: 1 },
  { id: 'dev-komponen', path: '/_dev/komponen', auth: null },
  { id: 'dev-halaman', path: '/_dev/halaman', auth: null },
];

class CdpClient {
  constructor(wsUrl) {
    this.wsUrl = wsUrl;
    this.ws = null;
    this.id = 1;
    this.callbacks = new Map();
  }

  async connect() {
    return new Promise((resolve, reject) => {
      this.ws = new WebSocket(this.wsUrl);
      this.ws.onopen = () => resolve();
      this.ws.onerror = (err) => reject(err);
      this.ws.onmessage = (msg) => {
        const data = JSON.parse(msg.data);
        if (data.id && this.callbacks.has(data.id)) {
          const { res, rej } = this.callbacks.get(data.id);
          this.callbacks.delete(data.id);
          if (data.error) {
            rej(new Error(data.error.message));
          } else {
            res(data.result);
          }
        }
      };
    });
  }

  async send(method, params = {}) {
    return new Promise((res, rej) => {
      const id = this.id++;
      this.callbacks.set(id, { res, rej });
      this.ws.send(JSON.stringify({ id, method, params }));
    });
  }

  close() {
    if (this.ws) {
      this.ws.close();
    }
  }
}

async function run() {
  const tempDir = path.join(process.env.TEMP, 'tk-audit-' + Date.now());
  const chrome = spawn(CHROME_PATH, [
    '--headless=new',
    '--remote-debugging-port=9333',
    '--user-data-dir=' + tempDir,
    '--disable-gpu',
    '--no-first-run',
    '--hide-scrollbars',
  ]);

  console.log('Connecting to Chromium headless...');
  let version = null;
  for (let i = 0; i < 30; i++) {
    await new Promise((r) => setTimeout(r, 300));
    try {
      const r = await fetch('http://127.0.0.1:9333/json/version');
      if (r.ok) {
        version = await r.json();
        break;
      }
    } catch (e) {}
  }

  if (!version) {
    console.error('Could not connect to Chrome CDP');
    chrome.kill();
    return;
  }

  // Create new target/tab
  const newTabRes = await fetch('http://127.0.0.1:9333/json/new?' + encodeURIComponent('about:blank'), { method: 'PUT' });
  const target = await newTabRes.json();
  const cdp = new CdpClient(target.webSocketDebuggerUrl);
  await cdp.connect();

  await cdp.send('Page.enable');
  await cdp.send('DOM.enable');
  await cdp.send('Runtime.enable');
  await cdp.send('Network.enable');

  const auditResults = [];
  let currentAuth = null;

  for (const page of PAGES) {
    console.log(`\n========================================\nAuditing page: ${page.id} (${page.path})`);
    
    // Auth switch or refresh if needed
    if (page.auth) {
      await cdp.send('Page.navigate', { url: `${BASE_URL}/_dev/masuk/${page.auth}` });
      await new Promise((r) => setTimeout(r, 800));
      currentAuth = page.auth;
    } else if (currentAuth !== null) {
      console.log('  Clearing cookies for guest...');
      await cdp.send('Network.clearBrowserCookies');
      currentAuth = null;
    }

    const pageAudit = {
      id: page.id,
      path: page.path,
      auth: page.auth,
      viewports: {},
    };

    for (const vp of VIEWPORTS) {
      console.log(`  -> Testing viewport: ${vp.width}x${vp.height} (${vp.name})`);

      await cdp.send('Emulation.setDeviceMetricsOverride', {
        width: vp.width,
        height: vp.height,
        deviceScaleFactor: vp.scale,
        mobile: vp.width < 768,
      });

      await cdp.send('Page.navigate', { url: `${BASE_URL}${page.path}` });
      await new Promise((r) => setTimeout(r, 800));

      // Run in-page evaluation
      const evalRes = await cdp.send('Runtime.evaluate', {
        returnByValue: true,
        expression: `
          (() => {
            const root = document.documentElement;
            const body = document.body;

            // 1. Horizontal scroll check
            const scrollW = Math.max(root.scrollWidth, body ? body.scrollWidth : 0);
            const clientW = window.innerWidth;
            const hasHorizontalScroll = scrollW > clientW + 1;

            // Find elements overflowing client width (excluding debugbar)
            const overflowElements = [];
            document.querySelectorAll('*').forEach(el => {
              if (el.closest('.phpdebugbar') || el.closest('#phpdebugbar')) return;
              const r = el.getBoundingClientRect();
              if (r.width > 0 && r.height > 0 && r.right > clientW + 2) {
                const cls = el.className && typeof el.className === 'string' ? el.className.slice(0, 50) : '';
                overflowElements.push({
                  tag: el.tagName.toLowerCase(),
                  id: el.id,
                  class: cls,
                  right: Math.round(r.right),
                  width: Math.round(r.width)
                });
              }
            });

            // 2. Headings hierarchy
            const headings = Array.from(document.querySelectorAll('h1, h2, h3, h4, h5, h6')).map(h => ({
              level: parseInt(h.tagName[1]),
              text: h.innerText ? h.innerText.trim().slice(0, 50) : ''
            }));
            const h1Count = headings.filter(h => h.level === 1).length;

            // 3. Touch target sizes (<44x44) for buttons, links, inputs (excluding debugbar)
            const smallTargets = [];
            document.querySelectorAll('button, a, input:not([type=hidden]), select, textarea, [role="button"]').forEach(el => {
              if (el.closest('.phpdebugbar') || el.closest('#phpdebugbar')) return;
              if (el.classList.contains('sr-only')) return;
              if (el.offsetParent === null && el.offsetWidth === 0 && el.offsetHeight === 0) return;

              // Checkbox/radio wrapped by accessible label
              if (el.tagName === 'INPUT' && (el.type === 'checkbox' || el.type === 'radio')) {
                const label = el.closest('label');
                if (label) {
                  const lr = label.getBoundingClientRect();
                  if (lr.width >= 44 && lr.height >= 44) return;
                }
              }

              const r = el.getBoundingClientRect();
              // Inline link exception in prose/paragraphs (WCAG 2.5.8)
              const isInline = window.getComputedStyle(el).display === 'inline';
              if (isInline && el.tagName === 'A' && el.parentElement && ['P', 'SPAN', 'LABEL'].includes(el.parentElement.tagName)) {
                return;
              }

              const isSmall = (r.width < 44 || r.height < 44);
              if (isSmall && r.width > 0 && r.height > 0) {
                smallTargets.push({
                  tag: el.tagName.toLowerCase(),
                  text: (el.innerText || el.getAttribute('aria-label') || el.name || '').trim().slice(0, 30),
                  width: Math.round(r.width),
                  height: Math.round(r.height)
                });
              }
            });

            // 4. Images alt check
            const imagesWithoutAlt = [];
            document.querySelectorAll('img').forEach(img => {
              if (img.closest('.phpdebugbar')) return;
              if (!img.hasAttribute('alt')) {
                imagesWithoutAlt.push(img.src.slice(-30));
              }
            });

            // 5. Check if Signal text exists on white/paper
            const invalidSignalText = [];
            document.querySelectorAll('*').forEach(el => {
              if (el.closest('.phpdebugbar')) return;
              const style = window.getComputedStyle(el);
              if (style.color === 'rgb(255, 122, 47)') {
                invalidSignalText.push({
                  tag: el.tagName.toLowerCase(),
                  text: el.innerText ? el.innerText.trim().slice(0, 30) : ''
                });
              }
            });

            // 6. Skip link presence
            const skipLink = document.querySelector('a[href="#konten"]');
            const hasSkipLink = !!skipLink;

            return {
              scrollW,
              clientW,
              hasHorizontalScroll,
              overflowCount: overflowElements.length,
              overflowSample: overflowElements.slice(0, 5),
              headings,
              h1Count,
              smallTargetsCount: smallTargets.length,
              smallTargetsSample: smallTargets.slice(0, 5),
              imagesWithoutAltCount: imagesWithoutAlt.length,
              invalidSignalTextCount: invalidSignalText.length,
              hasSkipLink
            };
          })()
        `,
      });

      const metrics = evalRes.result.value;

      // Capture screenshot
      const shot = await cdp.send('Page.captureScreenshot', {
        format: 'png',
        captureBeyondViewport: false,
      });

      const screenshotFilename = `${page.id}-${vp.width}.png`;
      const screenshotPath = path.join(SCREENSHOT_DIR, screenshotFilename);
      fs.writeFileSync(screenshotPath, Buffer.from(shot.data, 'base64'));

      console.log(`     Screenshot: docs/screenshots/${screenshotFilename}`);
      console.log(`     Horizontal scroll: ${metrics.hasHorizontalScroll ? 'FAIL (' + metrics.scrollW + ' > ' + metrics.clientW + ')' : 'OK'}`);
      console.log(`     H1 count: ${metrics.h1Count} (total headings: ${metrics.headings.length})`);
      console.log(`     Small touch targets: ${metrics.smallTargetsCount}`);
      console.log(`     Images without alt: ${metrics.imagesWithoutAltCount}`);
      console.log(`     Invalid signal-500 text: ${metrics.invalidSignalTextCount}`);

      pageAudit.viewports[vp.width] = {
        metrics,
        screenshot: screenshotFilename,
      };
    }

    // Zoom 200% reflow check
    console.log(`  -> Testing 200% zoom reflow (1440/2 = 720 effective)...`);
    await cdp.send('Emulation.setDeviceMetricsOverride', {
      width: 1440,
      height: 900,
      deviceScaleFactor: 2,
      mobile: false,
    });
    await cdp.send('Emulation.setPageScaleFactor', { pageScaleFactor: 2 });
    await new Promise((r) => setTimeout(r, 400));
    const zoomEval = await cdp.send('Runtime.evaluate', {
      returnByValue: true,
      expression: `
        (() => {
          return {
            scrollW: document.documentElement.scrollWidth,
            clientW: window.innerWidth,
            overflow: document.documentElement.scrollWidth > window.innerWidth + 2
          };
        })()
      `,
    });
    pageAudit.zoom200 = zoomEval.result.value;
    console.log(`     Zoom 200% overflow: ${pageAudit.zoom200.overflow ? 'FAIL' : 'OK'}`);

    // prefers-reduced-motion check
    await cdp.send('Emulation.setEmulatedMedia', {
      features: [{ name: 'prefers-reduced-motion', value: 'reduce' }],
    });
    const motionEval = await cdp.send('Runtime.evaluate', {
      returnByValue: true,
      expression: `
        (() => {
          const div = document.createElement('div');
          div.className = 'transition-all duration-300';
          document.body.appendChild(div);
          const dur = window.getComputedStyle(div).transitionDuration;
          div.remove();
          const durSeconds = parseFloat(dur);
          return {
            transitionDuration: dur,
            isReduced: dur === '0.00001s' || dur === '0.01ms' || dur === '0s' || dur === '1e-05s' || durSeconds <= 0.0001
          };
        })()
      `,
    });
    pageAudit.reducedMotion = motionEval.result.value;
    console.log(`     Reduced motion check: ${pageAudit.reducedMotion.isReduced ? 'OK (' + pageAudit.reducedMotion.transitionDuration + ')' : 'FAIL (' + pageAudit.reducedMotion.transitionDuration + ')'}`);

    // Reset media emulation
    await cdp.send('Emulation.setEmulatedMedia', { features: [] });

    auditResults.push(pageAudit);
  }

  // Write JSON report
  const reportPath = path.resolve(__dirname, '..', 'docs', 'qa-audit-raw.json');
  fs.writeFileSync(reportPath, JSON.stringify(auditResults, null, 2));
  console.log(`\nAudit complete! Raw report saved to: ${reportPath}`);

  cdp.close();
  chrome.kill();
  try {
    fs.rmSync(tempDir, { recursive: true, force: true });
  } catch (e) {}
}

run().catch((err) => {
  console.error('Audit failed:', err);
  process.exit(1);
});
