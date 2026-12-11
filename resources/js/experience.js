/**
 * Public-site motion & 3D layer. Loaded only on pages that opt in with
 * <body data-experience>, so the back office bundle stays light.
 *
 * Everything degrades gracefully: without WebGL the hero keeps its CSS
 * gradient, and with prefers-reduced-motion every effect renders statically.
 */

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(pointer: fine)').matches;
/* Phones, data-saver and low-end machines get the still version of the heavier effects. */
const lightweight = !finePointer
    || window.innerWidth < 768
    || navigator.connection?.saveData === true
    || (navigator.hardwareConcurrency || 8) <= 4
    || (navigator.deviceMemory || 8) <= 4;

/* ------------------------------------------------------------------ */
/* 1. Silk fabric hero: a single full-screen WebGL fragment shader.     */
/* ------------------------------------------------------------------ */

const VERTEX = `
attribute vec2 aPos;
void main() { gl_Position = vec4(aPos, 0.0, 1.0); }
`;

const FRAGMENT = `
precision highp float;
uniform vec2 uRes;
uniform float uTime;
uniform vec2 uMouse;
uniform float uScroll;
uniform float uLight;

float hash(vec2 p) { return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }
float noise(vec2 p) {
    vec2 i = floor(p), f = fract(p);
    vec2 u = f * f * (3.0 - 2.0 * f);
    return mix(mix(hash(i), hash(i + vec2(1.0, 0.0)), u.x), mix(hash(i + vec2(0.0, 1.0)), hash(i + vec2(1.0, 1.0)), u.x), u.y);
}
float fbm(vec2 p) {
    float v = 0.0, a = 0.5;
    for (int i = 0; i < 4; i++) { v += a * noise(p); p = p * 2.03 + vec2(1.7, 9.2); a *= 0.5; }
    return v;
}

/* Height of the draped fabric: long diagonal folds warped by noise, plus a ripple under the cursor. */
float silk(vec2 p, vec2 m) {
    float t = uTime * 0.11;
    vec2 q = vec2(fbm(p * 0.9 + vec2(0.0, t)), fbm(p * 0.9 + vec2(5.2, 1.3) - t));
    float folds = sin(p.x * 1.9 + p.y * 0.9 + q.x * 4.2 + t * 2.4) * 0.5 + 0.5;
    folds += 0.35 * sin(p.x * 3.7 - p.y * 1.6 + q.y * 3.0 - t * 1.7);
    float d = length(p - m);
    float ripple = 0.10 * exp(-d * d * 2.6) * sin(d * 13.0 - uTime * 2.6);
    return folds * 0.75 + fbm(p * 1.4 + q * 1.8) * 0.3 + ripple;
}

void main() {
    float s = min(uRes.x, uRes.y);
    vec2 p = (gl_FragCoord.xy - 0.5 * uRes) / s * 1.7;
    p.y += uScroll * 0.9;
    vec2 m = (uMouse - 0.5) * (uRes / s) * 1.7;
    m.y += uScroll * 0.9;

    float h = silk(p, m);
#ifdef USE_DERIVATIVES
    /* One fabric sample per pixel: the slope comes from neighbouring pixels for free. */
    vec2 slope = vec2(dFdx(h), dFdy(h)) * s / 1.7;
    vec3 n = normalize(vec3(-slope, 3.2));
#else
    float e = 0.012;
    float hx = silk(p + vec2(e, 0.0), m);
    float hy = silk(p + vec2(0.0, e), m);
    vec3 n = normalize(vec3(-(hx - h) / e, -(hy - h) / e, 3.2));
#endif

    vec3 l = normalize(vec3(-0.45, 0.55, 0.75));
    float diff = max(dot(n, l), 0.0);
    float spec = pow(max(dot(reflect(-l, n), vec3(0.0, 0.0, 1.0)), 0.0), 28.0);
    float sheen = pow(1.0 - n.z, 1.6);

    vec3 deep = vec3(0.17, 0.06, 0.08);
    vec3 wine = vec3(0.47, 0.17, 0.22);
    vec3 blush = vec3(0.93, 0.72, 0.76);
    vec3 gold = vec3(0.90, 0.76, 0.47);

    vec3 dark = mix(deep, wine, smoothstep(0.05, 0.85, diff));
    dark = mix(dark, blush, pow(diff, 7.0) * 0.45);
    dark += gold * spec * 0.75;
    dark += gold * sheen * 0.35;

    /* Light theme: ivory and blush satin with a champagne sheen. */
    vec3 ivory = vec3(0.995, 0.965, 0.94);
    vec3 petal = vec3(0.965, 0.85, 0.855);
    vec3 rose = vec3(0.84, 0.62, 0.65);
    vec3 light = mix(rose, petal, smoothstep(0.0, 0.62, diff));
    light = mix(light, ivory, smoothstep(0.5, 0.98, diff));
    light += vec3(1.0, 0.96, 0.88) * spec * 0.35;
    light += gold * sheen * 0.18;

    vec3 col = mix(dark, light, uLight);
    vec3 threadGold = mix(gold, vec3(0.74, 0.54, 0.22), uLight);

    /* A dashed golden thread stitching across the fabric. */
    float thread = 0.22 * sin(p.x * 1.15 + uTime * 0.35) + 0.08 * sin(p.x * 3.1 - uTime * 0.5) - 0.35 + uScroll * 0.9;
    float dist = abs(p.y - thread - h * 0.08);
    float stitch = step(0.42, fract(p.x * 5.0 - uTime * 0.25));
    /* On the light hero, keep the thread clear of the headline on the left. */
    stitch *= mix(1.0, smoothstep(0.45, 0.72, gl_FragCoord.x / uRes.x), uLight);
    col = mix(col, threadGold, (1.0 - smoothstep(0.0, 0.012, dist)) * stitch * 0.9);
    col += threadGold * (1.0 - smoothstep(0.0, 0.09, dist)) * 0.08 * (1.0 - uLight);

    vec2 uv = gl_FragCoord.xy / uRes;
    float vignette = smoothstep(0.2, 1.25, length(uv - vec2(0.62, 0.55)));
    col = mix(col * (0.55 + 0.45 * (1.0 - vignette)), mix(col, ivory, vignette * 0.35), uLight);
    col += (hash(gl_FragCoord.xy + uTime) - 0.5) * 0.025;

    gl_FragColor = vec4(col, 1.0);
}
`;

