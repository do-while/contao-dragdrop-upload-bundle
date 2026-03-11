/**
 * do-while/contao-dragdrop-upload-bundle
 * dragdropupload.js – Vanilla JS, keine externen Abhängigkeiten
 *
 * Initialisiert alle .dragdrop-zone[data-config]-Elemente auf der Seite.
 * Wird ein Widget dynamisch in den DOM eingefügt (z. B. per Ajax),
 * kann die Initialisierung manuell ausgelöst werden:
 *   window.DragDropUpload.init();
 */

(function (global) {
    'use strict';

    /* ----------------------------------------------------------
       Inline-SVG-Icons
    ---------------------------------------------------------- */
    var ICON = {
        spinner: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="file-icon dragdrop-spin"><circle cx="12" cy="12" r="10" stroke-opacity=".25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>',
        file:    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="file-icon"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>',
        check:   '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="file-icon"><polyline points="20 6 9 17 4 12"/></svg>',
        error:   '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="file-icon"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        remove:  '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
    };

    /* ----------------------------------------------------------
       Hilfsfunktionen
    ---------------------------------------------------------- */
    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatBytes(bytes) {
        if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(1) + '\u00a0GB';
        if (bytes >= 1048576)    return (bytes / 1048576).toFixed(1)    + '\u00a0MB';
        if (bytes >= 1024)       return Math.round(bytes / 1024)        + '\u00a0KB';
        return bytes + '\u00a0Byte';
    }

    function uid() {
        return 'f' + Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
    }

    /* ----------------------------------------------------------
       Widget-Klasse
    ---------------------------------------------------------- */
    function DragDropWidget(zoneEl) {
        this.zone    = zoneEl;
        this.cfg     = JSON.parse(zoneEl.dataset.config || '{}');
        this.inputEl = document.getElementById('ctrl_' + this.cfg.widgetId + '_input');
        this.listEl  = document.getElementById('ctrl_' + this.cfg.widgetId + '_list');
        this.entries = [];   // { id, name, size, status, path, errorMsg }

        if (!this.inputEl || !this.listEl) {
            console.warn('DragDropUpload: Kein Input- oder Listen-Element für', this.cfg.widgetId);
            return;
        }

        this._bindEvents();
    }

    /* ---------- Event-Binding -------------------------------- */
    DragDropWidget.prototype._bindEvents = function () {
        var self = this;

        self.zone.addEventListener('dragenter', function(e) {
            e.preventDefault();
            e.stopPropagation();
            self.zone.classList.add('is-dragover');
        });

        self.zone.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.stopPropagation();
            self.zone.classList.add('is-dragover');
        });

        self.zone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (!self.zone.contains(e.relatedTarget)) {
                self.zone.classList.remove('is-dragover');
            }
        });

        self.zone.addEventListener('drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            self.zone.classList.remove('is-dragover');
            self._handleFiles(e.dataTransfer.files);
        });

        // Browser-Default auf Document-Ebene verhindern
        document.addEventListener('dragover', function(e) { e.preventDefault(); });
        document.addEventListener('drop',     function(e) { e.preventDefault(); });

        // Klick → File-Dialog (aber nicht wenn auf dem Input selbst geklickt wird)
        self.zone.addEventListener('click', function (e) {
            if (e.target !== self.inputEl) {
                self.inputEl.click();
            }
        });

        // Tastatur-Zugänglichkeit
        self.zone.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                self.inputEl.click();
            }
        });

        // File-Input Change
        self.inputEl.addEventListener('change', function () {
            self._handleFiles(self.inputEl.files);
            self.inputEl.value = '';
        });
    };

    /* ---------- Dateien verarbeiten ------------------------- */
    DragDropWidget.prototype._handleFiles = function (fileList) {
        var self  = this;
        var files = Array.prototype.slice.call(fileList);

        files.forEach(function (file) {
            // Maximale Dateianzahl prüfen
            var activeCount = self.entries.filter(function (e) { return e.status !== 'error'; }).length;

            if (self.cfg.maxFiles > 0 && activeCount >= self.cfg.maxFiles) {
                self._showZoneError(
                    self.cfg.labels.maxFiles.replace('%d', self.cfg.maxFiles)
                );
                return;
            }

            // Client-seitige Vorab-Validierung
            var clientErr = self._validateClient(file);

            var entry = {
                id:       uid(),
                name:     file.name,
                size:     file.size,
                status:   clientErr ? 'error' : 'uploading',
                path:     null,
                errorMsg: clientErr || null,
            };

            self.entries.push(entry);
            self._renderEntry(entry);

            if (!clientErr) {
                self._upload(file, entry);
            }
        });
    };

    DragDropWidget.prototype._validateClient = function (file) {
        var cfg = this.cfg;

        if (cfg.maxSize && file.size > cfg.maxSize) {
            return (cfg.labels.maxSize || 'Datei "%s" zu groß (%s).')
                .replace('%s', escHtml(file.name))
                .replace('%s', formatBytes(cfg.maxSize));
        }

        var ext = (file.name.split('.').pop() || '').toLowerCase();
        if (cfg.extensions && cfg.extensions.length > 0 && cfg.extensions.indexOf(ext) === -1) {
            return (cfg.labels.wrongType || 'Dateityp ".%s" nicht erlaubt.').replace('%s', ext);
        }

        return null;
    };

    /* ---------- AJAX-Upload --------------------------------- */
    DragDropWidget.prototype._upload = function (file, entry) {
        var self = this;

        var formData = new FormData();
        formData.append('action',        'dragdropUpload');
        formData.append('widgetId',      this.cfg.widgetId);
        formData.append('widgetConfig',  JSON.stringify(this.cfg));
        formData.append('REQUEST_TOKEN', this.cfg.csrfToken);
        formData.append('file',          file);

        var xhr = new XMLHttpRequest();
        xhr.open('POST', this.cfg.uploadUrl, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        // Fortschritt
        xhr.upload.addEventListener('progress', function (e) {
            if (!e.lengthComputable) return;
            var pct = Math.round((e.loaded / e.total) * 100);
            var bar = document.querySelector('#item_' + entry.id + ' .file-progress-bar');
            if (bar) bar.style.width = pct + '%';
        });

        xhr.addEventListener('load', function () {
            var data;
            try {
                data = JSON.parse(xhr.responseText);
            } catch (ex) {
                data = { error: 'Ungültige Server-Antwort.' };
            }

            if (data.success) {
                entry.status = 'success';
                entry.path   = data.path;
                entry.name   = data.filename;
                entry.size   = data.size || entry.size;
                self._addHiddenInput(entry);
            } else {
                entry.status   = 'error';
                entry.errorMsg = data.error || self.cfg.labels.error;
            }

            self._updateEntry(entry);
        });

        xhr.addEventListener('error', function () {
            entry.status   = 'error';
            entry.errorMsg = self.cfg.labels.error + ': Netzwerkfehler';
            self._updateEntry(entry);
        });

        xhr.send(formData);
    };

    /* ---------- Versteckte Inputs für Submit --------------- */
    DragDropWidget.prototype._addHiddenInput = function (entry) {
        if (document.getElementById('hidden_' + entry.id)) return;

        var input   = document.createElement('input');
        input.type  = 'hidden';
        input.id    = 'hidden_' + entry.id;
        input.name  = this.cfg.widgetId + '[]';
        input.value = entry.path;

        var wrapper = this.zone.closest('.widget');
        if (wrapper) wrapper.appendChild(input);
    };

    DragDropWidget.prototype._removeHiddenInput = function (entry) {
        var el = document.getElementById('hidden_' + entry.id);
        if (el) el.parentNode.removeChild(el);
    };

    /* ---------- DOM-Rendering ------------------------------- */
    DragDropWidget.prototype._renderEntry = function (entry) {
        var li    = document.createElement('li');
        li.id     = 'item_' + entry.id;
        li.className = this._liClass(entry);
        li.innerHTML = this._buildHtml(entry);
        this.listEl.appendChild(li);
        this._bindRemove(li, entry);
    };

    DragDropWidget.prototype._updateEntry = function (entry) {
        var li = document.getElementById('item_' + entry.id);
        if (!li) return;
        li.className = this._liClass(entry);
        li.innerHTML = this._buildHtml(entry);
        this._bindRemove(li, entry);
    };

    DragDropWidget.prototype._liClass = function (entry) {
        var map = { uploading: 'is-uploading', success: 'is-success', error: 'is-error' };
        return map[entry.status] || '';
    };

    DragDropWidget.prototype._buildHtml = function (entry) {
        var icon    = ICON.file;
        var meta    = '';
        var removeBtn = '<button type="button" class="file-remove" aria-label="' + escHtml(this.cfg.labels.remove) + '">' + ICON.remove + '</button>';

        if (entry.status === 'uploading') {
            icon = ICON.spinner;
            meta = '<div class="file-progress"><div class="file-progress-bar" style="width:30%"></div></div>';
        } else if (entry.status === 'success') {
            icon = ICON.check;
            meta = '<span class="file-size">' + formatBytes(entry.size) + '</span>' + removeBtn;
        } else if (entry.status === 'error') {
            icon = ICON.error;
            meta = '<span class="file-error-msg">' + escHtml(entry.errorMsg || '') + '</span>' + removeBtn;
        }

        return icon +
            '<span class="file-name" title="' + escHtml(entry.name) + '">' + escHtml(entry.name) + '</span>' +
            meta;
    };

    DragDropWidget.prototype._bindRemove = function (li, entry) {
        var self = this;
        var btn  = li.querySelector('.file-remove');
        if (!btn) return;

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            self._removeHiddenInput(entry);
            self.entries = self.entries.filter(function (e) { return e.id !== entry.id; });
            li.parentNode && li.parentNode.removeChild(li);
        });
    };

    /* ---------- Zonen-Fehlermeldung (temporär) ------------- */
    DragDropWidget.prototype._showZoneError = function (msg) {
        var self   = this;
        var errId  = this.cfg.widgetId + '_zone_error';
        var errEl  = document.getElementById(errId);

        if (!errEl) {
            errEl    = document.createElement('p');
            errEl.id = errId;
            errEl.className = 'dragdrop-zone-error';
            this.listEl.parentNode.insertBefore(errEl, this.listEl);
        }

        errEl.textContent = msg;
        this.zone.classList.add('has-error');

        clearTimeout(this._errTimer);
        this._errTimer = setTimeout(function () {
            errEl.parentNode && errEl.parentNode.removeChild(errEl);
            self.zone.classList.remove('has-error');
        }, 4500);
    };

    /* ----------------------------------------------------------
       Initialisierung
    ---------------------------------------------------------- */
    function initAll() {
        var zones = document.querySelectorAll('.dragdrop-zone[data-config]');
        for (var i = 0; i < zones.length; i++) {
            var zone = zones[i];
            if (!zone.dataset.initialized) {
                zone.dataset.initialized = '1';
                new DragDropWidget(zone);
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

    // Öffentliche API für dynamisch nachgeladene Widgets
    global.DragDropUpload = { init: initAll };

}(window));
