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
        mode: storage.get('dk-theme', document.documentElement.dataset.theme || 'system'),
        init() {
            applyTheme(this.mode);
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => applyTheme(this.mode));
        },
        set(mode) {
            this.mode = mode;
            storage.set('dk-theme', mode);
            applyTheme(mode);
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
    });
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
