/**
 * Alpine.js Chatbot Panel Module
 *
 * Manages the chatbot widget UI interactions:
 * - Open/close state with smooth slide-up/slide-down animations
 * - Typing indicator animation state
 * - Close on outside click or close button
 *
 * Requirements: 11.2, 11.6, 11.7
 */
export default function chatbotPanel() {
    return {
        open: false,
        isTyping: false,

        init() {
            // Listen for Livewire typing indicator events
            this.$watch('open', (value) => {
                if (!value) {
                    this.isTyping = false;
                }
            });

            // Listen for chatbot processing events from Livewire
            if (typeof Livewire !== 'undefined') {
                Livewire.on('chatbot-typing', () => {
                    this.isTyping = true;
                });

                Livewire.on('chatbot-response', () => {
                    this.isTyping = false;
                });
            }
        },

        /**
         * Toggle the chat panel open/closed
         */
        toggle() {
            this.open = !this.open;
        },

        /**
         * Open the chat panel with slide-up animation
         */
        openPanel() {
            this.open = true;
        },

        /**
         * Close the chat panel with slide-down animation
         */
        closePanel() {
            this.open = false;
        },

        /**
         * Handle outside click - close the panel
         * Used with @click.outside on the panel container
         */
        handleOutsideClick() {
            if (this.open) {
                this.closePanel();
            }
        },

        /**
         * Show the typing indicator (called before sending a message)
         */
        showTyping() {
            this.isTyping = true;
        },

        /**
         * Hide the typing indicator (called when response arrives)
         */
        hideTyping() {
            this.isTyping = false;
        },

        /**
         * Slide-up enter transition classes for the chat panel
         */
        panelTransition: {
            'x-transition:enter': 'transition ease-out duration-300',
            'x-transition:enter-start': 'opacity-0 translate-y-4 scale-95',
            'x-transition:enter-end': 'opacity-100 translate-y-0 scale-100',
            'x-transition:leave': 'transition ease-in duration-200',
            'x-transition:leave-start': 'opacity-100 translate-y-0 scale-100',
            'x-transition:leave-end': 'opacity-0 translate-y-4 scale-95',
        },
    };
}
