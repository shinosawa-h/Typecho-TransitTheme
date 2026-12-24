window.MIGE = (function () {var PREFIX = 'mige';
var DEFAULTS = {selector: 'p,li,dd,dt,blockquote,figcaption,h1,h2,h3,h4,h5,h6,td,th,caption',
exclude: 'pre,code,kbd,samp,var,ruby,math,svg,img,picture,video,audio,' +
'canvas,iframe,object,embed,input,button,select,textarea,sup,sub,' +
'[data-typography="skip"],.' + PREFIX + '-skip',
minGap: 0.125,
wrapGap: 0.25,
spaceStretch: 0.25,
observeResize: true,
observeFonts: true,
batch: true};
var EPS = 0.35;
var GRID_RANGES = [
[0x2E80, 0x2FDF],
[0x2FF0, 0x2FFF],
[0x3000, 0x303E],
[0x3040, 0x30FF],
[0x3100, 0x312F],
[0x3190, 0x31FF],
[0x3200, 0x33FF],
[0x3400, 0x4DBF],
[0x4E00, 0x9FFF],
[0xF900, 0xFAFF],
[0xFE10, 0xFE1F],
[0xFE30, 0xFE4F],
[0xFF01, 0xFF60],
[0xFFE0, 0xFFE6],
[0x20000, 0x3FFFF]
];
var SHARED_PUNCT = {0x2014:1, 0x2018:1, 0x2019:1, 0x201A:1, 0x201B:1,
0x201C:1, 0x201D:1, 0x201E:1, 0x2026:1, 0x2027:1, 0x2E3A:1};
function isGridCP(cp) {if (cp < 0x2E80) return false;
for (var i = 0; i < GRID_RANGES.length; i++) {if (cp >= GRID_RANGES[i][0] && cp <= GRID_RANGES[i][1]) return true;}
return false;}
function isTightCP(cp) {if (SHARED_PUNCT[cp]) return true;
if (cp >= 0x3001 && cp <= 0x3003) return true;
if (cp >= 0x3008 && cp <= 0x3011) return true;
if (cp >= 0x3014 && cp <= 0x301F) return true;
if (cp === 0x30FB) return true;
if (cp >= 0xFF01 && cp <= 0xFF0F && cp !== 0xFF03 && cp !== 0xFF04 &&
cp !== 0xFF05 && cp !== 0xFF06 && cp !== 0xFF0A && cp !== 0xFF0B &&
cp !== 0xFF0D) return true;
if (cp >= 0xFF1A && cp <= 0xFF1F && cp !== 0xFF1C && cp !== 0xFF1D &&
cp !== 0xFF1E) return true;
if (cp === 0xFF3B || cp === 0xFF3D || cp === 0xFF5B || cp === 0xFF5D ||
cp === 0xFF5F || cp === 0xFF60) return true;
return false;}
function isSpaceCP(cp) {return cp === 0x20 || cp === 0x09 || cp === 0x0A || cp === 0x0D || cp === 0x0C;}
var ALNUM_RE = /[0-9A-Za-z\u00AA\u00B2\u00B3\u00B5\u00B9\u00BA\u00BC-\u00BE\u00C0-\u00D6\u00D8-\u00F6\u00F8-\u02AF\u0370-\u03FF\u0400-\u052F\u0590-\u05FF\u0600-\u06FF\u0900-\u0DFF\u0E00-\u0EFF\u1E00-\u1FFF\u2070-\u2079\u2080-\u2089\u2150-\u218F\uAC00-\uD7AF]/;
function codePoints(str) {var out = [];
for (var i = 0; i < str.length; i++) {var c = str.charCodeAt(i);
if (c >= 0xD800 && c <= 0xDBFF && i + 1 < str.length) {var d = str.charCodeAt(i + 1);
if (d >= 0xDC00 && d <= 0xDFFF) {out.push({ cp: (c - 0xD800) * 0x400 + (d - 0xDC00) + 0x10000, s: str.substr(i, 2) });
i++;
continue;}}
out.push({ cp: c, s: str.charAt(i) });}
return out;}
var matchesFn = (function () {var p = typeof Element !== 'undefined' ? Element.prototype : {};
return p.matches || p.msMatchesSelector || p.webkitMatchesSelector || function () { return false; };})();
function matches(el,sel){return !!sel&&matchesFn.call(el,sel);}
function css(el){return getComputedStyle(el);}
function px(v){var n=parseFloat(v);return isNaN(n)?0:n;}
function hasClass(el,c){return(' '+el.className+' ').indexOf(' '+c+' ')>=0;}
function addClass(el,c){if(!hasClass(el,c))el.className=(el.className?el.className+' ':'')+c;}
function removeClass(el, c) {el.className = (' ' + el.className + ' ').replace(' ' + c + ' ', ' ').replace(/^\s+|\s+$/g, '');
if (!el.className) el.removeAttribute('class');}
function tidyStyle(el) {if (el.getAttribute('style') !== null && !el.style.cssText) el.removeAttribute('style');}
function firstRect(el){var r=el.getClientRects();return r.length?r[0]:null;}
function lastRect(el){var r=el.getClientRects();return r.length?r[r.length-1]:null;}
function sameLine(a,b){var overlap = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
return overlap > 0.5 * Math.min(a.height, b.height);}
var styleInjected = false;
function injectStyle() {if (styleInjected || typeof document === 'undefined') return;
styleInjected = true;
var s = document.createElement('style');
s.setAttribute('data-' + PREFIX, '');
s.appendChild(document.createTextNode(
'.' + PREFIX + '-g{font-kerning:none;-webkit-font-kerning:none}' +
'.' + PREFIX + '-z{font-size:0!important;letter-spacing:0!important;word-spacing:0!important}' +
'.' + PREFIX + '-nobreak{white-space:nowrap}'
));
(document.head || document.documentElement).appendChild(s);}
function repeat(s, n) { var o = ''; while (n-- > 0) o += s; return o; }
function probeWidth(parent, text) {var p = document.createElement('span');
p.style.cssText = 'position:absolute;left:0;top:0;visibility:hidden;white-space:nowrap;' +
'letter-spacing:0;word-spacing:0;text-indent:0;margin:0;padding:0;border:0';
p.appendChild(document.createTextNode(text));
parent.appendChild(p);
var w = p.getBoundingClientRect().width;
parent.removeChild(p);
return w;}
function measureCell(block, cache) {var cs = css(block);
var key = [cs.fontFamily, cs.fontSize, cs.fontWeight, cs.fontStyle, cs.fontStretch,
cs.fontFeatureSettings, cs.fontVariant, cs.textSpacingTrim, cs.textAutospace].join('|');
if (cache[key]) return cache[key];
var n = 20;
var cell = probeWidth(block, repeat('\u4E00', n)) / n;
var kana = probeWidth(block, repeat('\u3042', n)) / n;
var punct = probeWidth(block, repeat('\u4E00\uFF0C\u4E00\u3002\u300C\u4E00\u300D', 4)) / 28;
var res = { cell: cell, ok: true, warning: null };
if (!(cell > 0)) {res.ok = false; res.warning = 'no CJK font metrics';} else if (Math.abs(kana - cell) * n > 1) {res.ok = false; res.warning = 'kana are proportional (font or palt feature); grid cannot hold';} else if (Math.abs(punct - cell) * 28 > 1) {res.warning = 'CJK punctuation is not full-width (text-spacing-trim?); expect drift after punctuation';}
cache[key] = res;
return res;}
var ATOMIC_DISPLAY = /^(inline-block|inline-flex|inline-grid|inline-table)$/;
var BLOCK_DISPLAY = /^(block|flex|grid|table|list-item|flow-root|table-.*)$/;
function blockEligible(block) {var cs = css(block);
var wm = cs.writingMode || cs.webkitWritingMode || 'horizontal-tb';
if (wm !== 'horizontal-tb' && wm !== 'lr' && wm !== 'lr-tb') return 'vertical writing mode';
if (cs.direction === 'rtl') return 'rtl';
if (/^pre/.test(cs.whiteSpace) || cs.whiteSpace === 'break-spaces') return 'preformatted';
var ta = cs.textAlign;
if (ta === 'center' || ta === 'right' || ta === 'end' || ta === '-webkit-center' ||
ta === '-webkit-right') return 'text-align: ' + ta;
return null;}
function makeSpan(cls, text) {var s = document.createElement('span');
s.className = PREFIX + '-' + cls;
s.appendChild(document.createTextNode(text));
return s;}
var NBREAK_RE = /([A-Za-z0-9\u4E00-\u9FFF]+[\u00B9\u00B2\u00B3\u2070-\u209C]+|——+|……+|\d{1,3}(?:,\d{3})+(?:\.\d+)?(?:%|‰|℃)?|\d+\.\d+(?:%|‰|℃)?|\d+(?:%|‰|℃|°C|°F))/g;
function protectFields(block, opts) {var walker = document.createTreeWalker(block, 4, null, false);
var nodes = [], node, i, j;
while ((node = walker.nextNode())) nodes.push(node);
for (i = 0; i < nodes.length; i++) {node = nodes[i];
var parent = node.parentNode, excluded = false;
while (parent && parent !== block) {if (parent.nodeType === 1 && matches(parent, opts.exclude)) { excluded = true; break; }
parent = parent.parentNode;}
if (excluded) continue;
var text = node.nodeValue, last = 0, match, frag = null;
NBREAK_RE.lastIndex = 0;
while ((match = NBREAK_RE.exec(text))) {if (!frag) frag = document.createDocumentFragment();
if (match.index > last) frag.appendChild(document.createTextNode(text.slice(last, match.index)));
var span = makeSpan('nobreak', match[0]);
frag.appendChild(span);
last = match.index + match[0].length;}
if (frag) {if (last < text.length) frag.appendChild(document.createTextNode(text.slice(last)));
node.parentNode.replaceChild(frag, node);}}}
function segmentBlock(block, opts) {protectFields(block, opts);
var blockFS = px(css(block).fontSize);
var tokens = [];
var spans = [];
function walk(node, gridAllowed) {var child = node.firstChild;
while (child) {var next = child.nextSibling;
if (child.nodeType === 3) {splitText(child, gridAllowed);} else if (child.nodeType === 1) {var tag = child.tagName.toLowerCase();
if (tag === 'br') {tokens.push({ type: 'break' });} else if (tag === 'wbr' || tag === 'script' || tag === 'style' || tag === 'template') {} else {var cs = css(child);
if (cs.display === 'none') {} else if (BLOCK_DISPLAY.test(cs.display) || cs.position === 'absolute' ||
cs.position === 'fixed' || (cs.cssFloat || cs.styleFloat) !== 'none') {tokens.push({ type: 'break' });} else if (matches(child, opts.exclude) || ATOMIC_DISPLAY.test(cs.display)) {tokens.push({ type: 'atom', el: child, alnum: true });} else {var sameSize = Math.abs(px(cs.fontSize) - blockFS) < 0.01;
walk(child, gridAllowed && sameSize);}}}
child = next;}}
function splitText(textNode, gridAllowed) {var cps = codePoints(textNode.nodeValue);
if (!cps.length) return;
var frag = document.createDocumentFragment();
var curType = null, buf = '';
function flush() {if (!buf) return;
var span = makeSpan(curType === 'grid' ? 'g' : curType === 'space' ? 's' : 't', buf);
frag.appendChild(span);
spans.push(span);
var tok = { type: curType, el: span, text: buf };
if (curType === 'text') tok.alnum = ALNUM_RE.test(buf);
tokens.push(tok);
buf = '';}
for (var i = 0; i < cps.length; i++) {var cp = cps[i].cp;
var t = isSpaceCP(cp) ? 'space' : (gridAllowed && isGridCP(cp)) ? 'grid' : 'text';
if (t !== curType) { flush(); curType = t; }
buf += cps[i].s;}
flush();
textNode.parentNode.replaceChild(frag, textNode);}
walk(block, true);
var runs = [];
var prevGrid = null;
var pending = [];
function lastCP(str) { var c = codePoints(str); return c.length ? c[c.length - 1].cp : 0; }
function firstCP(str) { var c = codePoints(str); return c.length ? c[0].cp : 0; }
function finalize(nextGrid) {var first = -1, last = -1, alnum = false, i;
for (i = 0; i < pending.length; i++) {if (pending[i].type === 'text' || pending[i].type === 'atom') {if (first < 0) first = i;
last = i;
if (pending[i].alnum) alnum = true;}}
for (i = 0; i < pending.length; i++) {if (pending[i].type === 'space' && (first < 0 || i < first || i > last)) {addClass(pending[i].el, PREFIX + '-z');}}
if (first >= 0) {var inner = [];
for (i = first + 1; i < last; i++) if (pending[i].type === 'space') inner.push(pending[i].el);
runs.push({spaces: inner,
prev: prevGrid ? prevGrid.el : null,
first: pending[first].el,
last: pending[last].el,
next: nextGrid ? nextGrid.el : null,
alnum: alnum,
prevTight: prevGrid ? isTightCP(lastCP(prevGrid.text)) : false,
nextTight: nextGrid ? isTightCP(firstCP(nextGrid.text)) : false});}
pending = [];}
for (var k = 0; k < tokens.length; k++) {var tok = tokens[k];
if (tok.type === 'grid') {finalize(tok);
prevGrid = tok;} else if (tok.type === 'break') {finalize(null);
prevGrid = null;} else {pending.push(tok);}}
finalize(null);
return { runs: runs, spans: spans };}
function geometry(block, cellCache) {var rect = block.getBoundingClientRect();
if (!block.offsetWidth || !rect.width) return null;
var cs = css(block);
var scale = rect.width / block.offsetWidth;
var m = measureCell(block, cellCache);
return {scale: scale,
cell: m.cell,
ok: m.ok,
warning: m.warning,
x0: rect.left + (px(cs.borderLeftWidth) + px(cs.paddingLeft)) * scale,
right: rect.right - (px(cs.borderRightWidth) + px(cs.paddingRight)) * scale};}
function setMR(el, clientPx, scale) {if (el.__migeMR === undefined) el.__migeMR = el.style.marginRight;
el.style.marginRight = clientPx > 0.01 ? (clientPx / scale).toFixed(3) + 'px' : '0px';}
function clearMR(el) {if (el.__migeMR !== undefined) {el.style.marginRight = el.__migeMR;}}
function snapper(g) {return function (x) { return g.x0 + Math.ceil((x - g.x0 - EPS) / g.cell) * g.cell; };}
function minGaps(run, g, opts) {var m = run.alnum ? opts.minGap * g.cell : 0;
return { L: run.prevTight ? 0 : m, R: run.nextTight ? 0 : m };}
function leadingGap(run, g, opts, S, w, mins, snap) {var extra = snap(S + mins.L + w + mins.R) - S - w;
var L;
if (run.prevTight && !run.nextTight) L = 0;
else if (run.nextTight && !run.prevTight) L = Math.max(mins.L, extra / 2);
else L = extra / 2;
return Math.max(0, Math.min(L, g.right - S - 0.5));}
function stretchPlan(run, g, opts, T, mins, lR, oneSided) {if (!oneSided || !opts.spaceStretch || !run.spaces.length) return null;
var excess = T - mins.R;
if (excess < 0.05 * g.cell) return null;
var els = [];
for (var i = 0; i < run.spaces.length; i++) {var r = firstRect(run.spaces[i]);
if (r && r.width > 0 && sameLine(r, lR)) els.push(run.spaces[i]);}
if (!els.length) return null;
var add = Math.min(excess, els.length * opts.spaceStretch * g.cell);
return { els: els, each: add / els.length, total: add };}
function applyStretch(plan, g) {if (!plan) return;
for (var i = 0; i < plan.els.length; i++) setMR(plan.els[i], plan.each, g.scale);}
function placeRun(run, g, opts) {var snap = snapper(g), mins = minGaps(run, g, opts);
var fR = firstRect(run.first), lR = lastRect(run.last);
if (!fR || !lR) return;
var pR = run.prev ? lastRect(run.prev) : null;
var atLineStart = !pR || !sameLine(pR, fR);
var oneLine = sameLine(fR, lR);
var L = 0;
if (!atLineStart) {L = oneLine
? leadingGap(run, g, opts, pR.right, lR.right - fR.left, mins, snap)
: Math.max(0, Math.min(run.alnum && !run.prevTight ? opts.wrapGap * g.cell : 0,
g.right - pR.right - 0.5));
setMR(run.prev, L, g.scale);}
if (!run.next) { setMR(run.last, 0, g.scale); return; }
var R = (!atLineStart && oneLine) ? lR.right + (L - (fR.left - pR.right)) : lR.right;
var T = snap(R + mins.R) - R;
var oneSided = atLineStart || !oneLine || run.prevTight !== run.nextTight;
var st = stretchPlan(run, g, opts, T, mins, lR, oneSided);
if (st) { applyStretch(st, g); T -= st.total; }
setMR(run.last, T, g.scale);
for (var iter = 0; iter < 4; iter++) {var lR2 = lastRect(run.last), nR = firstRect(run.next);
if (!lR2 || !nR) return;
if (!sameLine(lR2, nR)) return;
var want = snap(lR2.right + mins.R);
if (Math.abs(nR.left - want) < EPS) return;
setMR(run.last, want - lR2.right, g.scale);}}
function predictRun(run, g, opts, shift, shiftRect) {var snap = snapper(g), mins = minGaps(run, g, opts);
var fR = firstRect(run.first), lR = lastRect(run.last);
if (!fR || !lR) return { L: null, T: null, shift: shift, rect: shiftRect };
var oneLine = sameLine(fR, lR);
var s = shiftRect && sameLine(fR, shiftRect) ? shift : 0;
var pR = run.prev ? lastRect(run.prev) : null;
var atLineStart = !pR || !sameLine(pR, fR);
var L = null, delta = 0;
if (!atLineStart) {L = oneLine
? leadingGap(run, g, opts, pR.right + s, lR.right - fR.left, mins, snap)
: Math.max(0, Math.min(run.alnum && !run.prevTight ? opts.wrapGap * g.cell : 0,
g.right - pR.right - s - 0.5));
delta = L - (fR.left - pR.right);}
var R = oneLine ? lR.right + s + delta : lR.right;
var T = run.next ? snap(R + mins.R) - R : 0;
var shiftAfter = (oneLine ? s + delta : 0) + T;
var st = run.next ? stretchPlan(run, g, opts, T, mins, lR,
atLineStart || !oneLine || run.prevTight !== run.nextTight) : null;
if (st) T -= st.total;
return { L: L, T: T, stretch: st, shift: shiftAfter, rect: lR };}
function verifyRun(run, g, opts) {if (!run.next) return true;
var lR = lastRect(run.last), nR = firstRect(run.next);
if (!lR || !nR || !sameLine(lR, nR)) return true;
var want = snapper(g)(lR.right + minGaps(run, g, opts).R);
return Math.abs(nR.left - want) < EPS;}
function placeBlock(rec, g, opts) {var runs = rec.runs, n = runs.length, i = 0, k, lastFail = -1;
while (i < n) {var plan = [], shift = 0, rect = null;
for (k = i; k < n; k++) {var p = predictRun(runs[k], g, opts, shift, rect);
plan.push(p);
shift = p.shift; rect = p.rect;}
for (k = 0; k < plan.length; k++) {var r = runs[i + k];
if (plan[k].L !== null) setMR(r.prev, plan[k].L, g.scale);
if (plan[k].T !== null) setMR(r.last, plan[k].T, g.scale);
applyStretch(plan[k].stretch, g);}
var bad = -1;
for (k = 0; k < plan.length; k++) {if (!verifyRun(runs[i + k], g, opts)) { bad = k; break; }}
if (bad < 0) break;
for (k = bad; k < plan.length; k++) {if (runs[i + k].prev) clearMR(runs[i + k].prev);
clearMR(runs[i + k].last);
for (var q = 0; q < runs[i + k].spaces.length; q++) clearMR(runs[i + k].spaces[q]);}
i += bad;
if (i === lastFail) { placeRun(runs[i], g, opts); i++; lastFail = -1; }
else lastFail = i;}}
function merge(a, b) {var o = {}, k;
for (k in a) if (a.hasOwnProperty(k)) o[k] = a[k];
if (b) for (k in b) if (b.hasOwnProperty(k)) o[k] = b[k];
return o;}
function collectBlocks(container, opts) {var list = [];
var found = container.querySelectorAll(opts.selector);
for (var i = 0; i < found.length; i++) list.push(found[i]);
if (!list.length || matches(container, opts.selector)) list.unshift(container);
return list;}
function attach(container, options) {if (!container || container.__mige) return container && container.__mige;
injectStyle();
var opts = merge(DEFAULTS, options);
addClass(container, PREFIX + '-block');
var blocks = [];
var warnings = [];
var observers = [];
var scheduled = false;
var destroyed = false;
function setup() {var els = collectBlocks(container, opts);
for (var i = 0; i < els.length; i++) {var el = els[i];
var reason = blockEligible(el);
if (reason) { warnings.push({ el: el, warning: 'skipped: ' + reason }); continue; }
var rec = { el: el };
addClass(el, PREFIX + '-block');
var seg = segmentBlock(el, opts);
rec.runs = seg.runs;
rec.spans = seg.spans;
blocks.push(rec);}}
function layout() {scheduled = false;
if (destroyed) return;
var cache = {};
var i, j;
for (i = 0; i < blocks.length; i++) {var runs = blocks[i].runs;
for (j = 0; j < runs.length; j++) {if (runs[j].prev) clearMR(runs[j].prev);
clearMR(runs[j].last);
for (var q = 0; q < runs[j].spaces.length; q++) clearMR(runs[j].spaces[q]);}}
var blockWarnings = [];
for (i = 0; i < blocks.length; i++) {var rec = blocks[i];
var g = geometry(rec.el, cache);
if (!g) continue;
if (g.warning) blockWarnings.push({ el: rec.el, warning: g.warning });
if (!g.ok) continue;
if (opts.batch) placeBlock(rec, g, opts);
else for (j = 0; j < rec.runs.length; j++) placeRun(rec.runs[j], g, opts);}
controller.warnings = warnings.concat(blockWarnings);}
function schedule() {if (scheduled || destroyed) return;
scheduled = true;
(window.requestAnimationFrame || function (f) { return setTimeout(f, 16); })(layout);}
function observe() {if (opts.observeResize) {if (typeof ResizeObserver !== 'undefined') {var lastW = container.getBoundingClientRect().width;
var ro = new ResizeObserver(function () {var w = container.getBoundingClientRect().width;
if (Math.abs(w - lastW) > 0.5) { lastW = w; schedule(); }});
ro.observe(container);
observers.push(function () { ro.disconnect(); });} else {window.addEventListener('resize', schedule);
observers.push(function () { window.removeEventListener('resize', schedule); });}}
if (opts.observeFonts && document.fonts) {if (document.fonts.ready) document.fonts.ready.then(schedule);
if (document.fonts.addEventListener) {document.fonts.addEventListener('loadingdone', schedule);
observers.push(function () { document.fonts.removeEventListener('loadingdone', schedule); });}} else if (opts.observeFonts) {window.addEventListener('load', schedule);
observers.push(function () { window.removeEventListener('load', schedule); });}}
function detach() {destroyed = true;
for (var i = 0; i < observers.length; i++) observers[i]();
for (i = 0; i < blocks.length; i++) {var rec = blocks[i], j;
for (j = 0; j < rec.runs.length; j++) {var last = rec.runs[j].last;
if (!hasClass(last, PREFIX + '-t') && !hasClass(last, PREFIX + '-g') &&
!hasClass(last, PREFIX + '-s')) {clearMR(last);
try { delete last.__migeMR; } catch (e) { last.__migeMR = undefined; }
tidyStyle(last);}}
for (j = 0; j < rec.spans.length; j++) {var s = rec.spans[j];
if (s.parentNode) s.parentNode.replaceChild(s.firstChild || document.createTextNode(''), s);}
var nb = rec.el.querySelectorAll('.' + PREFIX + '-nobreak');
for (j = 0; j < nb.length; j++) {var n = nb[j];
if (n.parentNode) n.parentNode.replaceChild(document.createTextNode(n.textContent), n);}
removeClass(rec.el, PREFIX + '-block');
tidyStyle(rec.el);
if (rec.el.normalize) rec.el.normalize();}
removeClass(container, PREFIX + '-block');
tidyStyle(container);
blocks = [];
delete container.__mige;}
var controller={detach:detach,warnings:[]};
container.__mige = controller;
setup();
layout();
observe();
return controller;}
return { attach: attach };})();
(function(){function init(){var el=document.querySelector('.post-content');if(el&&window.MIGE&&!el.__mige)window.MIGE.attach(el);}if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',init);}else{init();}})();
