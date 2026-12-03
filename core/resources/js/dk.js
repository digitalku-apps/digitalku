/*
 * Digitalku UI kit behaviour (Alpine, shipped with Livewire).
 * Import from the app script:  import '../../vendor/digitalku-apps/core/resources/js/dk.js';
 *
 * Public API (window.dk):
 *   dk.toast(message, type = 'success', timeout = 4000)
 *   dk.confirm({ title, message, confirmText, cancelText, danger }) → Promise<boolean>
 *   dk.drawer.open(name) / dk.drawer.close(name)
 *   dk.theme.set('light' | 'dark' | 'system')
 */

const storage = {
    get: (key, fallback) => {
        try {
            return localStorage.getItem(key) ?? fallback;
        } catch {
            return fallback;
        }
    },
    set: (key, value) => {
        try {
            localStorage.setItem(key, value);
        } catch {
            /* private mode */
        }
    },
};

function applyTheme(mode) {
    const dark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
}

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    Alpine.store('dkTheme', {
        // Signed in: the server preference wins (saved per user); guests: this browser.
        mode: window.dk?.themeUrl ? document.documentElement.dataset.theme || 'system' : storage.get('dk-theme', document.documentElement.dataset.theme || 'system'),
        init() {
            applyTheme(this.mode);
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => applyTheme(this.mode));
        },
        set(mode) {
            this.mode = mode;
            storage.set('dk-theme', mode);
            applyTheme(mode);
            if (window.dk?.themeUrl) {
                const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
                fetch(window.dk.themeUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ mode }),
                }).catch(() => {});
            }
        },
        toggle() {
            this.set(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
        },
    });

    Alpine.store('dkSidebar', {
        collapsed: storage.get('dk-sidebar-collapsed', '0') === '1',
        mobileOpen: false,
        toggleCollapsed() {
            this.collapsed = !this.collapsed;
            storage.set('dk-sidebar-collapsed', this.collapsed ? '1' : '0');
        },
    });

    // Drawers: a stack so they can be layered; the top one gets Esc and the highest z-index.
    Alpine.store('dkDrawers', {
        stack: [],
        isOpen(name) {
            return this.stack.includes(name);
        },
        open(name) {
            if (!this.isOpen(name)) {
                this.stack.push(name);
            }
        },
        close(name) {
            this.stack = this.stack.filter((n) => n !== name);
        },
        top() {
            return this.stack[this.stack.length - 1] ?? null;
        },
        level(name) {
            return this.stack.indexOf(name);
        },
    });

    Alpine.data('dkDrawer', (name, options = {}) => ({
        name,
        dirty: false,
        get open() {
            return Alpine.store('dkDrawers').isOpen(this.name);
        },
        get level() {
            return Math.max(0, Alpine.store('dkDrawers').level(this.name));
        },
        init() {
            if (options.openOnLoad) {
                Alpine.store('dkDrawers').open(this.name);
            }
            this.$watch('open', (open) => {
                if (!open) {
                    this.dirty = false;
                }
                document.body.classList.toggle('overflow-hidden', Alpine.store('dkDrawers').stack.length > 0);
            });
        },
        markDirty() {
            this.dirty = true;
        },
        async close() {
            if (this.dirty && options.confirmDirty !== false) {
                const ok = await window.dk.confirm({
                    title: options.dirtyTitle,
                    message: options.dirtyMessage,
                    confirmText: options.dirtyConfirm,
                    danger: true,
                });
                if (!ok) {
                    return;
                }
            }
            Alpine.store('dkDrawers').close(this.name);
        },
    }));

    // Select with search (single or multiple). `model` is a $wire.entangle(...) binding.
    Alpine.data('dkSelect', (config) => ({
        value: config.model,
        options: config.options ?? [],
        multiple: !!config.multiple,
        open: false,
        query: '',
        init() {
            // Escape closes an open list first, even when focus left it (clicked option),
            // without also closing the drawer around it.
            this._onEscape = (e) => {
                if (e.key === 'Escape' && this.open) {
                    this.open = false;
                    e.stopPropagation();
                }
            };
            this._onDrawer = () => (this.open = false);
            window.addEventListener('keydown', this._onEscape, true);
            window.addEventListener('dk-drawer-open', this._onDrawer);
        },
        destroy() {
            window.removeEventListener('keydown', this._onEscape, true);
            window.removeEventListener('dk-drawer-open', this._onDrawer);
        },
        get filtered() {
            const q = this.query.trim().toLowerCase();
            return q === '' ? this.options : this.options.filter((o) => o.label.toLowerCase().includes(q));
        },
        selectedList() {
            return (Array.isArray(this.value) ? this.value : []).map(String);
        },
        isSelected(v) {
            return this.multiple ? this.selectedList().includes(String(v)) : String(this.value ?? '') === String(v);
        },
        toggle(v) {
            if (!this.multiple) {
                this.value = v;
                this.open = false;
                this.query = '';
                return;
            }
            const list = this.selectedList();
            this.value = list.includes(String(v)) ? list.filter((x) => x !== String(v)) : [...list, String(v)];
        },
        labelFor(v) {
            return this.options.find((o) => String(o.value) === String(v))?.label ?? '';
        },
    }));

    // Rich text editor; `model` is a $wire.entangle(...) binding (HTML string).
    Alpine.data('dkEditor', (config) => {
        let editor = null; // kept outside Alpine's reactive proxy
        return {
            value: config.model,
            ready: false,
            state: {},
            async init() {
                const { createEditor } = await import('./editor.js');
                editor = createEditor({
                    element: this.$refs.content,
                    content: this.value,
                    placeholder: config.placeholder,
                    onUpdate: (html) => {
                        this.value = html;
                    },
                    onState: (e) => {
                        this.state = {
                            bold: e.isActive('bold'), italic: e.isActive('italic'), underline: e.isActive('underline'), strike: e.isActive('strike'),
                            h2: e.isActive('heading', { level: 2 }), h3: e.isActive('heading', { level: 3 }),
                            bullet: e.isActive('bulletList'), ordered: e.isActive('orderedList'), quote: e.isActive('blockquote'),
                            code: e.isActive('codeBlock'), link: e.isActive('link'), table: e.isActive('table'),
                            left: e.isActive({ textAlign: 'left' }), center: e.isActive({ textAlign: 'center' }), right: e.isActive({ textAlign: 'right' }),
                        };
                    },
                });
                this.ready = true;
                this.$watch('value', (html) => {
                    if (editor && html !== (editor.isEmpty ? '' : editor.getHTML())) {
                        editor.commands.setContent(html || '', { emitUpdate: false });
                    }
                });
            },
            destroy() {
                editor?.destroy();
            },
            run(command, ...args) {
                editor?.chain().focus()[command](...args).run();
            },
            link() {
                const url = window.prompt(config.labels?.link ?? 'URL', editor?.getAttributes('link').href ?? 'https://');
                if (url === null) return;
                url === '' ? this.run('unsetLink') : this.run('setLink', { href: url });
            },
            image() {
                if (window.dk?.media?.available()) {
                    window.dk.media.pick((m) => this.run('setImage', { src: m.url, alt: m.alt || '' }), { kind: 'image' });
                    return;
                }
                const src = window.prompt(config.labels?.image ?? 'Image URL', 'https://');
                if (src) this.run('setImage', { src });
            },
            youtube() {
                const src = window.prompt(config.labels?.youtube ?? 'YouTube URL', 'https://www.youtube.com/watch?v=');
                if (src) this.run('setYoutubeVideo', { src });
            },
            table() {
                this.state.table ? this.run('deleteTable') : this.run('insertTable', { rows: 3, cols: 3, withHeaderRow: true });
            },
        };
    });

    // Chart; config = { type, labels, series: [{ name, data, color?, fill? }], options? }
    Alpine.data('dkChart', (config) => {
        let chart = null;
        let observer = null;
        return {
            async init() {
                const { createChart } = await import('./chart.js');
                const draw = () => {
                    chart?.destroy();
                    chart = createChart(this.$refs.canvas, config);
                };
                draw();
                // Redraw when dark mode or brand colors change.
                observer = new MutationObserver(draw);
                observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
            },
            destroy() {
                observer?.disconnect();
                chart?.destroy();
            },
        };
    });

    // Command palette (Ctrl/Cmd + K). Results come from CommandRegistry on the server.
    Alpine.data('dkPalette', (config) => ({
        open: false,
        query: '',
        results: [],
        active: 0,
        loading: false,
        icons: {},
        controller: null,
        init() {
            this.$refs.icons.content.querySelectorAll('[data-icon]').forEach((el) => {
                this.icons[el.dataset.icon] = el.innerHTML;
            });
            this.icons.default = this.icons['arrow-right'];
            window.addEventListener('dk-command-palette', () => this.show());
        },
        show() {
            this.open = true;
            this.query = '';
            this.active = 0;
            this.results = this.recent();
            this.$nextTick(() => this.$refs.input.focus());
            this.search();
        },
        close() {
            this.open = false;
        },
        async search() {
            this.controller?.abort();
            this.controller = new AbortController();
            this.loading = true;
            try {
                const response = await fetch(`${config.url}?q=${encodeURIComponent(this.query)}`, {
                    headers: { Accept: 'application/json' },
                    signal: this.controller.signal,
                });
                const data = await response.json();
                const recent = this.query === '' ? this.recent() : [];
                this.results = [...recent, ...data.results];
                this.active = 0;
            } catch (e) {
                if (e.name !== 'AbortError') this.results = [];
            } finally {
                this.loading = false;
            }
        },
        move(step) {
            if (this.results.length) this.active = (this.active + step + this.results.length) % this.results.length;
        },
        choose(index) {
            const item = this.results[index];
            if (!item) return;
            this.close();
            if (item.url) {
                this.remember(item);
                window.location.href = item.url;
            } else if (item.event) {
                window.dispatchEvent(new CustomEvent(item.event));
            }
        },
        recent() {
            try {
                return JSON.parse(localStorage.getItem('dk-palette-recent') || '[]');
            } catch {
                return [];
            }
        },
        remember(item) {
            const label = config.recentLabel ?? '⏱';
            const list = [{ ...item, group: label, icon: 'clock' }, ...this.recent().filter((r) => r.url !== item.url)].slice(0, 5);
            localStorage.setItem('dk-palette-recent', JSON.stringify(list));
        },
    }));

    Alpine.store('dkConfirm', {
        visible: false,
        title: '',
        message: '',
        confirmText: '',
        cancelText: '',
        danger: false,
        resolver: null,
        ask(options = {}) {
            const defaults = window.dk.i18n?.confirm ?? {};
            this.title = options.title ?? defaults.title ?? 'Are you sure?';
            this.message = options.message ?? '';
            this.confirmText = options.confirmText ?? defaults.confirm ?? 'Confirm';
            this.cancelText = options.cancelText ?? defaults.cancel ?? 'Cancel';
            this.danger = options.danger ?? false;
            this.visible = true;
            return new Promise((resolve) => {
                this.resolver = resolve;
            });
        },
        answer(value) {
            this.visible = false;
            this.resolver?.(value);
            this.resolver = null;
        },
    });

    Alpine.store('dkToast', {
        items: [],
        push(message, type = 'success', timeout = 4000) {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            if (timeout > 0) {
                setTimeout(() => this.dismiss(id), timeout);
            }
        },
        dismiss(id) {
            this.items = this.items.filter((t) => t.id !== id);
        },
    });

    window.dk = Object.assign(window.dk ?? {}, {
        toast: (message, type, timeout) => Alpine.store('dkToast').push(message, type, timeout),
        confirm: (options) => Alpine.store('dkConfirm').ask(options),
        drawer: {
            open: (name) => Alpine.store('dkDrawers').open(name),
            close: (name) => Alpine.store('dkDrawers').close(name),
        },
        theme: {
            set: (mode) => Alpine.store('dkTheme').set(mode),
        },
        media: mediaPicker,
        upload: uploads,
        help: helpTour,
    });
});

