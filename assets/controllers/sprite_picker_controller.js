import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['grid', 'empty', 'fileInput', 'preview', 'poolItemId'];
    static values = {
        spriteType: { type: String, default: 'battle' },
    };

    connect() {
        this.loadPool();
    }

    async loadPool() {
        try {
            const response = await fetch('/api/sprite-pool');
            if (!response.ok) return;

            const data = await response.json();
            const available = data.items.filter(i => !i.claimed);
            this.renderPool(available);
        } catch (e) {
            // Pool is optional - fail silently
        }
    }

    renderPool(items) {
        if (items.length === 0) {
            if (this.hasEmptyTarget) this.emptyTarget.classList.remove('hidden');
            return;
        }

        if (this.hasEmptyTarget) this.emptyTarget.classList.add('hidden');
        this.gridTarget.innerHTML = '';

        items.forEach(item => {
            const wrapper = document.createElement('div');
            wrapper.className = 'pool-pick-item';
            const credit = item.creditName ? ` by ${item.creditName}` : '';
            wrapper.title = `${item.originalName} (${item.width}x${item.height}, ${item.license.toUpperCase()}${credit})`;

            const img = document.createElement('img');
            img.src = item.imageUrl;
            img.className = 'pool-pick-img';

            const info = document.createElement('span');
            info.className = 'frame-label';
            info.textContent = item.license.toUpperCase();

            wrapper.appendChild(img);
            wrapper.appendChild(info);
            wrapper.addEventListener('click', () => this.pick(item, wrapper));

            this.gridTarget.appendChild(wrapper);
        });
    }

    async pick(item, element) {
        // Fetch the image as a blob and inject into the file input
        try {
            const response = await fetch(item.imageUrl);
            const blob = await response.blob();

            const file = new File([blob], item.originalName, { type: 'image/png' });
            const dt = new DataTransfer();
            dt.items.add(file);
            this.fileInputTarget.files = dt.files;

            // Trigger change event so the form knows
            this.fileInputTarget.dispatchEvent(new Event('change', { bubbles: true }));

            // Show preview
            if (this.hasPreviewTarget) {
                this.previewTarget.src = item.imageUrl;
                this.previewTarget.classList.remove('hidden');
            }

            // Store pool item ID so the server can copy credit info
            if (this.hasPoolItemIdTarget) {
                this.poolItemIdTarget.value = item.id;
            }

            // Highlight selected
            this.gridTarget.querySelectorAll('.pool-pick-item').forEach(el => {
                el.classList.remove('pool-pick-selected');
            });
            element.classList.add('pool-pick-selected');
        } catch (e) {
            // Ignore
        }
    }
}
