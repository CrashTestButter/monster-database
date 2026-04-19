import { Controller } from '@hotwired/stimulus';

/**
 * Dynamic animation definition editor for sprite sheet forms.
 *
 * Usage:
 *   <div data-controller="animation-editor"
 *        data-animation-editor-animations-value='{"idle":{"row":0,"frames":3,"loop":true}}'>
 *     <div data-animation-editor-target="list"></div>
 *     <button data-action="animation-editor#add">+ Add Animation</button>
 *     <input type="hidden" data-animation-editor-target="output" name="sprite_animations">
 *   </div>
 */
export default class extends Controller {
    static targets = ['list', 'output'];
    static values = {
        animations: String,
    };

    connect() {
        let parsed = {};
        try {
            const val = JSON.parse(this.animationsValue || '{}');
            if (val && typeof val === 'object' && !Array.isArray(val)) {
                parsed = val;
            }
        } catch (e) {}
        this.animations = parsed;
        this.render();
    }

    add() {
        const suggestions = ['idle', 'attack', 'damage', 'death', 'cast', 'walk', 'appear'];
        const used = Object.keys(this.animations);
        const next = suggestions.find(s => !used.includes(s)) || 'animation_' + (used.length + 1);

        this.animations[next] = { row: used.length, frames: 3, loop: next === 'idle' || next === 'walk' };
        this.render();
    }

    remove(event) {
        const name = event.currentTarget.dataset.name;
        delete this.animations[name];
        this.render();
    }

    update(event) {
        const name = event.currentTarget.dataset.name;
        const field = event.currentTarget.dataset.field;
        let value = event.currentTarget.value;

        if (!this.animations[name]) return;

        if (field === 'loop') {
            value = event.currentTarget.checked;
        } else if (field === 'name') {
            // Rename the animation
            const oldData = this.animations[name];
            delete this.animations[name];
            this.animations[value] = oldData;
            this.render();
            return;
        } else {
            value = parseInt(value, 10) || 0;
        }

        this.animations[name][field] = value;
        this.sync();
    }

    render() {
        const entries = Object.entries(this.animations);

        this.listTarget.innerHTML = entries.map(([name, anim]) => `
            <div class="anim-row">
                <input type="text" value="${this.esc(name)}" data-name="${this.esc(name)}" data-field="name"
                       data-action="change->animation-editor#update"
                       placeholder="Name" class="anim-input anim-input--name">
                <label>Row
                    <input type="number" value="${anim.row ?? 0}" min="0" max="15"
                           data-name="${this.esc(name)}" data-field="row"
                           data-action="input->animation-editor#update"
                           class="anim-input anim-input--sm">
                </label>
                <label>Frames
                    <input type="number" value="${anim.frames ?? 3}" min="1" max="16"
                           data-name="${this.esc(name)}" data-field="frames"
                           data-action="input->animation-editor#update"
                           class="anim-input anim-input--sm">
                </label>
                <label>Speed (ms)
                    <input type="number" value="${anim.speed ?? ''}" min="50" max="2000" step="10"
                           data-name="${this.esc(name)}" data-field="speed"
                           data-action="input->animation-editor#update"
                           placeholder="default" class="anim-input anim-input--md">
                </label>
                <label class="anim-check">
                    <input type="checkbox" ${anim.loop ? 'checked' : ''}
                           data-name="${this.esc(name)}" data-field="loop"
                           data-action="change->animation-editor#update"> Loop
                </label>
                <button type="button" class="btn btn-danger btn-sm"
                        data-name="${this.esc(name)}"
                        data-action="animation-editor#remove">Remove</button>
            </div>
        `).join('');

        this.sync();
    }

    sync() {
        if (this.hasOutputTarget) {
            // Clean: remove empty speed overrides
            const clean = {};
            for (const [name, anim] of Object.entries(this.animations)) {
                clean[name] = { row: anim.row, frames: anim.frames, loop: !!anim.loop };
                if (anim.speed && anim.speed > 0) {
                    clean[name].speed = anim.speed;
                }
            }
            this.outputTarget.value = JSON.stringify(clean);
        }
    }

    esc(s) {
        return s.replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }
}