function compile(gl, type, source) {
    const shader = gl.createShader(type);
    gl.shaderSource(shader, source);
    gl.compileShader(shader);
    if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
        console.warn('Silk shader failed to compile', gl.getShaderInfoLog(shader));
        return null;
    }
    return shader;
}

function initSilk(canvas) {
    const gl = canvas.getContext('webgl', { antialias: false, alpha: false, powerPreference: 'low-power' });
    if (!gl) return;

    const vs = compile(gl, gl.VERTEX_SHADER, VERTEX);
    const derivatives = gl.getExtension('OES_standard_derivatives');
    const fs = compile(gl, gl.FRAGMENT_SHADER, derivatives
        ? `#extension GL_OES_standard_derivatives : enable
#define USE_DERIVATIVES
${FRAGMENT}`
        : FRAGMENT);
    if (!vs || !fs) return;

    const program = gl.createProgram();
    gl.attachShader(program, vs);
    gl.attachShader(program, fs);
    gl.linkProgram(program);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) return;
    gl.useProgram(program);

    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, -1, 1, 1, -1, 1, 1]), gl.STATIC_DRAW);
    const aPos = gl.getAttribLocation(program, 'aPos');
    gl.enableVertexAttribArray(aPos);
    gl.vertexAttribPointer(aPos, 2, gl.FLOAT, false, 0, 0);

    const u = Object.fromEntries(['uRes', 'uTime', 'uMouse', 'uScroll', 'uLight'].map((n) => [n, gl.getUniformLocation(program, n)]));

    /* Render below native resolution: silk is soft, and it keeps phones cool. */
    const quality = lightweight ? 0.4 : 0.55;
    const resize = () => {
        const w = Math.max(1, Math.floor(canvas.clientWidth * Math.min(devicePixelRatio, 1.5) * quality));
        const h = Math.max(1, Math.floor(canvas.clientHeight * Math.min(devicePixelRatio, 1.5) * quality));
        if (canvas.width !== w || canvas.height !== h) {
            canvas.width = w;
            canvas.height = h;
            gl.viewport(0, 0, w, h);
        }
    };

    const mouse = { x: 0.7, y: 0.5, tx: 0.7, ty: 0.5 };
    canvas.parentElement.addEventListener('pointermove', (e) => {
        const r = canvas.getBoundingClientRect();
        mouse.tx = (e.clientX - r.left) / r.width;
        mouse.ty = 1 - (e.clientY - r.top) / r.height;
    });

    let visible = true;
    let frame = null;
    const start = performance.now();

    const draw = (now) => {
        mouse.x += (mouse.tx - mouse.x) * 0.05;
        mouse.y += (mouse.ty - mouse.y) * 0.05;
        const scroll = Math.min(1, window.scrollY / Math.max(1, canvas.clientHeight));
        gl.uniform2f(u.uRes, canvas.width, canvas.height);
        gl.uniform1f(u.uTime, reduceMotion || lightweight ? 12 : (now - start) / 1000);
        gl.uniform2f(u.uMouse, mouse.x, mouse.y);
        gl.uniform1f(u.uScroll, scroll);
        gl.uniform1f(u.uLight, canvas.dataset.silk === 'light' ? 1 : 0);
        gl.drawArrays(gl.TRIANGLES, 0, 6);
    };

    /* Silk moves slowly, so 30 fps looks identical and halves the GPU work. */
    let last = 0;
    const loop = (now) => {
        if (now - last >= 33) {
            last = now;
            draw(now);
        }
        frame = visible && !document.hidden ? requestAnimationFrame(loop) : null;
    };

    resize();
    window.addEventListener('resize', () => { resize(); if (!frame) draw(performance.now()); });
    canvas.classList.add('is-ready');

    if (reduceMotion || lightweight) {
        draw(performance.now());
        return;
    }

    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (visible && !frame) frame = requestAnimationFrame(loop);
    }).observe(canvas);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && visible && !frame) frame = requestAnimationFrame(loop);
    });

    frame = requestAnimationFrame(loop);
}

