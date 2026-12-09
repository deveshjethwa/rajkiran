import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import {
    createIcons, Menu, X, ChevronDown, ChevronRight, ChevronLeft, Search, Bell, LogOut, User, Users, UserPlus, Settings, LayoutDashboard,
    ShoppingBag, Ruler, Scissors, Sparkles, Clock, Calendar, CalendarPlus, CalendarDays, CalendarCheck, CreditCard, Receipt, FileText, Package,
    PackageX, Boxes, Truck, ChartBar, ChartLine, MessageCircle, MessageSquareHeart, Image, Images, Star, Heart, Phone, Mail, MapPin, Camera, ThumbsUp, Play,
    Plus, Pencil, Trash2, Eye, Download, Printer, Check, CheckCheck, CircleCheck, CircleAlert, CircleX, Info, TriangleAlert,
    ArrowRight, ArrowLeft, ArrowUpRight, Filter, RefreshCw, Upload, Send, Gift, Tag, Crown, Gem, Shirt, Palette, Store, Globe, Shield,
    ShieldCheck, KeyRound, Lock, Wallet, IndianRupee, Percent, Layers, ListChecks, ClipboardList, NotebookPen, Hourglass, BadgeCheck,
    History, Copy, ExternalLink, Smartphone, Quote, Flower2, Wand2, Megaphone, BookOpen, Home, Grid2x2, Columns2, Pin, Loader2, Save, Undo2,
    CircleDollarSign, Banknote, Landmark, Award, Feather, Brush, PenTool,
} from 'lucide';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const icons = {
    Menu, X, ChevronDown, ChevronRight, ChevronLeft, Search, Bell, LogOut, User, Users, UserPlus, Settings, LayoutDashboard, ShoppingBag, Ruler,
    Scissors, Sparkles, Clock, Calendar, CalendarPlus, CalendarDays, CalendarCheck, CreditCard, Receipt, FileText, Package, PackageX, Boxes,
    Truck, ChartBar, ChartLine, MessageCircle, MessageSquareHeart, Image, Images, Star, Heart, Phone, Mail, MapPin, Camera, ThumbsUp, Play,
    Plus, Pencil, Trash2, Eye, Download, Printer, Check, CheckCheck, CircleCheck, CircleAlert, CircleX, Info, TriangleAlert, ArrowRight,
    ArrowLeft, ArrowUpRight, Filter, RefreshCw, Upload, Send, Gift, Tag, Crown, Gem, Shirt, Palette, Store, Globe, Shield, ShieldCheck,
    KeyRound, Lock, Wallet, IndianRupee, Percent, Layers, ListChecks, ClipboardList, NotebookPen, Hourglass, BadgeCheck, History, Copy,
    ExternalLink, Smartphone, Quote, Flower2, Wand2, Megaphone, BookOpen, Home, Grid2x2, Columns2, Pin, Loader2, Save, Undo2,
    CircleDollarSign, Banknote, Landmark, Award, Feather, Brush, PenTool,
};

window.refreshIcons = () => createIcons({ icons, attrs: { 'stroke-width': 1.6 } });

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

/* ---------- Toasts & confirm dialog (Alpine stores) ---------- */
document.addEventListener('alpine:init', () => {
    Alpine.store('toasts', {
        items: [],
        push(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            setTimeout(() => this.remove(id), type === 'error' ? 7000 : 4500);
        },
        remove(id) {
            this.items = this.items.filter((t) => t.id !== id);
        },
    });

    Alpine.store('confirm', {
        open: false,
        title: 'Are you sure?',
        message: '',
        action: 'Confirm',
        danger: true,
        resolve: null,
        ask({ title = 'Are you sure?', message = '', action = 'Confirm', danger = true } = {}) {
            Object.assign(this, { title, message, action, danger, open: true });
            return new Promise((resolve) => (this.resolve = resolve));
        },
        answer(value) {
            this.open = false;
            this.resolve?.(value);
        },
    });
});

