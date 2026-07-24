/**
 * Alpine.js Scroll Reveal Component
 *
 * Uses IntersectionObserver (threshold 0.1) to add the 'revealed' class
 * when the element enters the viewport, triggering CSS transitions
 * defined in app.css (.scroll-reveal / .scroll-reveal.revealed).
 *
 * Usage:
 *   <div class="scroll-reveal" x-data="scrollReveal" x-bind="trigger">
 *     Content here
 *   </div>
 *
 *   With delay for staggered animations:
 *   <div class="scroll-reveal" x-data="scrollReveal({ delay: 200 })" x-bind="trigger">
 *     Content here
 *   </div>
 */
export default function (Alpine) {
    Alpine.data('scrollReveal', (config = {}) => ({
        revealed: false,
        delay: config.delay ?? 0,
        observer: null,

        trigger: {
            ['x-init']() {
                this.observer = new IntersectionObserver(
                    (entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting && !this.revealed) {
                                if (this.delay > 0) {
                                    setTimeout(() => {
                                        this.reveal();
                                    }, this.delay);
                                } else {
                                    this.reveal();
                                }
                                this.observer.unobserve(entry.target);
                            }
                        });
                    },
                    { threshold: 0.1 }
                );

                this.observer.observe(this.$el);
            },
            ['x-bind:class']() {
                return { 'revealed': this.revealed };
            },
        },

        reveal() {
            this.revealed = true;
        },

        destroy() {
            if (this.observer) {
                this.observer.disconnect();
            }
        },
    }));
}
