/**
 * Alpine.js Map Controller Component
 *
 * Initializes a LeafletJS map with CartoDB Positron tiles, loads markers from
 * the /api/map-markers endpoint, handles category filtering via Livewire
 * events, and renders modern styled popups with marker info.
 *
 * Usage:
 *   <div x-data="mapController"
 *        data-lat="-1.5"
 *        data-lng="117.0"
 *        data-zoom="13">
 *     <div x-ref="mapContainer" style="height: 600px;"></div>
 *   </div>
 *
 * Props (via data attributes):
 *   - data-lat: Initial map center latitude (required)
 *   - data-lng: Initial map center longitude (required)
 *   - data-zoom: Initial zoom level (default: 13)
 *
 * Listens for:
 *   - 'category-changed' Livewire event to filter markers by category
 */
export default function (Alpine) {
    Alpine.data('mapController', function () {
        return {
            map: null,
            markersLayer: null,
            markers: [],
            activeCategory: '',
            loading: false,
            error: false,

            /**
             * Category configuration for icons and colors.
             */
            categoryConfig: {
                rt_rw: { label: 'RT/RW', icon: 'groups', color: '#6366f1' },
                sekolah: { label: 'Sekolah', icon: 'school', color: '#f59e0b' },
                fasilitas: { label: 'Fasilitas', icon: 'apartment', color: '#3b82f6' },
                wisata: { label: 'Wisata', icon: 'park', color: '#10b981' },
                umkm: { label: 'UMKM', icon: 'storefront', color: '#ec4899' },
                laporan: { label: 'Laporan', icon: 'report', color: '#ef4444' },
            },

            get lat() {
                return parseFloat(this.$el.dataset.lat) || -1.5;
            },

            get lng() {
                return parseFloat(this.$el.dataset.lng) || 117.0;
            },

            get zoom() {
                return parseInt(this.$el.dataset.zoom, 10) || 13;
            },

            init() {
                this.$nextTick(() => {
                    this.initMap();
                    this.loadMarkers();
                });

                // Listen for Livewire category-changed event
                this.$wire?.$on('category-changed', (data) => {
                    const category = Array.isArray(data) ? data[0]?.category || '' : data?.category || '';
                    this.activeCategory = category;
                    this.loadMarkers(category);
                });

                // Also listen via global Livewire event bus for cross-component usage
                if (typeof Livewire !== 'undefined') {
                    Livewire.on('category-changed', (data) => {
                        const category = Array.isArray(data) ? data[0]?.category || '' : data?.category || '';
                        this.activeCategory = category;
                        this.loadMarkers(category);
                    });
                }
            },

            initMap() {
                if (typeof L === 'undefined') {
                    this.error = true;
                    return;
                }

                const container = this.$refs.mapContainer;
                if (!container) {
                    this.error = true;
                    return;
                }

                // Clean up existing map instance if present
                if (this.map) {
                    this.map.remove();
                    this.map = null;
                }

                this.map = L.map(container, {
                    zoomControl: true,
                    scrollWheelZoom: true,
                }).setView([this.lat, this.lng], this.zoom);

                // CartoDB Positron tile layer (clean, modern light theme)
                L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>',
                    subdomains: 'abcd',
                    maxZoom: 20,
                }).addTo(this.map);

                this.markersLayer = L.layerGroup().addTo(this.map);
                this.error = false;
            },

            async loadMarkers(category) {
                if (!this.map) return;

                this.loading = true;
                this.error = false;

                let url = '/api/map-markers';
                const cat = category !== undefined ? category : this.activeCategory;
                if (cat && cat !== '') {
                    url += '?category=' + encodeURIComponent(cat);
                }

                try {
                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Failed to load markers');
                    }

                    const data = await response.json();
                    this.markers = data.markers || [];
                    this.renderMarkers();

                    // Fit bounds if markers are available
                    if (data.bounds && this.markers.length > 0) {
                        this.map.fitBounds(
                            [
                                [data.bounds.min_lat, data.bounds.min_lng],
                                [data.bounds.max_lat, data.bounds.max_lng],
                            ],
                            { padding: [50, 50], maxZoom: 16 }
                        );
                    }
                } catch (err) {
                    console.error('Map markers load error:', err);
                    this.error = true;
                    this.markers = [];
                } finally {
                    this.loading = false;
                }
            },

            renderMarkers() {
                if (!this.markersLayer) return;

                this.markersLayer.clearLayers();

                this.markers.forEach((marker) => {
                    const icon = this.createMarkerIcon(marker.category);
                    const popup = this.createPopupContent(marker);

                    L.marker([marker.latitude, marker.longitude], { icon })
                        .bindPopup(popup, {
                            maxWidth: 300,
                            className: 'map-popup-modern',
                        })
                        .addTo(this.markersLayer);
                });
            },

            createMarkerIcon(category) {
                const config = this.categoryConfig[category] || { color: '#6b7280', icon: 'place' };

                return L.divIcon({
                    className: 'custom-marker',
                    html: `<div style="background-color: ${config.color}; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.2); border: 3px solid white; transition: transform 0.2s ease;">
                        <span class="material-symbols-outlined" style="color: white; font-size: 18px;">${config.icon}</span>
                    </div>`,
                    iconSize: [36, 36],
                    iconAnchor: [18, 18],
                    popupAnchor: [0, -20],
                });
            },

            createPopupContent(marker) {
                const config = this.categoryConfig[marker.category] || {
                    label: marker.category || 'Lainnya',
                    icon: 'place',
                    color: '#6b7280',
                };

                const name = this.escapeHtml(marker.name);
                const description = marker.description ? this.escapeHtml(marker.description) : '';
                const directionsUrl = `https://www.google.com/maps/dir/?api=1&destination=${marker.latitude},${marker.longitude}`;

                return `<div style="padding: 12px; min-width: 220px; font-family: 'Inter', sans-serif;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                        <div style="background-color: ${config.color}; width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <span class="material-symbols-outlined" style="color: white; font-size: 18px;">${config.icon}</span>
                        </div>
                        <strong style="font-size: 14px; color: #111827; line-height: 1.3;">${name}</strong>
                    </div>
                    ${description ? `<p style="font-size: 13px; color: #4b5563; margin: 0 0 10px 0; line-height: 1.5;">${description}</p>` : ''}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 10px; border-top: 1px solid #f3f4f6;">
                        <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 12px; color: ${config.color}; font-weight: 600; background-color: ${config.color}15; padding: 3px 8px; border-radius: 6px;">
                            <span class="material-symbols-outlined" style="font-size: 14px;">${config.icon}</span>
                            ${config.label}
                        </span>
                        <a href="${directionsUrl}" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 4px; font-size: 12px; color: #3b82f6; font-weight: 500; text-decoration: none;">
                            <span class="material-symbols-outlined" style="font-size: 14px;">directions</span>
                            Arah
                        </a>
                    </div>
                </div>`;
            },

            escapeHtml(text) {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            },

            retry() {
                this.error = false;
                if (!this.map) {
                    this.initMap();
                }
                this.loadMarkers();
            },

            destroy() {
                if (this.map) {
                    this.map.remove();
                    this.map = null;
                }
            },
        };
    });
}