window.toast = (message, type = 'success') => Alpine.store('toasts').push(message, type);
window.confirmAction = (options) => Alpine.store('confirm').ask(options);

/* ---------- AJAX helper ---------- */
window.ajax = async (url, { method = 'POST', body = null } = {}) => {
    const response = await fetch(url, {
        method: method === 'GET' ? 'GET' : 'POST',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
            ...(body && !(body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}),
            ...(method !== 'GET' && method !== 'POST' ? { 'X-HTTP-Method-Override': method } : {}),
        },
        body: body instanceof FormData ? body : body ? JSON.stringify({ _method: method, ...body }) : method !== 'GET' && method !== 'POST' ? JSON.stringify({ _method: method }) : null,
    });

    let data = {};
    try {
        data = await response.json();
    } catch (e) {
        data = {};
    }

    if (!response.ok) {
        const error = new Error(data.message || 'Something went wrong. Please try again.');
        error.status = response.status;
        error.errors = data.errors || {};
        throw error;
    }

    return data;
};

const handleResult = (data) => {
    if (data.message) window.toast(data.message);
    if (data.url) window.open(data.url, '_blank', 'noopener');
    if (data.redirect) setTimeout(() => (window.location.href = data.redirect), 500);
    else if (data.reload) setTimeout(() => window.location.reload(), 600);
};

const setLoading = (button, loading) => {
    if (!button) return;
    button.disabled = loading;
    if (loading) {
        button.dataset.label = button.innerHTML;
        button.innerHTML = '<svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3"/></svg><span>Please wait…</span>';
    } else if (button.dataset.label) {
        button.innerHTML = button.dataset.label;
    }
};

const showErrors = (form, errors) => {
    form.querySelectorAll('[data-ajax-error]').forEach((el) => el.remove());
    Object.entries(errors).forEach(([field, messages]) => {
        const name = field.replace(/\.(\w+)/g, '[$1]');
        const input = form.querySelector(`[name="${name}"], [name="${name}[]"]`);
        if (input) {
            const p = document.createElement('p');
            p.className = 'field-error';
            p.dataset.ajaxError = '';
            p.textContent = messages[0];
            input.closest('.field')?.appendChild(p) ?? input.insertAdjacentElement('afterend', p);
        }
    });
};

/* Forms with data-ajax submit via fetch; data-confirm asks first. Plain forms with data-confirm confirm then submit normally. */
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    const needsConfirm = form.dataset.confirm && !form.dataset.confirmed;
    const isAjax = form.hasAttribute('data-ajax');

    if (!needsConfirm && !isAjax) {
        setLoading(event.submitter?.matches('.btn') ? event.submitter : form.querySelector('button[type="submit"].btn'), true);
        return;
    }

    event.preventDefault();

    if (needsConfirm) {
        const ok = await window.confirmAction({
            title: form.dataset.confirmTitle || 'Are you sure?',
            message: form.dataset.confirm,
            action: form.dataset.confirmAction || 'Yes, continue',
            danger: form.dataset.confirmDanger !== 'false',
        });
        if (!ok) return;
        if (!isAjax) {
            form.dataset.confirmed = '1';
            form.requestSubmit(event.submitter);
            return;
        }
    }

    const button = event.submitter || form.querySelector('button[type="submit"]');
    setLoading(button, true);

    try {
        const data = await window.ajax(form.action, { method: 'POST', body: new FormData(form) });
        form.dispatchEvent(new CustomEvent('ajax:success', { detail: data, bubbles: true }));
        handleResult(data);
        if (!data.reload && !data.redirect) setLoading(button, false);
    } catch (error) {
        showErrors(form, error.errors || {});
        window.toast(error.message, 'error');
        setLoading(button, false);
    }
});

