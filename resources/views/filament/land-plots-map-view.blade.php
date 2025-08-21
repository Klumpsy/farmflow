{{-- resources/views/filament/land-plots-map-view.blade.php --}}

@push('styles')
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style>
        #parcel-map {
            height: 600px !important;
            width: 100% !important;
            z-index: 10 !important;
            position: relative !important;
            display: block !important;
            cursor: crosshair;
        }

        .leaflet-container {
            height: 600px !important;
            width: 100% !important;
            z-index: 10 !important;
            position: relative !important;
        }

        .leaflet-tile {
            filter: none !important;
            opacity: 1 !important;
        }

        .leaflet-control-container {
            z-index: 1000 !important;
        }

        #loading-overlay,
        #error-message {
            z-index: 2000 !important;
        }

        .animate-spin path {
            transform-origin: center;
        }

        .relative.bg-white {
            overflow: visible !important;
            position: relative !important;
            z-index: 5 !important;
            min-height: 600px !important;
        }

        #parcel-selector {
            max-height: 150px;
            overflow-y: auto;
        }
    </style>
@endpush

{{-- Map Container --}}
<div class="relative bg-white rounded-xl shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div id="parcel-map" class="w-full h-[600px] rounded-xl"
        style="height: 600px; width: 100%; position: relative; z-index: 10;"></div>

    {{-- Loading overlay --}}
    <div id="loading-overlay"
        class="absolute inset-0 bg-white/75 dark:bg-gray-900/75 flex items-center justify-center rounded-xl hidden">
        <div class="text-center">
            <svg class="animate-spin h-8 w-8 text-primary-600 mx-auto" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                </circle>
                <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                </path>
            </svg>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Loading parcel details...</p>
        </div>
    </div>

    {{-- Error message --}}
    <div id="error-message"
        class="absolute top-4 left-4 right-4 bg-red-50 border border-red-200 rounded-lg p-4 hidden dark:bg-red-900/50 dark:border-red-800">
        <p class="text-red-800 dark:text-red-200 text-sm"></p>
    </div>
</div>

{{-- Selected Parcel Details --}}
<div id="selected-parcel-info" class="mt-4 p-4 bg-gray-100 dark:bg-gray-800 rounded-xl hidden">
    <div class="flex items-center justify-between mb-3">
        <h3 class="font-semibold text-gray-900 dark:text-white">Selected Parcel Details</h3>
        <button onclick="window.parcelMapInstance?.clearSelection()"
            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    {{-- Parcel Selector for Multiple Parcels --}}
    <div id="parcel-selector-container" class="hidden mb-4">
        <label for="parcel-selector" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Select
            Parcel:</label>
        <select id="parcel-selector"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            <option value="">Select a parcel</option>
        </select>
    </div>

    <div class="text-sm text-gray-600 dark:text-gray-400 space-y-2">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <span class="font-medium text-gray-700 dark:text-gray-300">Perceel ID:</span>
                <span id="selected-id" class="ml-1 font-mono">-</span>
            </div>
            <div>
                <span class="font-medium text-gray-700 dark:text-gray-300">Type:</span>
                <span id="selected-type" class="ml-1">-</span>
            </div>
            <div>
                <span class="font-medium text-gray-700 dark:text-gray-300">Source:</span>
                <span id="selected-source" class="ml-1">-</span>
            </div>
            <div>
                <span class="font-medium text-gray-700 dark:text-gray-300">Province:</span>
                <span id="selected-province" class="ml-1">-</span>
            </div>
            <div>
                <span class="font-medium text-gray-700 dark:text-gray-300">Municipality:</span>
                <span id="selected-municipality" class="ml-1">-</span>
            </div>
            <div>
                <span class="font-medium text-gray-700 dark:text-gray-300">Area:</span>
                <span id="selected-area" class="ml-1">-</span>
            </div>
            <div>
                <span id="selected-coordinates-label"
                    class="font-medium text-gray-700 dark:text-gray-300">Coordinates:</span>
                <span id="selected-coordinates" class="ml-1 font-mono">-</span>
            </div>
            <div>
                <span class="font-medium text-gray-700 dark:text-gray-300">Geometry Type:</span>
                <span id="selected-geometry-type" class="ml-1">-</span>
            </div>
            <div>
                <span class="font-medium text-gray-700 dark:text-gray-300">Status:</span>
                <span
                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                    Selected
                </span>
            </div>
        </div>

        <div id="additional-props" class="hidden mt-4">
            <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Additional Properties:</h4>
            <div id="additional-props-content" class="grid grid-cols-1 md:grid-cols-2 gap-2"></div>
        </div>
    </div>

    <div class="mt-4 flex gap-2">
        <button onclick="window.parcelMapInstance?.addToBouwplan()"
            class="inline-flex items-center px-3 py-2 bg-primary-600 text-white text-sm font-medium rounded-lg hover:bg-primary-700 focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-colors">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            Add to Bouwplan
        </button>

        <button onclick="window.parcelMapInstance?.showDetailModal()"
            class="inline-flex items-center px-3 py-2 bg-gray-600 text-white text-sm font-medium rounded-lg hover:bg-gray-700 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            View Details
        </button>
    </div>
