/**
 * Public-site motion & 3D layer. Loaded only on pages that opt in with
 * <body data-experience>, so the back office bundle stays light.
 *
 * Everything degrades gracefully: without WebGL the hero keeps its CSS
 * gradient, and with prefers-reduced-motion every effect renders statically.
 */

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(pointer: fine)').matches;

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

    float e = 0.012;
    float h = silk(p, m);
    float hx = silk(p + vec2(e, 0.0), m);
    float hy = silk(p + vec2(0.0, e), m);
    vec3 n = normalize(vec3(-(hx - h) / e, -(hy - h) / e, 3.2));

    vec3 l = normalize(vec3(-0.45, 0.55, 0.75));
    float diff = max(dot(n, l), 0.0);
    float spec = pow(max(dot(reflect(-l, n), vec3(0.0, 0.0, 1.0)), 0.0), 28.0);
    float sheen = pow(1.0 - n.z, 1.6);

    vec3 deep = vec3(0.17, 0.06, 0.08);
    vec3 wine = vec3(0.47, 0.17, 0.22);
    vec3 blush = vec3(0.93, 0.72, 0.76);
    vec3 gold = vec3(0.90, 0.76, 0.47);

    vec3 col = mix(deep, wine, smoothstep(0.05, 0.85, diff));
    col = mix(col, blush, pow(diff, 7.0) * 0.45);
    col += gold * spec * 0.75;
    col += gold * sheen * 0.35;

    /* A dashed golden thread stitching across the fabric. */
    float thread = 0.22 * sin(p.x * 1.15 + uTime * 0.35) + 0.08 * sin(p.x * 3.1 - uTime * 0.5) - 0.35 + uScroll * 0.9;
    float dist = abs(p.y - thread - h * 0.08);
    float stitch = step(0.42, fract(p.x * 5.0 - uTime * 0.25));
    col += gold * (1.0 - smoothstep(0.0, 0.012, dist)) * stitch * 0.9;
    col += gold * (1.0 - smoothstep(0.0, 0.09, dist)) * 0.08;

    vec2 uv = gl_FragCoord.xy / uRes;
    col *= 0.55 + 0.45 * (1.0 - smoothstep(0.2, 1.25, length(uv - vec2(0.62, 0.55))));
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
    const fs = compile(gl, gl.FRAGMENT_SHADER, FRAGMENT);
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

    const u = Object.fromEntries(['uRes', 'uTime', 'uMouse', 'uScroll'].map((n) => [n, gl.getUniformLocation(program, n)]));

    /* Render below native resolution: silk is soft, and it keeps phones cool. */
    const quality = window.innerWidth < 768 ? 0.5 : 0.75;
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
        resize();
        mouse.x += (mouse.tx - mouse.x) * 0.05;
        mouse.y += (mouse.ty - mouse.y) * 0.05;
        const scroll = Math.min(1, window.scrollY / Math.max(1, canvas.clientHeight));
        gl.uniform2f(u.uRes, canvas.width, canvas.height);
        gl.uniform1f(u.uTime, reduceMotion ? 12 : (now - start) / 1000);
        gl.uniform2f(u.uMouse, mouse.x, mouse.y);
        gl.uniform1f(u.uScroll, scroll);
        gl.drawArrays(gl.TRIANGLES, 0, 6);
    };

    const loop = (now) => {
        draw(now);
        frame = visible && !document.hidden ? requestAnimationFrame(loop) : null;
    };

    canvas.classList.add('is-ready');

    if (reduceMotion) {
        draw(performance.now());
        window.addEventListener('resize', () => draw(performance.now()));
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
            setTimeout(() => el.removeAttribute('data-reveal'), 1000 + delay);
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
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

    const render = () => {
        angle += (target - angle) * 0.08;
        ring.style.transform = `translateZ(calc(var(--radius) * -1)) rotateY(${angle}deg)`;
        cards.forEach((card, i) => {
            const facing = Math.cos(((i * step + angle) * Math.PI) / 180);
            card.style.opacity = `${0.35 + Math.max(0, facing) * 0.65}`;
            card.style.pointerEvents = facing > 0.6 ? 'auto' : 'none';
        });
        if (!dragging && !hovered && !reduceMotion) target -= 0.06;
        requestAnimationFrame(render);
    };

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
    requestAnimationFrame(render);
}

/* ------------------------------------------------------------------ */
/* 5. First-visit curtain intro.                                        */
/* ------------------------------------------------------------------ */

function initIntro() {
    const intro = document.getElementById('intro-curtain');
    if (!intro) return;
    if (reduceMotion || sessionStorage.getItem('rk-intro')) {
        intro.remove();
        return;
    }
    sessionStorage.setItem('rk-intro', '1');
    intro.classList.add('is-playing');
    setTimeout(() => intro.classList.add('is-done'), 1500);
    setTimeout(() => intro.remove(), 2400);
}

export function bootExperience() {
    document.documentElement.classList.add('experience-ready');
    initIntro();
    document.querySelectorAll('canvas[data-silk]').forEach(initSilk);
    document.querySelectorAll('[data-carousel3d]').forEach(initCarousel);
    initReveals();
    initCounters();
    initThread();
    initParallax();
    initTilt();
    initMagnetic();
}