/* ------------------------------------------------------------------ */
/* 2. Scroll reveals, counters and the stitched thread.                 */
/* ------------------------------------------------------------------ */

function initReveals() {
    const items = document.querySelectorAll('[data-reveal]');
    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const el = entry.target;
            el.classList.add('is-visible');
            observer.unobserve(el);
            /* Hand the element back to its own styles (e.g. snappy tilt) once revealed. */
            const delay = parseFloat(getComputedStyle(el).getPropertyValue('--i') || '0') * 90;
            setTimeout(() => el.removeAttribute('data-reveal'), 750 + delay);
        });
    }, { rootMargin: '0px 0px 12% 0px', threshold: 0 });
    items.forEach((el) => observer.observe(el));
}

function initCounters() {
    const counters = document.querySelectorAll('[data-count]');
    const run = (el) => {
        const match = el.textContent.trim().match(/^([^\d]*)([\d,.]+)(.*)$/);
        if (!match || reduceMotion) return;
        const [, prefix, number, suffix] = match;
        const target = parseFloat(number.replace(/,/g, ''));
        const startAt = performance.now();
        const tick = (now) => {
            const k = Math.min(1, (now - startAt) / 1600);
            const eased = 1 - Math.pow(1 - k, 4);
            el.textContent = prefix + Math.round(target * eased).toLocaleString('en-IN') + suffix;
            if (k < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            run(entry.target);
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.6 });
    counters.forEach((el) => observer.observe(el));
}

function initThread() {
    const paths = document.querySelectorAll('[data-thread] path');
    if (!paths.length) return;
    paths.forEach((path) => {
        const length = path.getTotalLength();
        path.style.strokeDasharray = `${length}`;
        path.style.strokeDashoffset = reduceMotion ? '0' : `${length}`;
        path.dataset.length = length;
    });
    if (reduceMotion) return;

    let ticking = false;
    const update = () => {
        paths.forEach((path) => {
            const section = path.closest('[data-thread]');
            const r = section.getBoundingClientRect();
            const progress = Math.min(1, Math.max(0, (window.innerHeight * 0.85 - r.top) / (r.height + window.innerHeight * 0.35)));
            path.style.strokeDashoffset = `${path.dataset.length * (1 - progress)}`;
        });
        ticking = false;
    };
    window.addEventListener('scroll', () => {
        if (!ticking) { ticking = true; requestAnimationFrame(update); }
    }, { passive: true });
    update();
}

function initParallax() {
    const items = [...document.querySelectorAll('[data-parallax]')];
    if (!items.length || reduceMotion) return;
    let ticking = false;
    const update = () => {
        items.forEach((el) => {
            const r = el.getBoundingClientRect();
            const offset = (r.top + r.height / 2 - window.innerHeight / 2) * parseFloat(el.dataset.parallax || '0.15');
            el.style.transform = `translate3d(0, ${-offset}px, 0)`;
        });
        ticking = false;
    };
    window.addEventListener('scroll', () => {
        if (!ticking) { ticking = true; requestAnimationFrame(update); }
    }, { passive: true });
    update();
}

/* ------------------------------------------------------------------ */
/* 3. Pointer effects: 3D tilt cards and magnetic buttons.              */
/* ------------------------------------------------------------------ */

function initTilt() {
    if (reduceMotion || !finePointer) return;
    document.querySelectorAll('[data-tilt]').forEach((card) => {
        const max = parseFloat(card.dataset.tilt || '8');
        card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width - 0.5;
            const y = (e.clientY - r.top) / r.height - 0.5;
            card.style.transform = `perspective(900px) rotateX(${-y * max}deg) rotateY(${x * max}deg) translateZ(0)`;
            card.style.setProperty('--glare-x', `${(x + 0.5) * 100}%`);
            card.style.setProperty('--glare-y', `${(y + 0.5) * 100}%`);
        });
        card.addEventListener('pointerleave', () => {
            card.style.transform = '';
        });
    });
}