/* AJAX toggle switches: <button data-toggle="/admin/toggle/services/1" data-field="is_active"> */
document.addEventListener('click', async (event) => {
    const toggle = event.target.closest('[data-toggle]');
    if (!toggle) return;
    event.preventDefault();
    toggle.disabled = true;
    try {
        const data = await window.ajax(toggle.dataset.toggle, { method: 'PATCH', body: { field: toggle.dataset.field } });
        toggle.setAttribute('aria-checked', data.value ? 'true' : 'false');
        window.toast(data.message);
    } catch (error) {
        window.toast(error.message, 'error');
    } finally {
        toggle.disabled = false;
    }
});

/* Copy to clipboard */
document.addEventListener('click', (event) => {
    const el = event.target.closest('[data-copy]');
    if (!el) return;
    navigator.clipboard?.writeText(el.dataset.copy).then(() => window.toast('Copied to clipboard'));
});

/* ---------- Charts ---------- */
const palette = { rose: '#a94b58', roseSoft: 'rgba(169,75,88,0.12)', gold: '#cfa553', goldSoft: 'rgba(207,165,83,0.18)', ink: '#85726a' };

window.initCharts = () => {
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        if (canvas.chart) return;
        const config = JSON.parse(canvas.dataset.chart);
        const isDoughnut = config.type === 'doughnut';
        const colors = ['#a94b58', '#cfa553', '#d9838f', '#966d27', '#e8aab3', '#56453f', '#ecd8a4', '#8a3b47', '#c7ae8d', '#f4cdd3'];

        canvas.chart = new Chart(canvas, {
            type: config.type || 'line',
            data: {
                labels: config.labels,
                datasets: config.datasets.map((ds, i) => ({
                    tension: 0.4,
                    borderWidth: isDoughnut ? 0 : 2,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    fill: ds.fill ?? config.type === 'line',
                    borderColor: isDoughnut ? undefined : i === 0 ? palette.rose : palette.gold,
                    backgroundColor: isDoughnut ? colors : config.type === 'bar' ? (i === 0 ? palette.gold : palette.rose) : i === 0 ? palette.roseSoft : palette.goldSoft,
                    borderRadius: config.type === 'bar' ? 6 : 0,
                    maxBarThickness: 28,
                    ...ds,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: isDoughnut ? '68%' : undefined,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: isDoughnut || config.datasets.length > 1, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, color: palette.ink, font: { family: 'Jost' } } },
                    tooltip: {
                        backgroundColor: '#2a1f1d',
                        padding: 10,
                        titleFont: { family: 'Jost' },
                        bodyFont: { family: 'Jost' },
                        callbacks: config.money ? { label: (ctx) => `${ctx.dataset.label || ''}: ₹${Number(ctx.raw).toLocaleString('en-IN')}` } : {},
                    },
                },
                scales: isDoughnut ? {} : {
                    x: { grid: { display: false }, ticks: { color: palette.ink, font: { family: 'Jost', size: 11 } } },
                    y: { beginAtZero: true, grid: { color: 'rgba(133,114,106,0.1)' }, border: { display: false }, ticks: { color: palette.ink, font: { family: 'Jost', size: 11 }, callback: (v) => (config.money || config.datasets.some((d) => d.yAxisID === 'y1') ? '₹' + Number(v).toLocaleString('en-IN') : v) } },
                    ...(config.datasets.some((d) => d.yAxisID === 'y1')
                        ? { y1: { beginAtZero: true, position: 'right', grid: { display: false }, border: { display: false }, ticks: { precision: 0, color: palette.ink, font: { family: 'Jost', size: 11 } } } }
                        : {}),
                },
            },
        });
    });
};

window.Alpine = Alpine;
Alpine.plugin(collapse);
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    window.refreshIcons();
    window.initCharts();

    /* The 3D/motion layer is a separate chunk, fetched only by the public website. */
    if (document.body.hasAttribute('data-experience')) {
        import('./experience.js').then(({ bootExperience }) => bootExperience());
    }
});
