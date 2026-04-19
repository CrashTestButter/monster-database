import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['canvas', 'file', 'frameWidth', 'frameHeight', 'columns', 'rows',
                       'padding', 'margin', 'info', 'frames', 'actions', 'prefix',
                       'poolPanel', 'poolLicense', 'poolShared', 'poolConfirm', 'poolStatus',
                       'poolCreditRow', 'poolCreditName'];

    connect() {
        this.image = null;
        this.scale = 2;
        this.extractedFrames = [];
    }

    loadFile() {
        const file = this.fileTarget.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (e) => {
            this.image = new Image();
            this.image.onload = () => this.onImageLoaded();
            this.image.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    onImageLoaded() {
        this.autoDetect();
        this.redraw();
    }

    autoDetect() {
        if (!this.image) return;

        const w = this.image.width;
        const h = this.image.height;
        const margin = this.val('margin');
        const padding = this.val('padding');
        const uw = w - 2 * margin;
        const uh = h - 2 * margin;

        if (this.frameWidthTarget.value && this.frameHeightTarget.value) {
            this.updateGrid();
            return;
        }

        const sizes = [128, 96, 64, 48, 32, 24, 16];
        for (const size of sizes) {
            const step = size + padding;
            if ((uw + padding) % step === 0 && (uh + padding) % step === 0) {
                this.frameWidthTarget.value = size;
                this.frameHeightTarget.value = size;
                break;
            }
        }

        this.updateGrid();
    }

    updateGrid() {
        if (!this.image) return;

        const fw = this.val('frameWidth');
        const fh = this.val('frameHeight');
        const padding = this.val('padding');
        const margin = this.val('margin');

        if (fw < 16 || fh < 16) {
            this.columnsTarget.value = '';
            this.rowsTarget.value = '';
            this.infoTarget.textContent = `Image: ${this.image.width}x${this.image.height}px - frame size must be at least 16px`;
            this.framesTarget.innerHTML = '';
            this.actionsTarget.classList.add('hidden');
            return;
        }

        const uw = this.image.width - 2 * margin;
        const uh = this.image.height - 2 * margin;

        const cols = Math.floor((uw + padding) / (fw + padding));
        const rows = Math.floor((uh + padding) / (fh + padding));

        this.columnsTarget.value = cols;
        this.rowsTarget.value = rows;

        this.redraw();
    }

    redraw() {
        if (!this.image) return;

        const fw = this.val('frameWidth');
        const fh = this.val('frameHeight');
        const cols = this.val('columns');
        const rows = this.val('rows');
        const padding = this.val('padding');
        const margin = this.val('margin');
        const s = this.scale;

        const canvas = this.canvasTarget;
        canvas.width = this.image.width * s;
        canvas.height = this.image.height * s;

        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = false;
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        this.drawCheckerboard(ctx, canvas.width, canvas.height, s);
        ctx.drawImage(this.image, 0, 0, canvas.width, canvas.height);

        if (!fw || !fh || fw < 16 || fh < 16 || !cols || !rows) {
            this.infoTarget.textContent = `Image: ${this.image.width}x${this.image.height}px - set frame size (min 16px) to see grid`;
            this.framesTarget.innerHTML = '';
            this.actionsTarget.classList.add('hidden');
            return;
        }

        const total = cols * rows;
        ctx.strokeStyle = 'rgba(124, 92, 191, 0.8)';
        ctx.lineWidth = 2;
        ctx.font = `${10 * s}px system-ui`;
        ctx.fillStyle = 'rgba(255, 255, 255, 0.7)';

        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                const x = (margin + c * (fw + padding)) * s;
                const y = (margin + r * (fh + padding)) * s;
                ctx.strokeRect(x, y, fw * s, fh * s);
                ctx.fillText(String(r * cols + c + 1), x + 3 * s, y + 11 * s);
            }
        }

        this.infoTarget.textContent = `Image: ${this.image.width}x${this.image.height}px | Grid: ${cols}x${rows} = ${total} frames | Frame: ${fw}x${fh}px`;

        this.extractFrames(fw, fh, cols, rows, padding, margin);
        this.actionsTarget.classList.remove('hidden');
    }

    extractFrames(fw, fh, cols, rows, padding, margin) {
        const container = this.framesTarget;
        container.innerHTML = '';
        this.extractedFrames = [];

        const thumbScale = Math.min(3, Math.max(1, Math.floor(96 / Math.max(fw, fh))));

        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                const idx = r * cols + c + 1;
                const sx = margin + c * (fw + padding);
                const sy = margin + r * (fh + padding);

                // Extract raw frame at original size
                const raw = document.createElement('canvas');
                raw.width = fw;
                raw.height = fh;
                const rctx = raw.getContext('2d');
                rctx.drawImage(this.image, sx, sy, fw, fh, 0, 0, fw, fh);

                // Check empty
                const data = rctx.getImageData(0, 0, fw, fh).data;
                let empty = true;
                for (let i = 3; i < data.length; i += 16) {
                    if (data[i] > 0) { empty = false; break; }
                }

                // Scaled thumbnail for display
                const thumb = document.createElement('canvas');
                thumb.width = fw * thumbScale;
                thumb.height = fh * thumbScale;
                thumb.className = 'frame-thumb';
                thumb.title = `Frame ${idx} - click to download`;

                const tctx = thumb.getContext('2d');
                tctx.imageSmoothingEnabled = false;
                this.drawCheckerboard(tctx, thumb.width, thumb.height, thumbScale);
                tctx.drawImage(this.image, sx, sy, fw, fh, 0, 0, fw * thumbScale, fh * thumbScale);

                const wrapper = document.createElement('div');
                wrapper.className = 'frame-thumb-wrapper' + (empty ? ' frame-empty' : '');

                // Click to download single frame
                if (!empty) {
                    wrapper.classList.add('frame-thumb-clickable');
                    wrapper.addEventListener('click', () => this.downloadSingle(raw, idx));
                }

                const label = document.createElement('span');
                label.className = 'frame-label';
                label.textContent = empty ? `${idx} (empty)` : String(idx);

                wrapper.appendChild(thumb);
                wrapper.appendChild(label);
                container.appendChild(wrapper);

                if (!empty) {
                    this.extractedFrames.push({ canvas: raw, index: idx });
                }
            }
        }
    }

    downloadSingle(canvas, index) {
        const prefix = this.hasPrefixTarget ? this.prefixTarget.value || 'sprite' : 'sprite';
        const filename = `${prefix}_${String(index).padStart(3, '0')}.png`;

        canvas.toBlob(blob => {
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            a.click();
            URL.revokeObjectURL(url);
        }, 'image/png');
    }

    async downloadAll() {
        if (this.extractedFrames.length === 0) return;

        const prefix = this.hasPrefixTarget ? this.prefixTarget.value || 'sprite' : 'sprite';

        const { default: JSZip } = await import('jszip');
        const zip = new JSZip();

        const promises = this.extractedFrames.map(frame => {
            return new Promise(resolve => {
                frame.canvas.toBlob(blob => {
                    const filename = `${prefix}_${String(frame.index).padStart(3, '0')}.png`;
                    zip.file(filename, blob);
                    resolve();
                }, 'image/png');
            });
        });

        await Promise.all(promises);

        const blob = await zip.generateAsync({ type: 'blob' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${prefix}_sprites.zip`;
        a.click();
        URL.revokeObjectURL(url);
    }

    togglePoolPanel() {
        this.poolPanelTarget.classList.toggle('hidden');
    }

    toggleCreditField() {
        this.poolCreditRowTarget.classList.remove('hidden');
    }

    async contributeToPool() {
        if (this.extractedFrames.length === 0) return;

        if (!this.poolConfirmTarget.checked) {
            this.poolStatusTarget.textContent = 'You must confirm the license declaration.';
            this.poolStatusTarget.className = 'pool-status pool-status--error';
            return;
        }

        const license = this.poolLicenseTarget.value;
        const shared = this.poolSharedTarget.value === 'shared';
        const prefix = this.hasPrefixTarget ? this.prefixTarget.value || 'sprite' : 'sprite';
        const creditName = this.hasPoolCreditNameTarget ? this.poolCreditNameTarget.value : '';

        if (license === 'cc-by-4.0' && !creditName.trim()) {
            this.poolStatusTarget.textContent = 'CC-BY 4.0 requires a credit name.';
            this.poolStatusTarget.className = 'pool-status pool-status--error';
            return;
        }

        if (license === 'cc0' && !creditName.trim()) {
            // Not required, but gently nudge
            if (!confirm('No credit name set. CC0 doesn\'t require it, but it\'s nice to give credit. Continue without?')) {
                return;
            }
        }

        const total = this.extractedFrames.length;
        this.poolStatusTarget.textContent = `Uploading ${total} sprites to pool...`;
        this.poolStatusTarget.className = 'pool-status';

        // Convert all frames to blobs first
        const blobs = await Promise.all(
            this.extractedFrames.map(frame =>
                new Promise(resolve => {
                    frame.canvas.toBlob(blob => resolve({ blob, index: frame.index }), 'image/png');
                })
            )
        );

        // Upload in chunks of 50 to avoid PHP max_file_uploads limit
        const chunkSize = 50;
        let totalAdded = 0;

        try {
            for (let i = 0; i < blobs.length; i += chunkSize) {
                const chunk = blobs.slice(i, i + chunkSize);

                const formData = new FormData();
                formData.append('license', license);
                formData.append('shared', shared ? '1' : '0');
                formData.append('license_confirmed', '1');
                formData.append('prefix', prefix);
                if (creditName.trim()) {
                    formData.append('credit_name', creditName.trim());
                }

                chunk.forEach(({ blob, index }) => {
                    formData.append('sprites[]', blob, `${prefix}_${String(index).padStart(3, '0')}.png`);
                });

                this.poolStatusTarget.textContent = `Uploading batch ${Math.floor(i / chunkSize) + 1}/${Math.ceil(blobs.length / chunkSize)} (${Math.min(i + chunkSize, total)}/${total})...`;

                const response = await fetch('/api/sprite-pool', {
                    method: 'POST',
                    body: formData,
                });

                if (!response.ok) {
                    const err = await response.json();
                    this.poolStatusTarget.textContent = err.error || 'Upload failed';
                    this.poolStatusTarget.className = 'pool-status pool-status--error';
                    return;
                }

                const result = await response.json();
                totalAdded += result.added;
            }

            const scope = shared ? 'shared pool' : 'your personal pool (24h)';
            this.poolStatusTarget.textContent = `${totalAdded} sprites added to ${scope} under ${license.toUpperCase()}.`;
            this.poolStatusTarget.className = 'pool-status pool-status--success';
        } catch (e) {
            this.poolStatusTarget.textContent = 'Network error. Please try again.';
            this.poolStatusTarget.className = 'pool-status pool-status--error';
        }
    }

    drawCheckerboard(ctx, w, h, s) {
        const size = 4 * s;
        for (let y = 0; y < h; y += size) {
            for (let x = 0; x < w; x += size) {
                ctx.fillStyle = ((x / size + y / size) % 2 === 0) ? '#2a2a3e' : '#1e1e30';
                ctx.fillRect(x, y, size, size);
            }
        }
    }

    setScale(event) {
        this.scale = parseInt(event.currentTarget.dataset.scale, 10);
        this.element.querySelectorAll('.scale-btn').forEach(b => {
            b.classList.toggle('btn-primary', parseInt(b.dataset.scale, 10) === this.scale);
            b.classList.toggle('btn-ghost', parseInt(b.dataset.scale, 10) !== this.scale);
        });
        this.redraw();
    }

    val(targetName) {
        return parseInt(this[targetName + 'Target'].value, 10) || 0;
    }
}