// Page help (Help button): highlights every visible [data-help] element in turn —
// page content first, then the top bar and the menu. data-help-title is optional.
const helpTour = {
    steps: [],
    index: 0,
    layer: null,
    labels() {
        try {
            return JSON.parse(document.querySelector('[data-help-start]')?.dataset.helpLabels ?? '{}');
        } catch {
            return {};
        }
    },
    collect() {
        const visible = (el) => {
            const box = el.getBoundingClientRect();
            return box.width > 0 && box.height > 0 && getComputedStyle(el).visibility !== 'hidden';
        };
        const target = (el) => (getComputedStyle(el).display === 'contents' ? el.firstElementChild : el);
        const zones = ['main', 'header', 'aside'];
        return zones
            .flatMap((zone) => Array.from(document.querySelectorAll(`${zone} [data-help]`)))
            .map((el) => ({ el: target(el), title: el.dataset.helpTitle ?? '', text: el.dataset.help }))
            .filter((step) => step.el && step.text && visible(step.el));
    },
    start() {
        this.stop();
        this.steps = this.collect();
        if (this.steps.length === 0) {
            window.dk?.toast(this.labels().empty ?? '', 'info');
            return;
        }
        this.layer = document.createElement('div');
        this.layer.setAttribute('data-help-tour', '');
        this.layer.innerHTML = `
            <div class="fixed inset-0 z-[300]" data-help-backdrop></div>
            <div class="pointer-events-none fixed z-[301] rounded-lg ring-2 ring-primary-500 transition-all duration-200" style="box-shadow: 0 0 0 9999px rgb(3 7 18 / 0.55)" data-help-spot></div>
            <div role="dialog" aria-live="polite" class="fixed z-[302] w-80 max-w-[calc(100vw-2rem)] rounded-lg border border-gray-200 bg-white p-4 text-sm shadow-xl dark:border-gray-700 dark:bg-gray-900" data-help-card>
                <p class="mb-1 font-semibold text-gray-900 dark:text-gray-100" data-help-card-title></p>
                <p class="text-gray-600 dark:text-gray-300" data-help-card-text></p>
                <div class="mt-4 flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-400" data-help-card-step></span>
                    <div class="flex gap-2">
                        <button type="button" class="rounded-md px-2.5 py-1.5 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800" data-help-close></button>
                        <button type="button" class="rounded-md px-2.5 py-1.5 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800" data-help-prev></button>
                        <button type="button" class="rounded-md bg-primary-600 px-3 py-1.5 font-medium text-primary-fg hover:bg-primary-700" data-help-next></button>
                    </div>
                </div>
            </div>`;
        document.body.appendChild(this.layer);
        const labels = this.labels();
        this.layer.querySelector('[data-help-close]').textContent = labels.close ?? '×';
        this.layer.querySelector('[data-help-prev]').textContent = labels.prev ?? '‹';
        this.layer.querySelector('[data-help-close]').addEventListener('click', () => this.stop());
        this.layer.querySelector('[data-help-backdrop]').addEventListener('click', () => this.stop());
        this.layer.querySelector('[data-help-prev]').addEventListener('click', () => this.go(this.index - 1));
        this.layer.querySelector('[data-help-next]').addEventListener('click', () => (this.index >= this.steps.length - 1 ? this.stop() : this.go(this.index + 1)));
        this.onKey = (event) => {
            if (event.key === 'Escape') this.stop();
            if (event.key === 'ArrowRight') this.go(Math.min(this.index + 1, this.steps.length - 1));
            if (event.key === 'ArrowLeft') this.go(Math.max(this.index - 1, 0));
        };
        this.onMove = () => this.place();
        document.addEventListener('keydown', this.onKey, true);
        window.addEventListener('resize', this.onMove);
        window.addEventListener('scroll', this.onMove, true);
        this.go(0);
    },
    go(index) {
        if (!this.layer || index < 0 || index >= this.steps.length) return;
        this.index = index;
        const step = this.steps[index];
        const labels = this.labels();
        step.el.scrollIntoView({ block: 'center', inline: 'nearest' });
        this.layer.querySelector('[data-help-card-title]').textContent = step.title;
        this.layer.querySelector('[data-help-card-title]').hidden = step.title === '';
        this.layer.querySelector('[data-help-card-text]').textContent = step.text;
        this.layer.querySelector('[data-help-card-step]').textContent = (labels.step ?? ':current / :total').replace(':current', index + 1).replace(':total', this.steps.length);
        this.layer.querySelector('[data-help-prev]').hidden = index === 0;
        this.layer.querySelector('[data-help-next]').textContent = index === this.steps.length - 1 ? (labels.done ?? '✓') : (labels.next ?? '›');
        this.place();
        this.layer.querySelector('[data-help-next]').focus({ preventScroll: true });
    },
    place() {
        if (!this.layer) return;
        const box = this.steps[this.index].el.getBoundingClientRect();
        const pad = 6;
        Object.assign(this.layer.querySelector('[data-help-spot]').style, {
            top: `${box.top - pad}px`, left: `${box.left - pad}px`, width: `${box.width + pad * 2}px`, height: `${box.height + pad * 2}px`,
        });
        const card = this.layer.querySelector('[data-help-card]');
        const below = box.bottom + pad + 12 + card.offsetHeight < window.innerHeight;
        const top = below ? box.bottom + pad + 12 : Math.max(12, box.top - pad - 12 - card.offsetHeight);
        const left = Math.min(Math.max(12, box.left), window.innerWidth - card.offsetWidth - 12);
        Object.assign(card.style, { top: `${top}px`, left: `${left}px` });
    },
    stop() {
        this.layer?.remove();
        this.layer = null;
        if (this.onKey) document.removeEventListener('keydown', this.onKey, true);
        if (this.onMove) {
            window.removeEventListener('resize', this.onMove);
            window.removeEventListener('scroll', this.onMove, true);
        }
    },
};