function initMagnetic() {
    if (reduceMotion || !finePointer) return;
    document.querySelectorAll('[data-magnetic]').forEach((el) => {
        el.addEventListener('pointermove', (e) => {
            const r = el.getBoundingClientRect();
            const x = e.clientX - r.left - r.width / 2;
            const y = e.clientY - r.top - r.height / 2;
            el.style.transform = `translate(${x * 0.18}px, ${y * 0.25}px)`;
        });
        el.addEventListener('pointerleave', () => { el.style.transform = ''; });
    });
}

/* ------------------------------------------------------------------ */
/* 4. CSS 3D carousel: collections arranged on a rotating ring.         */
/* ------------------------------------------------------------------ */

function initCarousel(root) {
    const ring = root.querySelector('[data-ring]');
    const cards = [...ring.children];
    const count = cards.length;
    if (count < 3) return;

    root.classList.add('is-3d');
    const step = 360 / count;
    let angle = 0;
    let target = 0;
    let dragging = false;
    let lastX = 0;
    let hovered = false;

    const layout = () => {
        const width = cards[0].offsetWidth;
        const radius = Math.round(width / 2 / Math.tan(Math.PI / count)) + 40;
        cards.forEach((card, i) => {
            card.style.transform = `rotateY(${i * step}deg) translateZ(${radius}px)`;
        });
        ring.style.setProperty('--radius', `${radius}px`);
    };

    let visible = false;
    let frame = 0;
    const render = () => {
        angle += (target - angle) * 0.08;
        ring.style.transform = `translateZ(calc(var(--radius) * -1)) rotateY(${angle.toFixed(2)}deg)`;
        cards.forEach((card, i) => {
            const facing = Math.cos(((i * step + angle) * Math.PI) / 180);
            const opacity = (0.35 + Math.max(0, facing) * 0.65).toFixed(2);
            if (card.style.opacity !== opacity) card.style.opacity = opacity;
            const events = facing > 0.6 ? 'auto' : 'none';
            if (card.style.pointerEvents !== events) card.style.pointerEvents = events;
        });
        if (!dragging && !hovered && !reduceMotion) target -= 0.06;
        frame = visible || dragging ? requestAnimationFrame(render) : 0;
    };
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (visible && !frame) frame = requestAnimationFrame(render);
    }).observe(root);

    root.addEventListener('pointerdown', (e) => { dragging = true; lastX = e.clientX; });
    window.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        target += (e.clientX - lastX) * 0.25;
        lastX = e.clientX;
    });
    window.addEventListener('pointerup', () => {
        if (!dragging) return;
        dragging = false;
        target = Math.round(target / step) * step;
    });
    root.addEventListener('pointerenter', () => { hovered = true; });
    root.addEventListener('pointerleave', () => { hovered = false; });

    root.querySelector('[data-ring-prev]')?.addEventListener('click', () => { target = Math.round(target / step) * step + step; });
    root.querySelector('[data-ring-next]')?.addEventListener('click', () => { target = Math.round(target / step) * step - step; });

    /* Keyboard users: bring the focused card to the front. */
    cards.forEach((card, i) => card.addEventListener('focusin', () => { target = -i * step; }));

    /* A drag should not trigger the link underneath. */
    let moved = 0;
    root.addEventListener('pointerdown', (e) => { moved = e.clientX; });
    root.addEventListener('click', (e) => {
        if (Math.abs(e.clientX - moved) > 6) e.preventDefault();
    }, true);

    layout();
    window.addEventListener('resize', layout);
    render();
}

