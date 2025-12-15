class UserGuide {
    constructor(steps, guideId) {
        this.steps = steps;
        this.guideId = guideId;
        this.currentStep = 0;
        this.highlightLayer = null;
        this.tooltip = null;
    }

    init() {
        if (localStorage.getItem(this.guideId)) {
            return;
        }

        this.createElements();
        setTimeout(() => {
            this.start();
        }, 1000);
    }

    createElements() {
        // Highlight Layer
        this.highlightLayer = document.createElement('div');
        this.highlightLayer.className = 'guide-highlight-layer';
        document.body.appendChild(this.highlightLayer);

        // Tooltip
        this.tooltip = document.createElement('div');
        this.tooltip.className = 'guide-tooltip';
        this.tooltip.innerHTML = `
            <h3 id="guide-title"></h3>
            <p id="guide-desc"></p>
            <div class="guide-controls">
                <div class="guide-dots" id="guide-dots"></div>
                <div class="guide-actions">
                    <button class="guide-btn guide-btn-skip" onclick="guide.end()">Skip</button>
                    <button class="guide-btn guide-btn-next" onclick="guide.next()" id="guide-next-btn">Next</button>
                </div>
            </div>
        `;
        document.body.appendChild(this.tooltip);
    }

    start() {
        this.showStep(0);
    }

    showStep(index) {
        if (index >= this.steps.length) {
            this.end();
            return;
        }

        this.currentStep = index;
        const step = this.steps[index];
        const target = document.querySelector(step.element);

        if (!target) {
            console.warn(`Guide element not found: ${step.element}`);
            this.next();
            return;
        }

        // Position Highlight Layer
        const rect = target.getBoundingClientRect();
        const scrollY = window.scrollY;
        const scrollX = window.scrollX;

        this.highlightLayer.style.width = `${rect.width + 10}px`;
        this.highlightLayer.style.height = `${rect.height + 10}px`;
        this.highlightLayer.style.top = `${rect.top + scrollY - 5}px`;
        this.highlightLayer.style.left = `${rect.left + scrollX - 5}px`;
        this.highlightLayer.style.display = 'block';

        // Update Tooltip Content
        document.getElementById('guide-title').innerHTML = step.title;
        document.getElementById('guide-desc').innerHTML = step.description;
        document.getElementById('guide-next-btn').innerText = index === this.steps.length - 1 ? 'Finish' : 'Next';

        // Update Dots
        const dotsContainer = document.getElementById('guide-dots');
        dotsContainer.innerHTML = '';
        this.steps.forEach((_, i) => {
            const dot = document.createElement('div');
            dot.className = `guide-dot ${i === index ? 'active' : ''}`;
            dotsContainer.appendChild(dot);
        });

        // Position Tooltip
        this.positionTooltip(target, step.position || 'bottom');

        this.tooltip.classList.add('active');
    }

    positionTooltip(target, position) {
        const rect = target.getBoundingClientRect();
        const tooltipRect = this.tooltip.getBoundingClientRect();
        const scrollY = window.scrollY;
        const scrollX = window.scrollX;

        let top, left;

        this.tooltip.classList.remove('top', 'bottom', 'left', 'right');
        this.tooltip.classList.add(position);

        switch (position) {
            case 'top':
                top = rect.top + scrollY - tooltipRect.height - 20;
                left = rect.left + scrollX + (rect.width / 2) - (tooltipRect.width / 2);
                break;
            case 'bottom':
                top = rect.bottom + scrollY + 20;
                left = rect.left + scrollX + (rect.width / 2) - (tooltipRect.width / 2);
                break;
            case 'left':
                top = rect.top + scrollY + (rect.height / 2) - (tooltipRect.height / 2);
                left = rect.left + scrollX - tooltipRect.width - 20;
                break;
            case 'right':
                top = rect.top + scrollY + (rect.height / 2) - (tooltipRect.height / 2);
                left = rect.right + scrollX + 20;
                break;
        }

        // Boundary checks
        if (left < 10) left = 10;
        if (left + tooltipRect.width > window.innerWidth - 10) left = window.innerWidth - tooltipRect.width - 10;

        this.tooltip.style.top = `${top}px`;
        this.tooltip.style.left = `${left}px`;

        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    next() {
        this.showStep(this.currentStep + 1);
    }

    end() {
        this.highlightLayer.remove();
        this.tooltip.classList.remove('active');
        localStorage.setItem(this.guideId, 'true');

        setTimeout(() => {
            this.tooltip.remove();
        }, 500);
    }
}