// Upload limits (meta dk-upload): refuse too-large files before sending, and say why any upload failed.
const uploads = {
    meta: () => document.querySelector('meta[name=dk-upload]'),
    max() {
        return Number(this.meta()?.content || 0);
    },
    /** First file larger than the limit, or null. */
    tooBig(files) {
        const max = this.max();
        return max > 0 ? (Array.from(files ?? []).find((file) => file.size > max) ?? null) : null;
    },
    /** True when the files may be sent; otherwise shows the reason. */
    check(files) {
        const file = this.tooBig(files);
        if (file) {
            window.dk?.toast((this.meta()?.dataset.tooBig ?? '').replace(':name', file.name), 'danger', 8000);
        }
        return file === null;
    },
    failed() {
        window.dk?.toast(this.meta()?.dataset.failed ?? 'Upload failed', 'danger', 8000);
    },
};
document.addEventListener(
    'change',
    (event) => {
        const input = event.target;
        if (input instanceof HTMLInputElement && input.type === 'file' && !uploads.check(input.files)) {
            event.stopImmediatePropagation(); // capture phase: Livewire never starts the upload
            input.value = '';
        }
    },
    true,
);
window.addEventListener('livewire-upload-error', () => uploads.failed());

// Failed admin requests (server error or no connection): say so and name the support contact (meta dk-error).
// With APP_DEBUG the Livewire error modal still shows; in production the toast replaces it.
const errorWarning = () => {
    const meta = () => document.querySelector('meta[name=dk-error]');
    const warn = () => window.dk?.toast(meta()?.content ?? 'Error', 'danger', 12000);
    window.Livewire.interceptRequest(({ onError, onFailure }) => {
        onError(({ response, preventDefault }) => {
            if (response.status < 500) return; // 419/403/422 have their own handling
            if (meta()?.dataset.debug !== '1') preventDefault();
            warn();
        });
        onFailure(() => warn());
    });
};
if (window.Livewire?.interceptRequest) errorWarning();
else document.addEventListener('livewire:init', errorWarning);

