<div class="w-full" x-data="mapSelector()">

    <div class="mb-4">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-lg font-semibold text-gray-900">Teken je Perceel op de Kaart</h3>
            <div class="flex gap-2">
                <button type="button" id="start-drawing-btn"
                    class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                    🗺️ Start Tekenen
                </button>
                <button type="button" id="clear-drawing-btn"
                    class="px-3 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                    🗑️ Wissen
                </button>
            </div>
        </div>

        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-sm text-blue-800">
            <strong>Instructies:</strong>
            <ol class="list-decimal list-inside mt-1 space-y-1">
                <li>Klik op "Start Tekenen" om te beginnen</li>
                <li>Klik op de kaart om hoekpunten van je perceel te markeren</li>
                <li>Dubbelklik of klik op het eerste punt om het perceel af te sluiten</li>
                <li>De oppervlakte wordt automatisch berekend</li>
            </ol>
        </div>
    </div>

    <!-- Map Container -->
    <div id="selector-map"
        class="w-full h-96 rounded-lg border border-gray-300 shadow-lg bg-gray-100 flex items-center justify-center">
        <div class="text-center text-gray-500">
            <div class="text-4xl mb-2">🗺️</div>
            <div>Kaart wordt geladen...</div>
        </div>
    </div>

    <!-- Area Display -->
    <div id="area-display" class="mt-4 p-4 bg-green-50 border border-green-200 rounded-lg hidden">
        <div class="flex items-center justify-between">
            <div>
                <h4 class="font-semibold text-green-800">Berekende Oppervlakte</h4>
                <p class="text-green-700">
                    <span id="calculated-area">0</span> hectare
                    (<span id="calculated-area-m2">0</span> m²)
                </p>
            </div>
            <div class="text-2xl">🌾</div>
        </div>
    </div>

    <!-- Error Display -->
    <div id="error-display" class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg hidden">
        <div class="flex items-center">
            <div class="text-red-500 text-xl mr-2">⚠️</div>
            <div>
                <h4 class="font-semibold text-red-800">Fout bij laden van kaart</h4>
                <p class="text-red-700 text-sm" id="error-message"></p>
            </div>
        </div>
    </div>
</div>