/* ------------------------------------------------------------------ */
/* 5. First-visit curtain intro.                                        */
/* ------------------------------------------------------------------ */

function initIntro() {
    const intro = document.getElementById('intro-curtain');
    if (!intro) return;
    const seenAt = Number(localStorage.getItem('rk-intro') || 0);
    if (reduceMotion || Date.now() - seenAt < 7 * 864e5) {
        intro.remove();
        return;
    }
    /* The cut-open animation runs on CSS timers; just clean up afterwards. Tap skips it. */
    localStorage.setItem('rk-intro', String(Date.now()));
    intro.addEventListener('click', () => intro.remove());
    setTimeout(() => intro.remove(), 1800);
}

/* ------------------------------------------------------------------ */
/* 6. Tailoring props driven by pointer and scroll.                     */
/* ------------------------------------------------------------------ */

const clamp01 = (v) => Math.min(1, Math.max(0, v));

/* One rAF-batched scroll listener shared by every scroll effect. */
const scrollJobs = [];
function onScroll(job) {
    if (!scrollJobs.length) {
        let ticking = false;
        const run = () => { scrollJobs.forEach((fn) => fn()); ticking = false; };
        window.addEventListener('scroll', () => {
            if (!ticking) { ticking = true; requestAnimationFrame(run); }
        }, { passive: true });
        window.addEventListener('resize', run);
    }
    scrollJobs.push(job);
    job();
}

/* Hero still life: tilts toward the pointer and spreads its layers apart as the hero scrolls away.
   It only animates while the pointer or scroll position is actually changing. */
