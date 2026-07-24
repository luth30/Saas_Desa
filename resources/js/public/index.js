/**
 * Public Website Alpine.js Components - Barrel File
 *
 * Imports all Alpine.js modules and registers them with Alpine.data()
 * before Alpine.start() via the 'alpine:init' event (Livewire 3 lifecycle).
 *
 * Feature: public-website-redesign
 * Requirements: 1.4
 */

import registerCounter from './counter.js';
import registerScrollReveal from './scroll-reveal.js';
import registerMapController from './map-controller.js';
import lightbox from './lightbox.js';
import chatbotPanel from './chatbot-panel.js';

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    // Registrar modules (they call Alpine.data() internally)
    registerCounter(Alpine);
    registerScrollReveal(Alpine);
    registerMapController(Alpine);

    // Plain component definitions (register externally)
    Alpine.data('lightbox', lightbox);
    Alpine.data('chatbotPanel', chatbotPanel);
});