</div>

{{-- Parcel Details Modal --}}
<div id="parcel-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center p-4 hidden z-50">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-w-2xl w-full max-h-[80vh] overflow-hidden">
        <div class="flex items-center justify-between p-6 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Detailed Parcel Information</h2>
            <button onclick="window.parcelMapInstance?.closeModal()"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                    </path>
                </svg>
            </button>
        </div>

        <div class="p-6 overflow-y-auto max-h-[60vh]">
            <div id="modal-content" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-3">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Basic Information</h3>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Parcel ID:</span>
                                <span id="modal-id"
                                    class="text-sm text-gray-600 dark:text-gray-400 font-mono">-</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Type:</span>
                                <span id="modal-type" class="text-sm text-gray-600 dark:text-gray-400">-</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Source:</span>
                                <span id="modal-source" class="text-sm text-gray-600 dark:text-gray-400">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Location</h3>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Province:</span>
                                <span id="modal-province" class="text-sm text-gray-600 dark:text-gray-400">-</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Municipality:</span>
                                <span id="modal-municipality"
                                    class="text-sm text-gray-600 dark:text-gray-400">-</span>
                            </div>
                            <div class="flex justify-between">
                                <span id="modal-coordinates-label"
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300">Coordinates:</span>
                                <span id="modal-coordinates"
                                    class="text-sm text-gray-600 dark:text-gray-400 font-mono">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="modal-additional-props" class="hidden">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-3">Additional Properties</h3>
                    <div id="modal-props-content" class="grid grid-cols-1 md:grid-cols-2 gap-2"></div>
                </div>

                <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-3">Geometry</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700 dark:text-gray-300">Type:</span>
                            <span id="modal-geometry-type" class="text-gray-600 dark:text-gray-400">-</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700 dark:text-gray-300">Area:</span>
                            <span id="modal-area" class="text-gray-600 dark:text-gray-400">-</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700 dark:text-gray-300">Perimeter:</span>
                            <span id="modal-perimeter" class="text-gray-600 dark:text-gray-400">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="flex items-center justify-between p-6 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
            <button onclick="window.parcelMapInstance?.closeModal()"
                class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                Close
            </button>

            <button onclick="window.parcelMapInstance?.addToBouwplan()"
                class="px-6 py-2 bg-primary-600 text-white text-sm font-medium rounded-lg hover:bg-primary-700 focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-colors">
                <span class="flex items-center">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4">
                        </path>
                    </svg>
                    Add to Bouwplan
                </span>
            </button>
        </div>
    </div>
