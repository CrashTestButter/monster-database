import { Controller } from '@hotwired/stimulus';

/**
 * Sprite sheet animation preview.
 *
 * Usage:
 *   <div data-controller="sprite-preview"
 *        data-sprite-preview-src-value="/api/monsters/1/sprite/sheet"
 *        data-sprite-preview-meta-value='{"frameWidth":64,...,"animations":{"idle":{...}}}'>
 *     <canvas data-sprite-preview-target="canvas"></canvas>
 *     <div data-sprite-preview-target="buttons"></div>
 *   </div>
 */
export default class extends Controller {
    static targets = ['canvas', 'buttons'];
    static values = {
        src: String,
        meta: { type: Object, default: {} },
    };

    connect() {
        this.image = null;
        this.currentAnim = null;
        this.frame = 0;
        this.timer = 0;
        this.lastTime = 0;
        this.rafId = null;
        this.playing = false;

        if (!this.srcValue) return;

        this.image = new Image();
        this.image.crossOrigin = 'anonymous';
        this.image.onload = () => this.onImageLoaded();
        this.image.src = this.srcValue;
    }

    disconnect() {
        if (this.rafId) cancelAnimationFrame(this.rafId);
    }

    onImageLoaded() {
        const meta = this.metaValue;
        const canvas = this.canvasTarget;
        const scale = 3;

        const fw = meta.frameWidth || this.image.width;
        const fh = meta.frameHeight || this.image.height;
        canvas.width = fw * scale;
        canvas.height = fh * scale;

        this.ctx = canvas.getContext('2d');
        this.ctx.imageSmoothingEnabled = false;
        this.scale = scale;

        this.buildButtons();

        // Start with idle or first animation or full sheet
        const anims = meta.animations || {};
        const names = Object.keys(anims);
        if (names.includes('idle')) {
            this.play('idle');
        } else if (names.length > 0) {
            this.play(names[0]);
        } else {
            // No named animations - play all frames as a single loop
            this.playAll();
        }
    }

    buildButtons() {
        if (!this.hasButtonsTarget) return;
        const anims = this.metaValue.animations || {};
        const names = Object.keys(anims);
        if (names.length === 0) return;

        this.buttonsTarget.innerHTML = '';
        names.forEach(name => {
            const btn = document.createElement('button');
            btn.textContent = name;
            btn.className = 'btn btn-sm btn-ghost';
            btn.dataset.action = 'click->sprite-preview#switchAnim';
            btn.dataset.anim = name;
            this.buttonsTarget.appendChild(btn);
        });
    }

    switchAnim(event) {
        const name = event.currentTarget.dataset.anim;
        this.buttonsTarget.querySelectorAll('button').forEach(b => {
            b.classList.toggle('btn-ghost', b.dataset.anim !== name);
            b.classList.toggle('btn-primary', b.dataset.anim === name);
        });
        this.play(name);
    }

    play(animName) {
        const meta = this.metaValue;
        const anim = (meta.animations || {})[animName];
        if (!anim) return;

        this.currentAnim = {
            name: animName,
            row: anim.row ?? 0,
            frames: anim.frames ?? (meta.columns || 1),
            loop: anim.loop !== false,
            speed: anim.speed ?? meta.animationSpeed ?? 200,
        };
        this.frame = 0;
        this.timer = 0;
        this.startLoop();
    }

    playAll() {
        const meta = this.metaValue;
        const cols = meta.columns || 1;
        const rows = meta.rows || 1;
        this.currentAnim = {
            name: '_all',
            row: 0,
            frames: cols,
            totalRows: rows,
            loop: true,
            speed: meta.animationSpeed ?? 200,
        };
        this.frame = 0;
        this.timer = 0;
        this.startLoop();
    }

    startLoop() {
        if (this.rafId) cancelAnimationFrame(this.rafId);
        this.lastTime = performance.now();
        this.playing = true;
        this.tick(this.lastTime);
    }

    tick(now) {
        if (!this.playing) return;

        const dt = now - this.lastTime;
        this.lastTime = now;
        this.timer += dt;

        const anim = this.currentAnim;
        if (!anim) return;

        if (this.timer >= anim.speed) {
            this.timer -= anim.speed;
            this.frame++;

            if (this.frame >= anim.frames) {
                if (anim.loop) {
                    this.frame = 0;
                } else {
                    this.frame = anim.frames - 1;
                    this.drawFrame();
                    return; // stop
                }
            }
        }

        this.drawFrame();
        this.rafId = requestAnimationFrame(t => this.tick(t));
    }

    drawFrame() {
        const meta = this.metaValue;
        const fw = meta.frameWidth || this.image.width;
        const fh = meta.frameHeight || this.image.height;
        const anim = this.currentAnim;

        const sx = this.frame * fw;
        const sy = anim.row * fh;

        this.ctx.clearRect(0, 0, this.canvasTarget.width, this.canvasTarget.height);
        this.ctx.drawImage(
            this.image,
            sx, sy, fw, fh,
            0, 0, fw * this.scale, fh * this.scale
        );
    }
}
