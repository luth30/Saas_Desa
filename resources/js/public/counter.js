/**
 * Alpine.js Counter Component
 *
 * Animates a number from 0 to a target value when the element enters the viewport.
 * Uses IntersectionObserver to trigger the animation only once.
 *
 * Usage:
 *   <span x-data="counter" data-target="1500" data-duration="2000" data-prefix="Rp " data-suffix="+">
 *     <span x-text="display"></span>
 *   </span>
 *
 * Props (via data attributes):
 *   - data-target: The target number to count up to (required)
 *   - data-duration: Animation duration in ms (default: 2000)
 *   - data-prefix: Text to prepend to the displayed value (default: '')
 *   - data-suffix: Text to append to the displayed value (default: '')
 */
export default function (Alpine) {
    Alpine.data('counter', function () {
        return {
            current: 0,
            display: '0',
            hasAnimated: false,
            observer: null,

            get targetValue() {
                return parseInt(this.$el.dataset.target, 10) || 0;
            },

            get duration() {
                return parseInt(this.$el.dataset.duration, 10) || 2000;
            },

            get prefix() {
                return this.$el.dataset.prefix || '';
            },

            get suffix() {
                return this.$el.dataset.suffix || '';
            },

            init() {
                this.display = this.prefix + '0' + this.suffix;

                this.observer = new IntersectionObserver(
                    (entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting && !this.hasAnimated) {
                                this.hasAnimated = true;
                                this.animate();
                                this.observer.disconnect();
                            }
                        });
                    },
                    { threshold: 0.1 }
                );

                this.observer.observe(this.$el);
            },

            animate() {
                const target = this.targetValue;
                const duration = this.duration;
                const startTime = performance.now();

                const step = (currentTime) => {
                    const elapsed = currentTime - startTime;
                    const progress = Math.min(elapsed / duration, 1);

                    // Ease-out cubic for smooth deceleration
                    const eased = 1 - Math.pow(1 - progress, 3);

                    this.current = Math.round(eased * target);
                    this.display =
                        this.prefix +
                        this.current.toLocaleString('id-ID') +
                        this.suffix;

                    if (progress < 1) {
                        requestAnimationFrame(step);
                    }
                };

                requestAnimationFrame(step);
            },

            destroy() {
                if (this.observer) {
                    this.observer.disconnect();
                }
            },
        };
    });
}