// "Choose from media" (only when a module rendered the dk-media-picker drawer).
const mediaPicker = {
    callback: null,
    kind: '',
    available: () => document.querySelector('[data-dk-media-picker]') !== null,
    pick(callback, options = {}) {
        this.callback = callback;
        this.kind = options.kind ?? '';
        window.Livewire?.dispatch('dk-media-picker-kind', { kind: this.kind });
        window.dk.drawer.open('dk-media-picker');
    },
};
window.addEventListener('dk-media-picked', (event) => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    const callback = mediaPicker.callback;
    if (!callback) return;
    mediaPicker.callback = null;
    window.dk.drawer.close('dk-media-picker');
    callback(detail);
});

// Esc closes the top drawer (confirm dialog handles its own Esc first).
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !window.Alpine || window.Alpine.store('dkConfirm').visible) {
        return;
    }
    const top = window.Alpine.store('dkDrawers').top();
    if (top) {
        window.dispatchEvent(new CustomEvent('dk-drawer-request-close', { detail: { name: top } }));
    }
});

// Events from Livewire ($this->dispatch('dk-toast', message: '...', type: 'success')) or plain JS.
window.addEventListener('dk-toast', (event) => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    window.dk?.toast(detail.message, detail.type ?? 'success', detail.timeout ?? 4000);
});
window.addEventListener('dk-drawer-open', (event) => window.dk?.drawer.open(event.detail.name));
window.addEventListener('dk-drawer-close', (event) => window.dk?.drawer.close(event.detail.name));