<script>
    function mapSelector() {
        return {
            existingPolygonData: null,

            init() {
                this.getExistingData();
                console.log('🗺️ Map selector Alpine component initialized with data:', this.existingPolygonData);
            },

            getExistingData() {
                // Try to get data from the current record if we're editing
                @if (isset($getRecord) && $getRecord())
                    const record = @json($getRecord());
                    if (record && record.polygon_coordinates) {
                        this.existingPolygonData = {
                            coordinates: record.polygon_coordinates,
                            latitude: record.latitude,
                            longitude: record.longitude,
                            size: record.size_hectares
                        };
                        console.log('📊 Found existing data from record:', this.existingPolygonData);
                        return;
                    }
                @endif

                // Fallback: try to get from form fields
                const coordField = document.querySelector(
                    '[wire\\:model*="polygon_coordinates"], input[name="polygon_coordinates"]');
                const latField = document.querySelector('[wire\\:model*="latitude"], input[name="latitude"]');
                const lngField = document.querySelector('[wire\\:model*="longitude"], input[name="longitude"]');
                const sizeField = document.querySelector(
                    '[wire\\:model*="size_hectares"], input[name="size_hectares"]');

                if (coordField && coordField.value && coordField.value !== '[]' && coordField.value !== '') {
                    try {
                        const coords = typeof coordField.value === 'string' ? JSON.parse(coordField.value) : coordField
                            .value;

                        this.existingPolygonData = {
                            coordinates: coords,
                            latitude: latField ? parseFloat(latField.value) : null,
                            longitude: lngField ? parseFloat(lngField.value) : null,
                            size: sizeField ? parseFloat(sizeField.value) : null
                        };
                        console.log('📋 Found existing data from form fields:', this.existingPolygonData);
                    } catch (e) {
                        console.error('❌ Error parsing existing coordinates:', e);
                        this.existingPolygonData = null;
                    }
                }
            }
        };
    }

    window.mapInitializers.push(function() {
        console.log("🚀 Initializing selector map...");
        document.getElementById('selector-maps-status').textContent = 'Loaded ✅';

        let selectorMap = null;
        let drawingManager = null;
        let currentPolygon = null;
        let isDrawing = false;

        try {
            const defaultCenter = {
                lat: 52.1326,
                lng: 5.2913
            };

            selectorMap = new google.maps.Map(document.getElementById("selector-map"), {
                zoom: 8,
                center: defaultCenter,
                mapTypeId: "hybrid",
                mapTypeControl: true,
                mapTypeControlOptions: {
                    style: google.maps.MapTypeControlStyle.HORIZONTAL_BAR,
                    position: google.maps.ControlPosition.TOP_CENTER,
                },
                zoomControl: true,
                zoomControlOptions: {
                    position: google.maps.ControlPosition.RIGHT_CENTER,
                },
                scaleControl: true,
                streetViewControl: false,
                fullscreenControl: true,
            });

            drawingManager = new google.maps.drawing.DrawingManager({
                drawingMode: null,
                drawingControl: false,
                polygonOptions: {
                    fillColor: "#22c55e",
                    fillOpacity: 0.3,
                    strokeColor: "#16a34a",
                    strokeWeight: 2,
                    editable: true,
                    draggable: false,
                },
            });

            drawingManager.setMap(selectorMap);

            // Event listeners
            drawingManager.addListener('polygoncomplete', handlePolygonComplete);
            document.getElementById('start-drawing-btn').addEventListener('click', startDrawing);
            document.getElementById('clear-drawing-btn').addEventListener('click', clearDrawing);

            // Try geolocation
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const userLocation = {
                            lat: position.coords.latitude,
                            lng: position.coords.longitude
                        };
                        selectorMap.setCenter(userLocation);
                        selectorMap.setZoom(15);
                        console.log('📍 User location found and centered');
                        loadExistingPolygon();
                    },
                    function(error) {
                        console.log('⚠️ Geolocation failed:', error.message);
                        loadExistingPolygon();
                    }
                );
            } else {
                console.log('⚠️ Geolocation not supported');
                loadExistingPolygon();
            }

            function startDrawing() {
                if (!drawingManager) return;
                isDrawing = true;
                drawingManager.setDrawingMode(google.maps.drawing.OverlayType.POLYGON);
                const btn = document.getElementById('start-drawing-btn');
                btn.textContent = '✏️ Aan het Tekenen...';
                btn.disabled = true;
            }

            function clearDrawing() {
                if (currentPolygon) {
                    currentPolygon.setMap(null);
                    currentPolygon = null;
                }
                isDrawing = false;
                if (drawingManager) {
                    drawingManager.setDrawingMode(null);
                }
                const btn = document.getElementById('start-drawing-btn');
                btn.textContent = '🗺️ Start Tekenen';
                btn.disabled = false;
                document.getElementById('area-display').classList.add('hidden');
                updateFormFields();
            }

            function handlePolygonComplete(polygon) {
                console.log('🎯 Polygon completed');
                if (currentPolygon) {
                    currentPolygon.setMap(null);
                }
                currentPolygon = polygon;
                isDrawing = false;
                if (drawingManager) {
                    drawingManager.setDrawingMode(null);
                }
                const btn = document.getElementById('start-drawing-btn');
                btn.textContent = '🗺️ Start Tekenen';
                btn.disabled = false;
                calculateArea();
                updateFormFields();
                google.maps.event.addListener(polygon.getPath(), 'set_at', function() {
                    calculateArea();
                    updateFormFields();
                });
                google.maps.event.addListener(polygon.getPath(), 'insert_at', function() {
                    calculateArea();
                    updateFormFields();
                });
            }

            function calculateArea() {
                if (!currentPolygon) return;
                const path = currentPolygon.getPath();
                const area = google.maps.geometry.spherical.computeArea(path);
                const hectares = Math.round((area / 10000) * 10000) / 10000;
                document.getElementById('calculated-area').textContent = hectares.toString();
                document.getElementById('calculated-area-m2').textContent = Math.round(area).toLocaleString();
                document.getElementById('area-display').classList.remove('hidden');
                console.log('📏 Area calculated:', hectares, 'ha');
            }

            function updateFormFields() {
                if (!currentPolygon) {
                    setFormValue('size_hectares', '');
                    setFormValue('latitude', '');
                    setFormValue('longitude', '');
                    setFormValue('polygon_coordinates', '');
                    return;
                }
                const bounds = new google.maps.LatLngBounds();
                const path = currentPolygon.getPath();
                path.forEach(function(latLng) {
                    bounds.extend(latLng);
                });
                const center = bounds.getCenter();
                const coordinates = [];
                path.forEach(function(latLng) {
                    coordinates.push({
                        lat: latLng.lat(),
                        lng: latLng.lng()
                    });
                });
                const area = google.maps.geometry.spherical.computeArea(path);
                const hectares = Math.round((area / 10000) * 10000) / 10000;
                setFormValue('size_hectares', hectares.toString());
                setFormValue('latitude', center.lat().toString());
                setFormValue('longitude', center.lng().toString());
                setFormValue('polygon_coordinates', JSON.stringify(coordinates));
                console.log('📝 Form fields updated');
            }

            function setFormValue(fieldName, value) {
                const selectors = [
                    `[wire\\:model*="${fieldName}"]`,
                    `input[name="${fieldName}"]`,
                    `#${fieldName}`,
                    `[data-field="${fieldName}"]`
                ];
                let field = null;
                for (const selector of selectors) {
                    field = document.querySelector(selector);
                    if (field) break;
                }
                if (field) {
                    field.value = value;
                    field.dispatchEvent(new Event('input', {
                        bubbles: true
                    }));
                    field.dispatchEvent(new Event('change', {
                        bubbles: true
                    }));
                    if (field.hasAttribute('x-model') || field.hasAttribute('wire:model')) {
                        field.dispatchEvent(new CustomEvent('input', {
                            bubbles: true
                        }));
                    }
                    console.log(`✅ Updated field ${fieldName}`);
                } else {
                    console.warn(`⚠️ Could not find field: ${fieldName}`);
                }
            }

            function loadExistingPolygon() {
                console.log('🔍 Loading existing polygon in selector...');
                const mapContainer = document.querySelector('[x-data*="mapSelector"]');
                let existingData = null;
                if (mapContainer && mapContainer._x_dataStack && mapContainer._x_dataStack[0]) {
                    const alpineData = mapContainer._x_dataStack[0];
                    if (alpineData.existingPolygonData) {
                        existingData = alpineData.existingPolygonData;
                        console.log('📊 Using data from Alpine component:', existingData);
                    }
                }
                if (!existingData) {
                    const coordField = document.querySelector(
                        '[wire\\:model*="polygon_coordinates"], input[name="polygon_coordinates"]');
                    if (coordField && coordField.value && coordField.value !== '[]' && coordField.value !==
                        '') {
                        try {
                            const coords = typeof coordField.value === 'string' ? JSON.parse(coordField.value) :
                                coordField.value;
                            existingData = {
                                coordinates: coords
                            };
                            console.log('📋 Using data from form field:', existingData);
                        } catch (e) {
                            console.error('❌ Error parsing coordinates from form field:', e);
                        }
                    }
                }
                if (existingData && existingData.coordinates && existingData.coordinates.length > 0) {
                    try {
                        const coordinates = existingData.coordinates;
                        const path = coordinates.map(coord => new google.maps.LatLng(coord.lat, coord.lng));
                        const polygon = new google.maps.Polygon({
                            paths: path,
                            fillColor: "#22c55e",
                            fillOpacity: 0.3,
                            strokeColor: "#16a34a",
                            strokeWeight: 2,
                            editable: true,
                            draggable: false,
                        });
                        polygon.setMap(selectorMap);
                        currentPolygon = polygon;
                        const bounds = new google.maps.LatLngBounds();
                        path.forEach(point => bounds.extend(point));
                        selectorMap.fitBounds(bounds);
                        calculateArea();
                        google.maps.event.addListener(polygon.getPath(), 'set_at', function() {
                            calculateArea();
                            updateFormFields();
                        });
                        google.maps.event.addListener(polygon.getPath(), 'insert_at', function() {
                            calculateArea();
                            updateFormFields();
                        });
                        console.log('✅ Successfully loaded existing polygon with', coordinates.length,
                            'points');
                    } catch (e) {
                        console.error('❌ Error creating polygon from existing data:', e);
                        showSelectorError('Fout bij laden van bestaande polygoon: ' + e.message);
                    }
                } else {
                    console.log('ℹ️ No existing polygon data found');
                }
            }

            function showSelectorError(message) {
                document.getElementById('error-message').textContent = message;
                document.getElementById('error-display').classList.remove('hidden');
                document.getElementById('selector-maps-status').textContent = 'Error ❌';
            }

            console.log('✅ Selector map initialized successfully');
        } catch (error) {
            console.error('❌ Error initializing selector map:', error);
            showSelectorError('Fout bij initialiseren van kaart: ' + error.message);
        }
    });
</script>

<style>
    #selector-map {
        font-family: inherit;
    }

    .gm-style-iw {
        font-family: inherit;
    }

    .gmnoprint .gm-bundled-control-on-bottom {
        display: none !important;
    }
</style>