function initAtelier(root) {
    const rig = root.querySelector('[data-atelier-rig]');
    const hero = root.closest('section') || document.body;
    if (!rig || reduceMotion) return;

    let targetX = 0, targetY = 0, x = 0, y = 0, progress = 0, spread = '', frame = 0;

    const render = () => {
        x += (targetX - x) * 0.08;
        y += (targetY - y) * 0.08;
        rig.style.transform = `translate3d(0, ${(-progress * 60).toFixed(1)}px, 0) rotateX(${(6 - y * 9 + progress * 22).toFixed(2)}deg) rotateY(${(-16 + x * 20).toFixed(2)}deg)`;
        const nextSpread = (1 + progress * 1.8).toFixed(2);
        if (nextSpread !== spread) {
            spread = nextSpread;
            rig.style.setProperty('--spread', spread);
        }
        const settling = Math.abs(targetX - x) > 0.002 || Math.abs(targetY - y) > 0.002;
        frame = settling ? requestAnimationFrame(render) : 0;
    };
    const kick = () => { if (!frame) frame = requestAnimationFrame(render); };

    if (finePointer) {
        hero.addEventListener('pointermove', (e) => {
            targetX = (e.clientX / window.innerWidth - 0.5) * 2;
            targetY = (e.clientY / window.innerHeight - 0.5) * 2;
            kick();
        });
        hero.addEventListener('pointerleave', () => { targetX = 0; targetY = 0; kick(); });
    }

    onScroll(() => {
        const height = hero.offsetHeight || 1;
        const next = clamp01(window.scrollY / height);
        if (next === progress) return;
        progress = next;
        kick();
    });
}

/* Shears snip every few seconds while on screen, instead of animating non-stop. */
function initSnips() {
    const shears = [...document.querySelectorAll('[data-snip]')];
    if (!shears.length || reduceMotion) return;
    const visible = new Set();
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => (entry.isIntersecting ? visible.add(entry.target) : visible.delete(entry.target)));
    });
    shears.forEach((el) => {
        observer.observe(el);
        el.addEventListener('animationend', () => el.classList.remove('is-snipping'));
    });
    setInterval(() => {
        if (document.hidden) return;
        visible.forEach((el) => el.classList.add('is-snipping'));
    }, 3200);
}

/* Pause the CSS loops of any section that is scrolled out of view. */
function initMotionZones() {
    const zones = document.querySelectorAll('[data-motion-zone]');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => entry.target.classList.toggle('is-paused', !entry.isIntersecting));
    }, { rootMargin: '80px 0px' });
    zones.forEach((zone) => observer.observe(zone));
}

/* Shears travel along the dashed line, snipping as they go. */
function initCutLines() {
    const lines = [...document.querySelectorAll('[data-cutline]')];
    if (!lines.length) return;
    if (reduceMotion) {
        lines.forEach((line) => line.style.setProperty('--p', '1'));
        return;
    }
    onScroll(() => {
        lines.forEach((line) => {
            const r = line.getBoundingClientRect();
            const p = clamp01((window.innerHeight * 0.95 - r.top) / (window.innerHeight * 0.7));
            line.style.setProperty('--p', p.toFixed(4));
            line.style.setProperty('--snip', `${2 + Math.abs(Math.sin(p * Math.PI * 9)) * 17}deg`);
        });
    });
}

/* Swatch book fans open as it scrolls into view. */
function initSwatches() {
    const fans = [...document.querySelectorAll('[data-swatch-fan]')];
    if (!fans.length) return;
    if (reduceMotion) {
        fans.forEach((fan) => fan.style.setProperty('--open', '1'));
        return;
    }
    onScroll(() => {
        fans.forEach((fan) => {
            const r = fan.getBoundingClientRect();
            const p = clamp01((window.innerHeight - r.top) / (window.innerHeight * 0.75));
            fan.style.setProperty('--open', (1 - Math.pow(1 - p, 3)).toFixed(4));
        });
    });
}

/* Measuring tape across the top of the window fills as the page scrolls. */
function initTapeProgress() {
    const tape = document.querySelector('.tape-progress');
    if (!tape) return;
    onScroll(() => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        tape.style.setProperty('--scroll', max > 0 ? clamp01(window.scrollY / max).toFixed(4) : '0');
    });
}