// <form data-confirm="message"> and <a data-confirm="message"> ask before continuing.
document.addEventListener(
    'submit',
    async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed) {
            return;
        }
        event.preventDefault();
        const ok = await window.dk.confirm({ message: form.dataset.confirm, danger: form.dataset.confirmDanger !== undefined });
        if (ok) {
            form.dataset.confirmed = '1';
            form.requestSubmit(event.submitter ?? undefined);
        }
    },
    true,
);
document.addEventListener(
    'click',
    async (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[data-confirm]') : null;
        if (!link) {
            return;
        }
        event.preventDefault();
        const ok = await window.dk.confirm({ message: link.dataset.confirm, danger: link.dataset.confirmDanger !== undefined });
        if (ok) {
            window.location.href = link.href;
        }
    },
    true,
);

// Ctrl/Cmd + S saves the form in the top drawer, or the first form on the page.
document.addEventListener('keydown', (event) => {
    if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 's' || !window.Alpine) {
        return;
    }
    const top = window.Alpine.store('dkDrawers').top();
    const scope = top ? document.querySelector(`[data-dk-drawer="${CSS.escape(top)}"]`) : document;
    const form = scope?.querySelector('form[data-dk-form]');
    if (form) {
        event.preventDefault();
        form.requestSubmit();
    }
});

// Global shortcuts: Ctrl/Cmd+K palette, "/" focus page search, "?" shortcut list.
const typing = (el) => el instanceof HTMLElement && (el.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName));
document.addEventListener('keydown', (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        window.dispatchEvent(new CustomEvent('dk-command-palette'));
        return;
    }
    if (typing(event.target) || event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }
    if (event.key === '/') {
        const search = document.querySelector('[data-dk-search]');
        if (search) {
            event.preventDefault();
            search.focus();
        }
    } else if (event.key === '?') {
        event.preventDefault();
        window.dk?.drawer.open('dk-shortcuts');
    }
});
window.addEventListener('dk-toggle-dark', () => window.Alpine?.store('dkTheme').toggle());
window.addEventListener('dk-shortcuts', () => window.dk?.drawer.open('dk-shortcuts'));
window.addEventListener('dk-logout', () => document.getElementById('dk-logout-form')?.submit());
