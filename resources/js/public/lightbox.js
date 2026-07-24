/**
 * Alpine.js Lightbox Component
 *
 * Provides a fullscreen image overlay with keyboard and touch navigation.
 * Used in the tourism/gallery section for immersive image viewing.
 *
 * Usage:
 *   <div x-data="lightbox">
 *     <template x-for="(image, index) in images" :key="index">
 *       <img :src="image.src" @click="open(index)" />
 *     </template>
 *   </div>
 *
 * Feature: public-website-redesign
 * Requirements: 8.4
 */
export default function lightbox() {
    return {
        isOpen: false,
        currentIndex: 0,
        images: [],
        touchStartX: 0,
        touchEndX: 0,
        swipeThreshold: 50,

        init() {
            this._handleKeydown = this.handleKeydown.bind(this);
        },

        /**
         * Open the lightbox at the given image index.
         * @param {number} index
         */
        open(index) {
            this.currentIndex = index;
            this.isOpen = true;
            document.body.style.overflow = 'hidden';
            document.addEventListener('keydown', this._handleKeydown);
            this.preloadAdjacent();
        },

        /**
         * Close the lightbox and restore page scroll.
         */
        close() {
            this.isOpen = false;
            document.body.style.overflow = '';
            document.removeEventListener('keydown', this._handleKeydown);
        },

        /**
         * Navigate to the next image, wrapping around at the end.
         */
        next() {
            if (this.images.length === 0) return;
            this.currentIndex = (this.currentIndex + 1) % this.images.length;
            this.preloadAdjacent();
        },

        /**
         * Navigate to the previous image, wrapping around at the start.
         */
        prev() {
            if (this.images.length === 0) return;
            this.currentIndex = (this.currentIndex - 1 + this.images.length) % this.images.length;
            this.preloadAdjacent();
        },

        /**
         * Get the current image object.
         * @returns {object|null}
         */
        get currentImage() {
            if (this.images.length === 0) return null;
            return this.images[this.currentIndex];
        },

        /**
         * Handle keyboard events for navigation.
         * @param {KeyboardEvent} event
         */
        handleKeydown(event) {
            if (!this.isOpen) return;

            switch (event.key) {
                case 'Escape':
                    this.close();
                    break;
                case 'ArrowRight':
                    this.next();
                    break;
                case 'ArrowLeft':
                    this.prev();
                    break;
            }
        },

        /**
         * Record touch start position for swipe detection.
         * @param {TouchEvent} event
         */
        handleTouchStart(event) {
            this.touchStartX = event.changedTouches[0].screenX;
        },

        /**
         * Record touch end position and determine swipe direction.
         * @param {TouchEvent} event
         */
        handleTouchEnd(event) {
            this.touchEndX = event.changedTouches[0].screenX;
            this.handleSwipe();
        },

        /**
         * Evaluate swipe gesture and navigate accordingly.
         */
        handleSwipe() {
            const diff = this.touchStartX - this.touchEndX;

            if (Math.abs(diff) < this.swipeThreshold) return;

            if (diff > 0) {
                // Swiped left → next image
                this.next();
            } else {
                // Swiped right → previous image
                this.prev();
            }
        },

        /**
         * Preload adjacent images (previous and next) for smooth transitions.
         */
        preloadAdjacent() {
            if (this.images.length <= 1) return;

            const nextIndex = (this.currentIndex + 1) % this.images.length;
            const prevIndex = (this.currentIndex - 1 + this.images.length) % this.images.length;

            this._preloadImage(this.images[nextIndex]);
            this._preloadImage(this.images[prevIndex]);
        },

        /**
         * Create an Image object to trigger browser preloading.
         * @param {object} image
         */
        _preloadImage(image) {
            if (!image || !image.src) return;
            const img = new Image();
            img.src = image.src;
        },

        /**
         * Set the images array for the lightbox.
         * Each image should have at minimum a `src` property.
         * Optional: `title`, `description`.
         *
         * @param {Array<{src: string, title?: string, description?: string}>} images
         */
        setImages(images) {
            this.images = images || [];
        },
    };
}