/* A length of golden thread hangs from the pointer like a threaded needle (verlet rope). */
function initThreadCursor() {
    if (reduceMotion || !finePointer) return;
    const canvas = document.createElement('canvas');
    canvas.id = 'thread-cursor';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    const ctx = canvas.getContext('2d');

    const COUNT = 22, LINK = 6, GRAVITY = 0.32, FRICTION = 0.93;
    const points = Array.from({ length: COUNT }, () => ({ x: 0, y: 0, px: 0, py: 0 }));
    let pointer = null, running = false, still = 0;

    const resize = () => {
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        canvas.width = window.innerWidth * dpr;
        canvas.height = window.innerHeight * dpr;
        canvas.style.width = `${window.innerWidth}px`;
        canvas.style.height = `${window.innerHeight}px`;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };

    const draw = () => {
        ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        [['rgba(122, 82, 20, .55)', 2.6, 0.8], ['#d2a647', 1.6, 0], ['rgba(255, 244, 210, .8)', 0.6, -0.4]].forEach(([color, width, offset]) => {
            ctx.beginPath();
            ctx.moveTo(points[0].x, points[0].y + offset);
            for (let i = 1; i < COUNT - 1; i++) {
                const mx = (points[i].x + points[i + 1].x) / 2;
                const my = (points[i].y + points[i + 1].y) / 2;
                ctx.quadraticCurveTo(points[i].x, points[i].y + offset, mx, my + offset);
            }
            ctx.strokeStyle = color;
            ctx.lineWidth = width;
            ctx.stroke();
        });
        /* Knot at the free end. */
        const end = points[COUNT - 1];
        ctx.beginPath();
        ctx.arc(end.x, end.y, 2.2, 0, Math.PI * 2);
        ctx.fillStyle = '#b88a36';
        ctx.fill();
    };

    const step = () => {
        if (!running || !pointer) return;
        points[0].x = pointer.x;
        points[0].y = pointer.y;
        let energy = 0;
        for (let i = 1; i < COUNT; i++) {
            const p = points[i];
            const vx = (p.x - p.px) * FRICTION;
            const vy = (p.y - p.py) * FRICTION;
            p.px = p.x; p.py = p.y;
            p.x += vx; p.y += vy + GRAVITY;
            energy += vx * vx + vy * vy;
        }
        for (let pass = 0; pass < 5; pass++) {
            for (let i = 1; i < COUNT; i++) {
                const a = points[i - 1], b = points[i];
                const dx = b.x - a.x, dy = b.y - a.y;
                const dist = Math.hypot(dx, dy) || 1;
                const diff = (dist - LINK) / dist;
                if (i === 1) {
                    b.x -= dx * diff; b.y -= dy * diff;
                } else {
                    a.x += dx * diff * 0.5; a.y += dy * diff * 0.5;
                    b.x -= dx * diff * 0.5; b.y -= dy * diff * 0.5;
                }
            }
        }
        draw();
        still = energy < 0.02 ? still + 1 : 0;
        if (still > 60) { running = false; return; }
        requestAnimationFrame(step);
    };

    const start = () => {
        if (running) return;
        running = true;
        still = 0;
        requestAnimationFrame(step);
    };

    window.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        if (!pointer) points.forEach((p, i) => { p.x = p.px = e.clientX; p.y = p.py = e.clientY + i * LINK; });
        pointer = { x: e.clientX, y: e.clientY };
        start();
    }, { passive: true });
    document.documentElement.addEventListener('mouseleave', () => {
        pointer = null;
        running = false;
        ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);
    });
    window.addEventListener('resize', resize);
    resize();
}

export function bootExperience() {
    document.documentElement.classList.add('experience-ready');
    initIntro();
    document.querySelectorAll('canvas[data-silk]').forEach(initSilk);
    document.querySelectorAll('[data-carousel3d]').forEach(initCarousel);
    document.querySelectorAll('[data-atelier]').forEach(initAtelier);
    initReveals();
    initCounters();
    initThread();
    initParallax();
    initTilt();
    initMagnetic();
    initSnips();
    initMotionZones();
    initCutLines();
    initSwatches();
    initTapeProgress();
    initThreadCursor();
}
