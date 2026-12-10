const viewportWidths = {desktop: 1280, tablet: 820, mobile: 390};

function initialize(root) {
    if (root.dataset.editorReady) return;
    const owner = root.closest('[wire\\:id]');
    const component = owner && window.Livewire?.find(owner.getAttribute('wire:id'));
    if (!component) return;

    root.dataset.editorReady = 'true';
    const data = JSON.parse(root.querySelector('[data-editor-data]').textContent);
    const find = selector => root.querySelector(selector);
    const elements = selector => [...root.querySelectorAll(selector)];
    const button = action => find(`[data-action="${action}"]`);
    const frame = find('[data-editor-frame]');
    const stage = find('[data-editor-stage]');
    const surface = find('[data-editor-surface]');
    const status = find('[data-editor-status]');
    const list = find('[data-section-list]');
    const history = find('[data-versions]');
    const fields = find('[data-editor-fields]');
    const partPicker = find('[data-editor-part]');
    const normalize = sections => sections.map(section => ({
        ...section,
        styles: Object.fromEntries(Object.entries(section.styles || {})),
        parts: Object.fromEntries(Object.entries(section.parts || {})),
    }));
    const blankSection = {
        type: 'custom', hidden: false, replace: true, title: '', text: '',
        image: null, alt: '', buttonLabel: '', buttonHref: '', styles: {}, parts: {},
    };

    let sections = normalize(data.sections);
    let active = sections[0]?.id;
    let activePart = '';
    let device = 'desktop';
    let revision = data.revision;
    let versions = data.versions;
    let hasDraft = data.hasDraft;
    let frameDocument;
    let saved = 0;
    let generation = 0;
    let pending;
    let timer;
    let uploading = false;
    let working = false;
    let undo = [];
    let redo = [];

    const sectionName = section => data.labels[section.id] ?? (section.title || (section.cloneOf ? `${data.labels[section.cloneOf]} kopyası` : 'Yeni bölüm'));
    const selected = () => sections.find(section => section.id === active);
    const sectionMarker = () => frameDocument?.querySelector(`[data-visual-section="${CSS.escape(active || '')}"]`);
    const snapshot = () => ({sections: structuredClone(sections), active, activePart});
    const call = (method, ...args) => component.$call(method, ...args);

    function announce(message, error = false) {
        status.textContent = message;
        status.dataset.error = String(error);
    }

    function refreshStatus() {
        announce(hasDraft ? 'Taslak kaydedildi. Ziyaretçiler yayındaki sürümü görüyor.' : 'Yayındaki düzen gösteriliyor.');
    }

    function refreshButtons() {
        button('undo').disabled = working || undo.length === 0;
        button('redo').disabled = working || redo.length === 0;
        button('preview').disabled = working || uploading;
        button('add').disabled = working || sections.length >= 40;
        button('reset').disabled = working;
        const publish = button('publish');
        if (publish) publish.disabled = working || uploading || (!hasDraft && saved === generation);
    }

    function frameSize() {
        const width = viewportWidths[device];
        const padding = 16;
        const scale = Math.min(1, Math.max(0.1, (stage.clientWidth - padding) / width));
        const height = Math.max(180, (stage.clientHeight - padding - 2) / scale);
        surface.style.width = `${width * scale}px`;
        frame.style.width = `${width}px`;
        frame.style.height = `${height}px`;
        frame.style.transform = `scale(${scale})`;
    }

    function loadFrame() {
        const url = new URL(data.preview, window.location.origin);
        url.searchParams.set('editor', '1');
        url.searchParams.set('v', revision);
        frame.src = url.href;
    }

    async function flush() {
        window.clearTimeout(timer);
        while (pending) await pending;
        if (saved === generation) return true;

        const version = generation;
        const snapshot = structuredClone(sections);
        announce('Taslak kaydediliyor…');
        pending = (async () => {
            const response = await call('saveDraft', snapshot, revision);
            if (!response || response.error) {
                announce(response?.error || 'Taslak kaydedilemedi.', true);
                return false;
            }
            saved = version;
            revision = response.revision;
            hasDraft = response.hasDraft;
            if (version === generation) {
                refreshStatus();
                loadFrame();
            }
            return true;
        })().catch(() => {
            announce('Taslak kaydedilemedi. Bağlantıyı kontrol edin.', true);
            return false;
        }).finally(() => {
            pending = null;
            refreshButtons();
        });

        return pending;
    }

    function afterEdit() {
        generation++;
        render();
        announce('Kaydedilmemiş taslak değişikliği');
        window.clearTimeout(timer);
        timer = window.setTimeout(() => void flush(), 450);
    }

    function edit(change) {
        if (working) return;
        const before = snapshot();
        change();
        undo.push(before);
        if (undo.length > 50) undo.shift();
        redo = [];
        afterEdit();
    }

    function travel(from, to) {
        if (working || from.length === 0) return;
        to.push(snapshot());
        const previous = from.pop();
        sections = previous.sections;
        active = previous.active;
        activePart = previous.activePart;
        afterEdit();
    }

    function switchSection(id, scroll = false, part = '') {
        active = id;
        activePart = part;
        render();
        updateCanvasSelection(scroll);
    }

    function move(from, to) {
        if (from === to || from < 0 || to < 0 || to >= sections.length) return;
        edit(() => {
            const [section] = sections.splice(from, 1);
            sections.splice(to, 0, section);
            active = section.id;
        });
    }

    function labelPart(className, value) {
        const span = document.createElement('span');
        span.className = className;
        span.textContent = value;
        return span;
    }

    function renderList() {
        const focused = list.contains(document.activeElement) ? document.activeElement.dataset.sectionControl : null;
        list.replaceChildren(...sections.map((section, index) => {
            const item = document.createElement('li');
            item.dataset.active = String(section.id === active);
            item.draggable = true;
            item.addEventListener('dragstart', event => {
                event.dataTransfer.setData('text/plain', section.id);
                event.dataTransfer.effectAllowed = 'move';
            });
            item.addEventListener('dragover', event => {
                event.preventDefault();
                item.dataset.drop = 'true';
            });
            item.addEventListener('dragleave', () => delete item.dataset.drop);
            item.addEventListener('drop', event => {
                event.preventDefault();
                delete item.dataset.drop;
                const sourceId = event.dataTransfer.getData('text/plain');
                move(sections.findIndex(candidate => candidate.id === sourceId), index);
            });

            const name = sectionName(section);
            const choose = document.createElement('button');
            choose.type = 'button';
            choose.dataset.sectionControl = section.id;
            choose.setAttribute('aria-pressed', String(section.id === active));
            choose.append(labelPart('visual-editor__section-label', name));
            if (section.hidden) choose.append(labelPart('visual-editor__section-hidden', 'Gizli'));
            choose.addEventListener('click', () => switchSection(section.id, true));
            item.append(choose);

            for (const [offset, icon, title] of [[-1, '↑', 'yukarı taşı'], [1, '↓', 'aşağı taşı']]) {
                const reorder = document.createElement('button');
                reorder.type = 'button';
                reorder.className = 'visual-editor__move';
                reorder.dataset.sectionControl = `${section.id}:${offset}`;
                reorder.textContent = icon;
                reorder.setAttribute('aria-label', `${name} bölümünü ${title}`);
                reorder.disabled = index + offset < 0 || index + offset >= sections.length;
                reorder.addEventListener('click', () => move(index, index + offset));
                item.append(reorder);
            }
            return item;
        }));

        if (focused) {
            list.querySelector(`[data-section-control="${CSS.escape(focused)}"]:enabled`)?.focus({preventScroll: true});
        }
    }

    function renderFields() {
        const section = selected();
        fields.disabled = working || !section;
        if (!section) return;

        const custom = section.type === 'custom';
        const hasOriginal = !custom || Boolean(section.cloneOf);
        const parts = section.hidden || section.replace ? [] : [...(sectionMarker()?.querySelectorAll('[data-visual-part]') ?? [])];
        const options = [['', 'Bölümün tamamı'], ...parts.map(part => [part.dataset.visualPart, part.dataset.visualLabel])];
        if (JSON.stringify(options) !== partPicker.dataset.options) {
            partPicker.replaceChildren(...options.map(([id, label]) => new Option(label, id)));
            partPicker.dataset.options = JSON.stringify(options);
        }
        const part = parts.find(item => item.dataset.visualPart === activePart);
        if (!part) activePart = '';
        partPicker.value = activePart;
        find('[data-part-control]').hidden = parts.length === 0;
        for (const control of elements('[data-section-only]')) control.hidden = Boolean(part);
        find('[data-selected-name]').textContent = part?.dataset.visualLabel ?? sectionName(section);
        find('[data-native-control]').hidden = Boolean(part) || !hasOriginal;
        find('[data-content-controls]').hidden = Boolean(part) || (hasOriginal && !section.replace);
        button('remove').hidden = !custom;
        button('duplicate').disabled = sections.length >= 40;

        for (const input of elements('[data-field]')) {
            const value = section[input.dataset.field];
            if (input.type === 'checkbox') input.checked = Boolean(value);
            else if (input !== document.activeElement) input.value = value ?? '';
        }
        const styles = (part ? section.parts[activePart] : section.styles)?.[device] ?? {};
        for (const input of elements('[data-style]')) {
            if (input !== document.activeElement) input.value = styles[input.dataset.style] ?? '';
        }
        find('[data-clear-image="image"]').hidden = !section.image;
        find('[data-clear-image="backgroundImage"]').hidden = !styles.backgroundImage;
    }

    function renderHistory() {
        history.replaceChildren();
        if (versions.length === 0) {
            const note = document.createElement('p');
            note.textContent = 'Henüz yayımlanmış bir düzen yok.';
            history.append(note);
            return;
        }

        for (const version of versions) {
            const entry = document.createElement('button');
            entry.type = 'button';
            entry.textContent = `${version.label} sürümünü taslağa al`;
            entry.addEventListener('click', () => {
                if (window.confirm('Seçili sürüm şu anki taslağın yerini alsın mı?')) {
                    void perform('restoreVersion', [version.id], 'Sürüm taslağa alındı.');
                }
            });
            history.append(entry);
        }
    }

    function render() {
        renderList();
        renderFields();
        refreshButtons();
        updateCanvasSelection();
    }

    function setStyle(section, viewport, key, value, part = '') {
        const styles = part ? (section.parts[part] ??= {}) : section.styles;
        const deviceStyles = styles[viewport] ?? {};
        if (value === null || value === '') delete deviceStyles[key];
        else deviceStyles[key] = value;
        if (Object.keys(deviceStyles).length) styles[viewport] = deviceStyles;
        else delete styles[viewport];
        if (part && Object.keys(styles).length === 0) delete section.parts[part];
    }

    partPicker.addEventListener('change', () => switchSection(active, true, partPicker.value));

    for (const input of elements('[data-field], [data-style]')) {
        input.addEventListener('change', () => {
            const section = selected();
            if (!section || !input.reportValidity()) return;
            const styleKey = input.dataset.style;
            const part = activePart;
            if (part && styleKey !== 'width' && styleKey !== 'height') return;
            const styles = part ? section.parts[part] : section.styles;
            const value = input.type === 'checkbox' ? input.checked
                : input.type === 'number' && input.value !== '' ? Number(input.value) : input.value.trim();
            if (styleKey && (styles?.[device]?.[styleKey] ?? '') === value) return;
            if (!styleKey && (section[input.dataset.field] ?? '') === value) return;
            edit(() => {
                if (styleKey) setStyle(section, device, styleKey, value, part);
                else section[input.dataset.field] = value;
            });
        });
    }

    for (const field of elements('[data-image]')) {
        field.addEventListener('change', () => {
            const file = field.files[0];
            const sectionId = active;
            const viewport = device;
            field.value = '';
            if (!file || uploading || working) return;
            uploading = true;
            refreshButtons();
            announce('Fotoğraf yükleniyor…');
            const failed = () => {
                uploading = false;
                refreshButtons();
                announce('Fotoğraf yüklenemedi. En fazla 8 MB boyutunda JPG, PNG veya WebP kullanın.', true);
            };
            component.$upload('visualImage', file, async () => {
                try {
                    const result = await call('storeImage');
                    uploading = false;
                    refreshButtons();
                    const section = sections.find(candidate => candidate.id === sectionId);
                    if (result?.path && section) {
                        edit(() => {
                            if (field.dataset.image === 'image') section.image = result.path;
                            else setStyle(section, viewport, 'backgroundImage', result.path);
                        });
                        if (field.dataset.image === 'image' && !section.alt && active === sectionId) {
                            find('[data-field="alt"]').focus();
                        }
                    } else if (result?.error) {
                        announce(result.error, true);
                    }
                } catch {
                    failed();
                }
            }, failed);
        });
    }

    for (const control of elements('[data-clear-image]')) {
        control.addEventListener('click', () => {
            const section = selected();
            if (!section) return;
            edit(() => {
                if (control.dataset.clearImage === 'image') section.image = null;
                else setStyle(section, device, 'backgroundImage', null);
            });
        });
    }

    button('undo').addEventListener('click', () => travel(undo, redo));
    button('redo').addEventListener('click', () => travel(redo, undo));
    button('add').addEventListener('click', () => edit(() => {
        const section = structuredClone(blankSection);
        section.id = `custom-${crypto.randomUUID()}`;
        sections.splice(sections.findIndex(candidate => candidate.id === active) + 1, 0, section);
        active = section.id;
    }));
    button('remove').addEventListener('click', () => {
        const index = sections.findIndex(section => section.id === active);
        if (sections[index]?.type !== 'custom') return;
        edit(() => {
            sections.splice(index, 1);
            active = sections[Math.max(0, index - 1)].id;
        });
    });
    button('duplicate').addEventListener('click', () => {
        const section = selected();
        if (!section || sections.length >= 40) return;
        edit(() => {
            const copy = {...structuredClone(section), id: `custom-${crypto.randomUUID()}`, type: 'custom'};
            if (section.type === 'native') copy.cloneOf = section.id;
            sections.splice(sections.indexOf(section) + 1, 0, copy);
            active = copy.id;
        });
    });

    async function perform(method, args, success) {
        if (working || uploading) return;
        working = true;
        render();
        try {
            if (!await flush()) return;
            const result = await call(method, ...args, revision);
            if (!result || result.error) {
                announce(result?.error || 'İşlem tamamlanamadı.', true);
                return;
            }
            if (method !== 'publishDraft') {
                undo.push(snapshot());
                redo = [];
            }
            revision = result.revision;
            sections = normalize(result.sections);
            hasDraft = result.hasDraft;
            versions = result.versions;
            if (!selected()) active = sections[0]?.id;
            renderHistory();
            loadFrame();
            announce(success);
        } catch {
            announce('İşlem tamamlanamadı. Bağlantıyı kontrol edin.', true);
        } finally {
            working = false;
            render();
        }
    }

    button('publish')?.addEventListener('click', () => {
        if (window.confirm('Görsel düzen ziyaretçilere açılsın mı?')) {
            void perform('publishDraft', [], 'Düzen yayımlandı.');
        }
    });
    button('reset').addEventListener('click', () => {
        if (window.confirm('Varsayılan düzen şu anki taslağın yerini alsın mı?')) {
            void perform('resetDraft', [], 'Varsayılan düzen taslağa alındı.');
        }
    });
    button('preview').addEventListener('click', async () => {
        if (saved === generation) {
            window.open(data.preview, '_blank', 'noopener');
        } else if (await flush()) {
            window.location.assign(data.preview);
        }
    });
    find('[data-editor-target]').addEventListener('change', async event => {
        if (await flush()) window.location.assign(event.target.value);
    });

    for (const control of elements('[data-device]')) {
        control.addEventListener('click', () => {
            device = control.dataset.device;
            for (const choice of elements('[data-device]')) choice.setAttribute('aria-pressed', String(choice === control));
            frameSize();
            renderFields();
        });
    }

    function updateCanvasSelection(scroll = false) {
        if (!frameDocument) return;
        for (const marker of frameDocument.querySelectorAll('[data-visual-selected]')) delete marker.dataset.visualSelected;
        for (const handle of frameDocument.querySelectorAll('[data-visual-handle]')) handle.remove();

        const section = sectionMarker();
        const marker = activePart ? section?.querySelector(`[data-visual-part="${CSS.escape(activePart)}"]`) : section;
        if (!marker) return;
        marker.dataset.visualSelected = 'true';
        if (scroll) marker.scrollIntoView({block: 'nearest'});
        if (selected()?.hidden || (!activePart && !marker.classList.contains('relative'))) return;

        for (const [key, name] of [['width', 'Genişliği sürükleyerek ayarla'], ['height', 'Yüksekliği sürükleyerek ayarla'], ['both', 'Boyutu sürükleyerek ayarla']]) {
            const handle = frameDocument.createElement('button');
            handle.dataset.visualHandle = key;
            handle.type = 'button';
            handle.tabIndex = -1;
            handle.setAttribute('aria-label', name);
            handle.title = name;
            handle.addEventListener('pointerdown', event => resizeSection(event, marker, handle, key));
            marker.append(handle);
        }
    }

    function resizeSection(event, marker, handle, key) {
        const section = selected();
        if (!section || working || event.button !== 0) return;
        event.preventDefault();
        event.stopPropagation();
        handle.setPointerCapture(event.pointerId);

        const rect = marker.getBoundingClientRect();
        const origin = {x: event.clientX, y: event.clientY};
        const viewport = device;
        const activeBefore = active;
        const part = activePart;
        const originalStyle = marker.getAttribute('style');
        let width = Math.round(rect.width);
        let height = Math.round(rect.height);
        const drag = next => {
            if (key !== 'height') {
                width = Math.round(Math.min(2400, Math.max(40, rect.width + next.clientX - origin.x)));
                marker.style.width = `${width}px`;
                if (part) {
                    marker.style.maxWidth = '100%';
                    marker.style.setProperty('--visual-part-width', `${width}px`);
                    marker.style.setProperty('--visual-part-grow', '0');
                }
            }
            if (key !== 'width') {
                height = Math.round(Math.min(4000, Math.max(40, rect.height + next.clientY - origin.y)));
                marker.style.height = `${height}px`;
                if (part) marker.style.minHeight = '0';
            }
        };
        handle.addEventListener('pointermove', drag);
        const end = done => {
            handle.removeEventListener('pointermove', drag);
            if (activeBefore !== active || part !== activePart || done.type === 'pointercancel') {
                if (originalStyle === null) marker.removeAttribute('style');
                else marker.setAttribute('style', originalStyle);
                return;
            }
            edit(() => {
                if (key !== 'height') setStyle(section, viewport, 'width', width, part);
                if (key !== 'width') setStyle(section, viewport, 'height', height, part);
            });
        };
        handle.addEventListener('pointerup', end, {once: true});
        handle.addEventListener('pointercancel', end, {once: true});
    }

    frame.addEventListener('load', () => {
        try {
            frameDocument = frame.contentDocument;
            if (!frameDocument?.querySelector('[data-visual-section]')) return;
            const overlayStyles = frameDocument.createElement('style');
            overlayStyles.textContent = `
                [data-visual-selected]{outline:2px solid #146fac;outline-offset:-2px}
                [data-visual-section][data-visual-selected]{overflow:visible!important}
                [data-visual-part][data-visual-selected]:not(.relative){position:relative}
                [data-visual-part] iframe{pointer-events:none}
                [data-visual-handle]{position:absolute;z-index:1000;display:block;width:16px;height:16px;border:2px solid #fff;background:#146fac;border-radius:50%;touch-action:none}
                [data-visual-handle="width"]{inset:50% 2px auto auto;cursor:ew-resize}
                [data-visual-handle="height"]{inset:auto auto 2px 50%;cursor:ns-resize}
                [data-visual-handle="both"]{inset:auto 2px 2px auto;cursor:nwse-resize}
            `;
            frameDocument.head.append(overlayStyles);
            frameDocument.addEventListener('click', event => {
                const marker = event.target.closest('[data-visual-section]');
                const part = event.target.closest('[data-visual-part]')?.dataset.visualPart ?? '';
                const interactive = event.target.closest('a, button, input, textarea, select, form');
                if (interactive || marker) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                if (event.target.closest('[data-visual-handle]')) return;
                if (marker && (marker.dataset.visualSection !== active || part !== activePart)) {
                    switchSection(marker.dataset.visualSection, false, part);
                }
            }, true);
            frameDocument.addEventListener('submit', event => event.preventDefault(), true);
            renderFields();
            updateCanvasSelection();
        } catch {
            frameDocument = null;
        }
    });

    window.addEventListener('beforeunload', event => {
        if (saved !== generation || uploading) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    new ResizeObserver(frameSize).observe(stage);
    renderHistory();
    render();
    refreshStatus();
    frameSize();
    loadFrame();
}

const bindEditors = () => document.querySelectorAll('[data-visual-editor]').forEach(initialize);
document.addEventListener('livewire:initialized', bindEditors);
document.addEventListener('livewire:navigated', bindEditors);
bindEditors();