</div>

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/proj4js/2.9.2/proj4.min.js"
        integrity="sha512-/N6e7XU8pA2s0MCT5yafCh3QetMn/yp3bPEgPkwItz3o9Ipu0rE5QPLgQJ3Qqhymx6T3fO5uC3f5OlW2O95JScg=="
        crossorigin=""></script>

    <script>
        // Define projections for coordinate conversion
        if (typeof proj4 !== 'undefined') {
            console.log('Proj4 library loaded successfully');
            proj4.defs('EPSG:28992',
                '+proj=sterea +lat_0=52.15616055555555 +lon_0=5.38763888888889 +k=0.9999079 +x_0=155000 +y_0=463000 +ellps=bessel +towgs84=565.417,50.3319,465.552,-0.398957,0.343988,-1.8774,4.0725 +units=m +no_defs'
            );
        } else {
            console.warn('Proj4 library not loaded, falling back to WGS84 coordinates');
        }

        class ParcelMap {
            constructor() {
                this.map = null;
                this.tilesLayer = null;
                this.selectedParcel = null;
                this.clickedLocation = null;
                this.selectedMarker = null;
                this.isInitialized = false;
                this.availableParcels = [];
            }

            init() {
                console.log('Initializing parcel map...');
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', () => this.initializeMap());
                } else {
                    setTimeout(() => this.initializeMap(), 100);
                }
            }

            initializeMap() {
                if (this.isInitialized) {
                    console.log('Map already initialized, refreshing...');
                    if (this.map) this.map.invalidateSize();
                    return;
                }

                try {
                    if (typeof L === 'undefined') {
                        throw new Error('Leaflet library not loaded');
                    }

                    const mapContainer = document.getElementById('parcel-map');
                    if (!mapContainer) {
                        throw new Error('Map container not found');
                    }

                    console.log('Map container found, dimensions:', mapContainer.offsetWidth, 'x', mapContainer
                        .offsetHeight);

                    // Ensure container is clear and styled
                    mapContainer.innerHTML = '';
                    mapContainer.style.height = '600px';
                    mapContainer.style.width = '100%';
                    mapContainer.style.position = 'relative';
                    mapContainer.style.zIndex = '10';
                    mapContainer.style.display = 'block';

                    // Remove existing map if present
                    if (this.map) {
                        this.map.remove();
                        this.map = null;
                    }

                    // Initialize map
                    this.map = L.map('parcel-map', {
                        preferCanvas: true,
                        zoomControl: true,
                        attributionControl: true
                    }).setView([52.2, 5.3], 7);

                    // Add OpenStreetMap base layer
                    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                        maxZoom: 19
                    });
                    osmLayer.addTo(this.map);
                    osmLayer.on('load', () => console.log('OSM tiles loaded'));
                    osmLayer.on('error', (err) => console.error('OSM tile error:', err));

                    // Add PDOK parcel tiles
                    this.addParcelTiles();

                    // Setup click handler
                    this.setupClickHandler();

                    // Setup parcel selector
                    this.setupParcelSelector();

                    // Invalidate size after initialization
                    setTimeout(() => {
                        if (this.map && document.getElementById('parcel-map')) {
                            this.map.invalidateSize();
                            console.log('Map initialized successfully');
                            this.isInitialized = true;
                        }
                    }, 100);

                    // Monitor container visibility
                    this.monitorContainer();

                } catch (err) {
                    console.error('Error initializing map:', err);
                    this.showError(`Failed to initialize map: ${err.message}`);
                    this.isInitialized = false;
                }
            }

            monitorContainer() {
                const checkInterval = setInterval(() => {
                    const mapContainer = document.getElementById('parcel-map');
                    console.log('Container state:', {
                        exists: !!mapContainer,
                        visible: mapContainer?.offsetParent !== null,
                        display: mapContainer?.style.display,
                        width: mapContainer?.offsetWidth,
                        height: mapContainer?.offsetHeight
                    });
                    if (!mapContainer || mapContainer.offsetParent === null) {
                        console.warn('Map container missing or hidden, attempting reinitialization...');
                        this.isInitialized = false;
                        this.init();
                    } else if (mapContainer.style.display === 'none') {
                        console.warn('Map container hidden, restoring visibility...');
                        mapContainer.style.display = 'block';
                        if (this.map) this.map.invalidateSize();
                    }
                }, 1000);
                if (this.map) this.map.on('unload', () => clearInterval(checkInterval));
            }

            addParcelTiles() {
                try {
                    console.log('Adding parcel tiles...');
                    this.tilesLayer = L.tileLayer.wms('https://service.pdok.nl/rvo/referentiepercelen/wms/v1_0', {
                        layers: 'referentiepercelen',
                        format: 'image/png',
                        transparent: true,
                        opacity: 0.8,
                        attribution: '&copy; <a href="https://www.pdok.nl/">PDOK</a> - RVO Referentiepercelen',
                        maxZoom: 19
                    });

                    this.tilesLayer.addTo(this.map);
                    console.log('Parcel tiles added to map');

                    this.tilesLayer.on('load', () => {
                        console.log('Parcel tiles loaded successfully');
                        this.setLoading(false);
                    });
                    this.tilesLayer.on('error', (err) => {
                        console.error('Error loading parcel tiles:', err);
                        this.showError('Failed to load parcel tiles');
                        this.setLoading(false);
                    });

                } catch (err) {
                    console.error('Error adding parcel tiles:', err);
                    this.showError('Failed to load parcel tiles: ' + err.message);
                    this.setLoading(false);
                }
            }

            setupClickHandler() {
                if (this.map) {
                    this.map.off('click');
                    this.map.on('click', (e) => {
                        console.log('Map clicked at:', e.latlng);
                        this.clickedLocation = e.latlng;
                        this.fetchParcelAtLocation(e.latlng);
                    });
                    console.log('Click handler set up');
                } else {
                    console.warn('Map not initialized, cannot set up click handler');
                    this.showError('Map not ready for interaction');
                }
            }

            setupParcelSelector() {
                const selector = document.getElementById('parcel-selector');
                if (selector) {
                    selector.addEventListener('change', (e) => {
                        const index = parseInt(e.target.value, 10);
                        if (!isNaN(index) && this.availableParcels[index]) {
                            console.log('Selected parcel index:', index);
                            this.selectParcel(index);
                        }
                    });
                }
            }

            async fetchParcelAtLocation(latlng) {
                try {
                    console.log('Fetching parcel at:', latlng);
                    this.setLoading(true);

                    const buffer = 0.001; // ~100 meters
                    const bbox = [
                        latlng.lng - buffer,
                        latlng.lat - buffer,
                        latlng.lng + buffer,
                        latlng.lat + buffer
                    ].join(',');

                    const url =
                        `https://api.pdok.nl/rvo/referentiepercelen/ogc/v1/collections/referentiepercelen/items?f=json&limit=10&bbox=${bbox}`;
                    console.log('Fetching parcel details from PDOK API:', url);

                    const response = await fetch(url, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/geo+json'
                        }
                    });

                    console.log('Response status:', response.status);

                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                    }

                    const data = await response.json();
                    console.log('PDOK API response:', data);

                    if (!data.features || data.features.length === 0) {
                        this.showError('No parcel found at this location. Try clicking on a different area.');
                        return;
                    }

                    // Split MultiPolygons and collect all parcels
                    this.availableParcels = [];
                    data.features.forEach((feature, featureIndex) => {
                        if (feature.geometry.type === 'MultiPolygon') {
                            feature.geometry.coordinates.forEach((polygon, polyIndex) => {
                                const newFeature = {
                                    type: 'Feature',
                                    geometry: {
                                        type: 'Polygon',
                                        coordinates: polygon
                                    },
                                    properties: {
                                        ...feature.properties,
                                        identificatie: feature.properties?.identificatie ?
                                            `${feature.properties.identificatie}-part${polyIndex}` :
                                            `parcel-${featureIndex}-part${polyIndex}`,
                                        isPartOfMultiPolygon: true
                                    }
                                };
                                this.availableParcels.push(newFeature);
                            });
                        } else {
                            feature.properties = feature.properties || {};
                            feature.properties.identificatie = feature.properties.identificatie ||
                                `parcel-${featureIndex}`;
                            this.availableParcels.push(feature);
                        }
                    });

                    console.log('Available parcels:', this.availableParcels);

                    // Populate parcel selector
                    this.populateParcelSelector();

                    // Select the closest parcel by default
                    let selectedIndex = 0;
                    if (this.availableParcels.length > 1) {
                        let closestDistance = Infinity;
                        this.availableParcels.forEach((parcel, index) => {
                            const distance = this.calculateDistanceToParcel(latlng, parcel);
                            if (distance < closestDistance) {
                                closestDistance = distance;
                                selectedIndex = index;
                            }
                        });
                    }

                    this.selectParcel(selectedIndex);

                } catch (err) {
                    console.error('Error fetching parcel:', err);
                    this.showError('Failed to fetch parcel details: ' + err.message);
                } finally {
                    this.setLoading(false);
                }
            }

            populateParcelSelector() {
                const selector = document.getElementById('parcel-selector');
                const container = document.getElementById('parcel-selector-container');
                if (!selector || !container) return;

                selector.innerHTML = '<option value="">Select a parcel</option>';
                this.availableParcels.forEach((parcel, index) => {
                    const id = parcel.properties?.identificatie || `Parcel ${index + 1}`;
                    const option = document.createElement('option');
                    option.value = index;
                    option.textContent = id;
                    selector.appendChild(option);
                });

                container.classList.toggle('hidden', this.availableParcels.length <= 1);
            }

            selectParcel(index) {
                if (!this.availableParcels[index]) return;

                this.selectedParcel = this.availableParcels[index];
                console.log('Selected parcel:', this.selectedParcel);
                this.showParcelDetails(this.selectedParcel);
                this.highlightParcelOnMap(this.clickedLocation, this.selectedParcel);

                const selector = document.getElementById('parcel-selector');
                if (selector) selector.value = index;
            }

            toRDNew(lat, lng) {
                if (typeof proj4 === 'undefined') {
                    console.warn('Proj4 not available, returning WGS84 coordinates');
                    return {
                        coords: [lng, lat],
                        system: 'WGS84'
                    };
                }
                try {
                    const [x, y] = proj4('EPSG:4326', 'EPSG:28992', [lng, lat]);
                    console.log(
                        `Converted coordinates: [${lat}, ${lng}] (WGS84) to [${x.toFixed(2)}, ${y.toFixed(2)}] (RD New)`
                    );
                    return {
                        coords: [x, y],
                        system: 'RD New'
                    };
                } catch (err) {
                    console.error('Error converting coordinates to RD New:', err);
                    return {
                        coords: [lng, lat],
                        system: 'WGS84'
                    };
                }
            }

            calculateDistanceToParcel(clickPoint, feature) {
                if (feature.geometry && feature.geometry.coordinates) {
                    const centroid = this.calculateCentroid(feature.geometry);
                    if (centroid) {
                        const dx = clickPoint.lng - centroid[0];
                        const dy = clickPoint.lat - centroid[1];
                        return Math.sqrt(dx * dx + dy * dy);
                    }
                }
                return Infinity;
            }

            calculateCentroid(geometry) {
                try {
                    if (geometry.type === 'Point') {
                        return geometry.coordinates;
                    } else if (geometry.type === 'Polygon' && geometry.coordinates?.[0]) {
                        const coords = geometry.coordinates[0];
                        let x = 0,
                            y = 0,
                            count = 0;
                        for (const coord of coords) {
                            if (Array.isArray(coord) && coord.length >= 2) {
                                x += coord[0];
                                y += coord[1];
                                count++;
                            }
                        }
                        return count > 0 ? [x / count, y / count] : null;
                    } else if (geometry.type === 'MultiPolygon' && geometry.coordinates?.[0]?.[0]) {
                        const coords = geometry.coordinates[0][0];
                        let x = 0,
                            y = 0,
                            count = 0;
                        for (const coord of coords) {
                            if (Array.isArray(coord) && coord.length >= 2) {
                                x += coord[0];
                                y += coord[1];
                                count++;
                            }
                        }
                        return count > 0 ? [x / count, y / count] : null;
                    }
                    console.warn('Invalid geometry for centroid calculation:', geometry);
                    return null;
                } catch (err) {
                    console.error('Error calculating centroid:', err);
                    return null;
                }
            }

            showParcelDetails(parcel) {
                console.log('Showing parcel details:', parcel);

                this.selectedParcel = parcel;
                const props = parcel.properties || {};

                document.getElementById('selected-id').textContent = props.identificatie || parcel.id || 'Unknown';
                document.getElementById('selected-type').textContent = props.type || props.gewasgroep || 'Unknown';
                document.getElementById('selected-source').textContent = props.versiebron || 'PDOK';
                document.getElementById('selected-province').textContent = props.provincie || 'Unknown';
                document.getElementById('selected-municipality').textContent = props.gemeente || 'Unknown';

                // Coordinates
                if (this.clickedLocation) {
                    const coordData = this.toRDNew(this.clickedLocation.lat, this.clickedLocation.lng);
                    const label = document.getElementById('selected-coordinates-label');
                    label.textContent = `Coordinates (${coordData.system}):`;
                    document.getElementById('selected-coordinates').textContent =
                        coordData.system === 'RD New' ?
                        `${coordData.coords[0].toFixed(2)}, ${coordData.coords[1].toFixed(2)} m` :
                        `${coordData.coords[1].toFixed(6)}, ${coordData.coords[0].toFixed(6)}`;
                } else {
                    document.getElementById('selected-coordinates-label').textContent = 'Coordinates:';
                    document.getElementById('selected-coordinates').textContent = 'Unknown';
                }

                const geometry = parcel.geometry || {};
                document.getElementById('selected-geometry-type').textContent = geometry.type || 'Unknown';

                if (geometry.coordinates && geometry.type) {
                    try {
                        const area = this.calculateArea(geometry);
                        document.getElementById('selected-area').textContent = area ? `${area.toFixed(2)} ha` :
                            'Unknown';
                    } catch (e) {
                        console.error('Error calculating area:', e);
                        document.getElementById('selected-area').textContent = 'Unknown';
                    }
                } else if (props.oppervlakte) {
                    document.getElementById('selected-area').textContent = `${props.oppervlakte} ha`;
                } else {
                    document.getElementById('selected-area').textContent = 'Unknown';
                }

                this.fillAdditionalProperties(props);
                document.getElementById('selected-parcel-info').classList.remove('hidden');
            }

            fillAdditionalProperties(props) {
                const standardProps = ['identificatie', 'type', 'gewasgroep', 'versiebron', 'provincie', 'gemeente',
                    'oppervlakte'
                ];
                const additionalProps = {};

                for (const [key, value] of Object.entries(props)) {
                    if (!standardProps.includes(key) && value !== null && value !== undefined && value !== '') {
                        additionalProps[key] = value;
                    }
                }

                const container = document.getElementById('additional-props-content');
                const additionalDiv = document.getElementById('additional-props');

                if (Object.keys(additionalProps).length > 0) {
                    container.innerHTML = '';
                    for (const [key, value] of Object.entries(additionalProps)) {
                        const propDiv = document.createElement('div');
                        propDiv.className = 'flex justify-between py-1';
                        propDiv.innerHTML = `
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">${key}:</span>
                            <span class="text-sm text-gray-600 dark:text-gray-400">${value}</span>
                        `;
                        container.appendChild(propDiv);
                    }
                    additionalDiv.classList.remove('hidden');
                } else {
                    additionalDiv.classList.add('hidden');
                }
            }

            highlightParcelOnMap(latlng, parcel) {
                if (this.selectedMarker) {
                    this.map.removeLayer(this.selectedMarker);
                    this.selectedMarker = null;
                }

                if (!parcel || !parcel.geometry || !parcel.geometry.coordinates) {
                    console.warn('No valid geometry for parcel, falling back to marker');
                    this.selectedMarker = L.circle(latlng, {
                        color: '#dc2626',
                        fillColor: '#dc2626',
                        fillOpacity: 0.3,
                        radius: 50,
                        weight: 3
                    }).addTo(this.map);

                    this.selectedMarker.bindPopup(`
                        <div class="text-center">
                            <strong>Selected Parcel</strong><br>
                            <small>Lat: ${latlng.lat.toFixed(6)}<br>Lng: ${latlng.lng.toFixed(6)}</small>
                        </div>
                    `).openPopup();
                    return;
                }

                this.selectedMarker = L.geoJSON(parcel.geometry, {
                    style: {
                        color: '#2563eb',
                        weight: 4,
                        fillColor: '#3b82f6',
                        fillOpacity: 0.2
                    }
                }).addTo(this.map);

                const props = parcel.properties || {};
                const coordData = this.toRDNew(latlng.lat, latlng.lng);
                this.selectedMarker.bindPopup(`
                    <div class="text-center">
                        <strong>Parcel ${props.identificatie || parcel.id || 'Unknown'}</strong><br>
                        <small>${coordData.system}: ${coordData.system === 'RD New' 
                            ? `${coordData.coords[0].toFixed(2)}, ${coordData.coords[1].toFixed(2)} m`
                            : `${coordData.coords[1].toFixed(6)}, ${coordData.coords[0].toFixed(6)}`}</small>
                    </div>
                `).openPopup();

                const bounds = this.selectedMarker.getBounds();
                if (bounds.isValid()) {
                    this.map.fitBounds(bounds, {
                        padding: [50, 50],
                        maxZoom: 15
                    });
                }

                console.log('Parcel highlighted with GeoJSON geometry');
            }

            calculateArea(geometry) {
                if (geometry.type === 'Polygon' && geometry.coordinates && geometry.coordinates[0]) {
                    const coords = geometry.coordinates[0];
                    return this.polygonArea(coords) / 10000;
                } else if (geometry.type === 'MultiPolygon' && geometry.coordinates) {
                    let totalArea = 0;
                    for (const polygon of geometry.coordinates) {
                        if (polygon[0]) {
                            totalArea += this.polygonArea(polygon[0]);
                        }
                    }
                    return totalArea / 10000;
                }
                return null;
            }

            polygonArea(coords) {
                let area = 0;
                const n = coords.length;
                for (let i = 0; i < n - 1; i++) {
                    area += (coords[i][0] * coords[i + 1][1]) - (coords[i + 1][0] * coords[i][1]);
                }
                return Math.abs(area / 2) * 111000 * 111000;
            }

            showDetailModal() {
                if (!this.selectedParcel) {
                    this.showError('No parcel selected to display details');
                    return;
                }

                this.fillModalData(this.selectedParcel);
                document.getElementById('parcel-modal').classList.remove('hidden');
            }

            fillModalData(parcel) {
                const props = parcel.properties || {};

                document.getElementById('modal-id').textContent = props.identificatie || parcel.id || 'Unknown';
                document.getElementById('modal-type').textContent = props.type || props.gewasgroep || 'Unknown';
                document.getElementById('modal-source').textContent = props.versiebron || 'PDOK';
                document.getElementById('modal-province').textContent = props.provincie || 'Unknown';
                document.getElementById('modal-municipality').textContent = props.gemeente || 'Unknown';

                if (this.clickedLocation) {
                    const coordData = this.toRDNew(this.clickedLocation.lat, this.clickedLocation.lng);
                    const label = document.getElementById('modal-coordinates-label');
                    label.textContent = `Coordinates (${coordData.system}):`;
                    document.getElementById('modal-coordinates').textContent =
                        coordData.system === 'RD New' ?
                        `${coordData.coords[0].toFixed(2)}, ${coordData.coords[1].toFixed(2)} m` :
                        `${coordData.coords[1].toFixed(6)}, ${coordData.coords[0].toFixed(6)}`;
                } else {
                    document.getElementById('modal-coordinates-label').textContent = 'Coordinates:';
                    document.getElementById('modal-coordinates').textContent = 'Unknown';
                }

                const geometry = parcel.geometry || {};
                document.getElementById('modal-geometry-type').textContent = geometry.type || 'Unknown';

                if (geometry.coordinates && geometry.type) {
                    try {
                        const area = this.calculateArea(geometry);
                        document.getElementById('modal-area').textContent = area ? `${area.toFixed(2)} ha` : 'Unknown';
                    } catch (e) {
                        console.error('Error calculating area:', e);
                        document.getElementById('modal-area').textContent = 'Unknown';
                    }
                } else if (props.oppervlakte) {
                    document.getElementById('modal-area').textContent = `${props.oppervlakte} ha`;
                } else {
                    document.getElementById('modal-area').textContent = 'Unknown';
                }

                document.getElementById('modal-perimeter').textContent = 'Unknown';

                this.fillModalAdditionalProperties(props);
            }

            fillModalAdditionalProperties(props) {
                const standardProps = ['identificatie', 'type', 'gewasgroep', 'versiebron', 'provincie', 'gemeente',
                    'oppervlakte'
                ];
                const additionalProps = {};

                for (const [key, value] of Object.entries(props)) {
                    if (!standardProps.includes(key) && value !== null && value !== undefined && value !== '') {
                        additionalProps[key] = value;
                    }
                }

                const container = document.getElementById('modal-props-content');
                const additionalDiv = document.getElementById('modal-additional-props');

                if (Object.keys(additionalProps).length > 0) {
                    container.innerHTML = '';
                    for (const [key, value] of Object.entries(additionalProps)) {
                        const propDiv = document.createElement('div');
                        propDiv.className = 'flex justify-between py-1';
                        propDiv.innerHTML = `
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">${key}:</span>
                            <span class="text-sm text-gray-600 dark:text-gray-400">${value}</span>
                        `;
                        container.appendChild(propDiv);
                    }
                    additionalDiv.classList.remove('hidden');
                } else {
                    additionalDiv.classList.add('hidden');
                }
            }

            closeModal() {
                document.getElementById('parcel-modal').classList.add('hidden');
            }

            clearSelection() {
                if (this.selectedMarker) {
                    this.map.removeLayer(this.selectedMarker);
                    this.selectedMarker = null;
                }

                document.getElementById('selected-parcel-info').classList.add('hidden');
                document.getElementById('parcel-selector-container').classList.add('hidden');
                this.selectedParcel = null;
                this.clickedLocation = null;
                this.availableParcels = [];
            }

            addToBouwplan() {
                if (!this.selectedParcel) {
                    this.showError('No parcel selected');
                    return;
                }

                console.log('Adding parcel to bouwplan:', this.selectedParcel);
                alert(
                    `Parcel ${this.selectedParcel.properties?.identificatie || this.selectedParcel.id || 'Unknown'} added to bouwplan!`
                    );
                this.closeModal();
            }

            setLoading(loading) {
                const overlay = document.getElementById('loading-overlay');
                console.log('Set loading:', loading, 'Overlay:', overlay);
                if (overlay) {
                    if (loading) {
                        overlay.classList.remove('hidden');
                    } else {
                        overlay.classList.add('hidden');
                    }
                } else {
                    console.warn('Loading overlay element not found');
                }
            }

            showError(message) {
                const errorDiv = document.getElementById('error-message');
                const errorText = errorDiv?.querySelector('p');
                console.log('Showing error:', message, 'Error div:', errorDiv);
                if (errorDiv && errorText) {
                    errorText.textContent = message;
                    errorDiv.classList.remove('hidden');
                    setTimeout(() => {
                        errorDiv.classList.add('hidden');
                    }, 5000);
                } else {
                    console.warn('Error message element not found');
                    alert(message);
                }
            }

            destroy() {
                console.log('Destroying map instance...');
                if (this.selectedMarker) {
                    this.map.removeLayer(this.selectedMarker);
                    this.selectedMarker = null;
                }

                if (this.tilesLayer) {
                    this.map.removeLayer(this.tilesLayer);
                    this.tilesLayer = null;
                }

                if (this.map) {
                    this.map.off('click');
                    this.map.remove();
                    this.map = null;
                }

                this.isInitialized = false;
                this.availableParcels = [];
            }
        }

        function initializeMapInstance() {
            const mapContainer = document.getElementById('parcel-map');
            if (mapContainer && !window.parcelMapInstance) {
                console.log('Initializing map instance...');
                window.parcelMapInstance = new ParcelMap();
                window.parcelMapInstance.init();
            } else if (!mapContainer) {
                console.log('Map container not found, retrying in 500ms...');
                setTimeout(initializeMapInstance, 500);
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeMapInstance);
        } else {
            initializeMapInstance();
        }

        document.addEventListener('livewire:navigated', function() {
            console.log('Livewire navigated, reinitializing map...');
            if (window.parcelMapInstance) {
                window.parcelMapInstance.init();
            } else {
                initializeMapInstance();
            }
        });

        window.addEventListener('beforeunload', function() {
            if (window.parcelMapInstance) {
                window.parcelMapInstance.destroy();
                window.parcelMapInstance = null;
            }
        });
    </script>
@endpush
