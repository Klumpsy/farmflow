<div class="flex flex-col dark:bg-gray-900 rounded-xl overflow-hidden" style="height: 85vh;">

    {{-- Farm Overview - Compact header --}}
    <div id="farm-overview"
        class="bg-gradient-to-r from-gray-800 to-gray-700 text-gray-100 p-4 border-b border-gray-600 shadow-lg flex-shrink-0">
        <div class="max-w-full">
            <div class="flex items-center mb-3">
                <h1 class="text-xl font-bold">🌾 Bedrijfs Overzicht</h1>
            </div>
            {{-- Two sections side by side --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-gradient-to-br from-gray-700 to-gray-800 rounded-xl p-4 border border-gray-600 shadow-lg">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-gray-300 text-sm font-medium">Totale oppervlakte</p>
                        <span class="text-green-400">📏</span>
                    </div>
                    <p class="text-2xl font-bold text-green-400"><span id="total-ha">0</span> ha</p>
                </div>
                <div
                    class="bg-gradient-to-br from-gray-700 to-gray-800 rounded-xl p-4 border border-gray-600 shadow-lg">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-gray-300 text-sm font-medium">Gewassen verdeling</p>
                        <span class="text-blue-400">🌱</span>
                    </div>
                    <div id="crop-summary" class="min-h-[1.5rem]">
                        <p class="text-gray-400 italic text-sm">Nog geen percelen opgeslagen...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main content area - Optimized heights --}}
    <div class="flex flex-1 overflow-hidden">
        {{-- Sidebar - Fixed width, scrollable content --}}
        <div id="info-panel"
            class="w-96 bg-gray-800 text-gray-100 flex flex-col border-r border-gray-600 shadow-xl hidden">

            {{-- Scrollable content area --}}
            <div class="flex-1 overflow-y-auto">
                <div class="p-6">
                    <div id="parcel-content" class="space-y-4">
                        <div class="text-center py-8">
                            <div class="text-4xl mb-3">🗺️</div>
                            <p class="text-gray-400">Klik een perceel op de kaart om details te bekijken</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Form Section - Fixed at bottom --}}
            <div id="parcel-form" class="border-t border-gray-600 bg-gray-750 flex-shrink-0 hidden">
                <div class="p-4">
                    <h3 class="text-lg font-semibold mb-3 flex items-center">
                        📝 Perceel toevoegen
                    </h3>

                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">
                                Perceel naam
                            </label>
                            <input id="plot-name" type="text"
                                class="w-full px-3 py-2 rounded-lg bg-gray-700 border border-gray-600 text-gray-800 placeholder-gray-600 focus:border-green-500 focus:ring-1 focus:ring-green-500 transition-all duration-200 text-sm"
                                placeholder="Geef het perceel een naam..." />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">
                                Beschrijving
                            </label>
                            <textarea id="plot-description" rows="2"
                                class="w-full px-3 py-2 rounded-lg bg-gray-700 border border-gray-600 text-gray-800 placeholder-gray-600 focus:border-green-500 focus:ring-1 focus:ring-green-500 transition-all duration-200 resize-none text-sm"
                                placeholder="Optionele beschrijving..."></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">
                                Oppervlakte
                            </label>
                            <div class="relative">
                                <input id="plot-size" type="text" readonly
                                    class="w-full px-3 py-2 rounded-lg bg-gray-600 border border-gray-600 text-gray-800 cursor-not-allowed text-sm" />
                                <span
                                    class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-xs font-medium">ha</span>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button id="save-btn"
                                class="w-full bg-green-600 hover:bg-green-500 text-white font-semibold py-2 px-4 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed text-sm"
                                disabled>
                                <span class="mr-1">💾</span>
                                Perceel toevoegen
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Map - Takes remaining space --}}
        <div id="map" class="flex-1"></div>
    </div>
</div>

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .info-card {
            background-color: #374151;
            border-radius: 0.75rem;
            padding: 0.75rem;
            border: 1px solid #4B5563;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .status-saved {
            background-color: #DCFCE7;
            color: #166534;
        }

        .status-new {
            background-color: #FEF3C7;
            color: #92400E;
        }

        .crop-image {
            width: 2rem;
            height: 2rem;
            border-radius: 0.5rem;
            border: 2px solid #4B5563;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            object-fit: cover;
            flex-shrink: 0;
        }

        .crop-image-small {
            width: 2rem;
            height: 2rem;
            border-radius: 0.5rem;
            border: 2px solid #4B5563;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            object-fit: cover;
            flex-shrink: 0;
        }

        .crop-tag {
            display: inline-flex;
            align-items: center;
            background: linear-gradient(to right, #059669, #10B981);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
            margin-right: 0.25rem;
            margin-bottom: 0.25rem;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }

        .custom-crop-icon {
            background: none !important;
            border: none !important;
        }

        /* Custom scrollbar for sidebar */
        .overflow-y-auto {
            scrollbar-width: thin;
            scrollbar-color: #4B5563 #374151;
        }

        .overflow-y-auto::-webkit-scrollbar {
            width: 6px;
        }

        .overflow-y-auto::-webkit-scrollbar-track {
            background: #374151;
        }

        .overflow-y-auto::-webkit-scrollbar-thumb {
            background: #4B5563;
            border-radius: 3px;
        }

        .overflow-y-auto::-webkit-scrollbar-thumb:hover {
            background: #6B7280;
        }

        /* Ensure map container takes full height */
        #map {
            min-height: 0;
            height: 100%;
        }

        .leaflet-popup-content {
            margin: 8px !important;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/@turf/turf@6.5.0/turf.min.js"></script>
    <script>
        const map = L.map('map').setView([52.1, 5.3], 10);

        // Light basemap for better visibility
        L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/">OSM</a> contributors',
            subdomains: 'abcd',
            maxZoom: 19
        }).addTo(map);

        let highlightLayer;
        let selectedFeature = null;
        let selectedPlotId = null;
        let farmPlots = [];

        // Updated crop images function with properly sized display
        function cropImage(gewascode) {
            const images = {
                "236": "/images/crops/gerst.jpg", // Gerst
                "259": "/images/crops/mais.jpg", // Maïs  
                "2017": "/images/crops/potato.jpg", // Aardappel
                "256": "/images/crops/sugarbeet.jpg", // Suikerbiet
                "266": "/images/crops/grass.jpg", // Gras
                "234": "/images/crops/onion.jpg", // Ui
                "1019": "/images/crops/valeriaan.jpg", // Valeriaan
            };
            return images[gewascode] ||
                "data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjQiIGhlaWdodD0iNjQiIHZpZXdCb3g9IjAgMCA2NCA2NCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjY0IiBoZWlnaHQ9IjY0IiByeD0iOCIgZmlsbD0iIzM3NDE0QiIvPgo8dGV4dCB4PSIzMiIgeT0iMzgiIGZvbnQtZmFtaWx5PSJzYW5zLXNlcmlmIiBmb250LXNpemU9IjI0IiBmaWxsPSIjOUNBM0FGIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj7wn42xPC90ZXh0Pgo8L3N2Zz4K";
        }

        function updateFarmOverview() {
            if (farmPlots.length === 0) {
                document.getElementById("total-ha").textContent = "0";
                document.getElementById("crop-summary").innerHTML =
                    `<p class="text-gray-400 italic text-sm">Nog geen percelen opgeslagen...</p>`;
                return;
            }

            const totalHa = farmPlots.reduce((sum, p) => sum + parseFloat(p.size_hectares || 0), 0);
            document.getElementById("total-ha").textContent = totalHa.toFixed(2);

            const crops = {};
            farmPlots.forEach(p => {
                const crop = p.additional_info?.gewas || "Onbekend";
                crops[crop] = (crops[crop] || 0) + parseFloat(p.size_hectares || 0);
            });

            const cropHtml = Object.entries(crops).map(([crop, ha]) =>
                `<span class="crop-tag">
                    <span class="mr-1">🌾</span>
                    ${crop}: <strong>${ha.toFixed(1)}ha</strong>
                </span>`
            ).join("");

            document.getElementById("crop-summary").innerHTML = cropHtml ||
                `<p class="text-gray-400 italic text-sm">Nog geen gewassen gevonden...</p>`;
        }

        async function fetchCropParcel(lat, lng) {
            const buffer = 0.0003;
            const bbox = [lng - buffer, lat - buffer, lng + buffer, lat + buffer].join(",");

            const url =
                `https://api.pdok.nl/rvo/gewaspercelen/ogc/v1/collections/brpgewas/items?f=json&bbox=${bbox}&limit=10`;

            try {
                const res = await fetch(url, {
                    headers: {
                        "Accept": "application/geo+json"
                    }
                });
                if (!res.ok) return null;

                const data = await res.json();
                if (!data.features || data.features.length === 0) return null;

                const point = turf.point([lng, lat]);
                for (const feature of data.features) {
                    if (turf.booleanPointInPolygon(point, feature)) return feature;
                }
                return null;
            } catch (error) {
                console.error('Error fetching crop parcel:', error);
                return null;
            }
        }

        function findExistingPlotByCoordinates(feature) {
            if (!feature || !farmPlots.length) return null;

            const identificatie = feature.properties.identificatie;
            let existingPlot = farmPlots.find(p => p.location === identificatie);
            if (existingPlot) return existingPlot;

            const clickedCenter = turf.center(feature);
            for (const plot of farmPlots) {
                if (plot.polygon_coordinates) {
                    try {
                        const plotCenter = turf.center(plot.polygon_coordinates);
                        const distance = turf.distance(clickedCenter, plotCenter, {
                            units: 'meters'
                        });
                        if (distance < 50) return plot;
                    } catch (e) {
                        console.warn('Error comparing coordinates:', e);
                    }
                }

                if (plot.latitude && plot.longitude) {
                    const plotPoint = turf.point([plot.longitude, plot.latitude]);
                    const distance = turf.distance(clickedCenter, plotPoint, {
                        units: 'meters'
                    });
                    if (distance < 100) return plot;
                }
            }
            return null;
        }

        function showParcelInfo(feature, existingPlot = null) {
            const props = feature.properties;
            selectedFeature = feature;
            selectedPlotId = existingPlot ? existingPlot.id : null;

            const areaM2 = turf.area(feature);
            const hectares = (areaM2 / 10000).toFixed(2);

            document.getElementById('info-panel').classList.remove('hidden');
            document.getElementById('save-btn').disabled = false;
            document.getElementById('parcel-form').classList.toggle('hidden', !!existingPlot);

            // Clear existing content
            const parcelContent = document.getElementById('parcel-content');
            parcelContent.innerHTML = '';

            // Create main container
            const mainDiv = document.createElement('div');
            mainDiv.className = 'space-y-4';

            // Header section
            const headerDiv = document.createElement('div');
            headerDiv.className = 'text-center';

            const title = document.createElement('h2');
            title.className = 'text-xl font-bold mb-2 text-gray-100';
            title.textContent = props.gewas || 'Onbekend gewas';

            const statusBadge = document.createElement('span');
            if (existingPlot) {
                statusBadge.className =
                    'inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800';
                statusBadge.textContent = '✅ Al opgeslagen';
            } else {
                statusBadge.className =
                    'inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800';
                statusBadge.textContent = '⭐ Nieuw perceel';
            }

            headerDiv.appendChild(title);
            headerDiv.appendChild(statusBadge);

            // Main info card
            const infoCard = document.createElement('div');
            infoCard.className = 'bg-gray-700 rounded-xl p-3 border border-gray-600 shadow-lg';

            // Crop info section
            const cropInfo = document.createElement('div');
            cropInfo.className = 'flex items-center mb-3';

            const cropImg = document.createElement('img');
            cropImg.src = cropImage(props.gewascode);
            cropImg.alt = props.gewas;
            cropImg.className = 'w-8 h-8 rounded-lg border-2 border-gray-600 shadow-md object-cover flex-shrink-0 mr-3';

            const cropDetails = document.createElement('div');
            const cropName = document.createElement('div');
            cropName.className = 'font-medium text-gray-100';
            cropName.textContent = props.gewas || 'Onbekend gewas';

            const cropCode = document.createElement('div');
            cropCode.className = 'text-sm text-gray-400';
            cropCode.textContent = `Code: ${props.gewascode || '-'}`;

            cropDetails.appendChild(cropName);
            cropDetails.appendChild(cropCode);
            cropInfo.appendChild(cropImg);
            cropInfo.appendChild(cropDetails);

            // Grid info section
            const gridDiv = document.createElement('div');
            gridDiv.className = 'grid grid-cols-2 gap-3 text-sm';

            // Area info
            const areaDiv = document.createElement('div');
            const areaLabel = document.createElement('span');
            areaLabel.className = 'text-gray-400';
            areaLabel.textContent = 'Oppervlakte:';
            const areaValue = document.createElement('div');
            areaValue.className = 'font-medium text-green-400';
            areaValue.textContent = `${hectares} ha`;
            areaDiv.appendChild(areaLabel);
            areaDiv.appendChild(areaValue);

            // Year info
            const yearDiv = document.createElement('div');
            const yearLabel = document.createElement('span');
            yearLabel.className = 'text-gray-400';
            yearLabel.textContent = 'Jaar:';
            const yearValue = document.createElement('div');
            yearValue.className = 'font-medium text-gray-100';
            yearValue.textContent = props.jaar || '-';
            yearDiv.appendChild(yearLabel);
            yearDiv.appendChild(yearValue);

            gridDiv.appendChild(areaDiv);
            gridDiv.appendChild(yearDiv);

            infoCard.appendChild(cropInfo);
            infoCard.appendChild(gridDiv);

            // BRP ID card
            const brpCard = document.createElement('div');
            brpCard.className = 'bg-gray-700 rounded-xl p-3 border border-gray-600 shadow-lg';

            const brpLabel = document.createElement('div');
            brpLabel.className = 'text-sm';
            const brpSpan = document.createElement('span');
            brpSpan.className = 'text-gray-400';
            brpSpan.textContent = 'BRP Identificatie:';
            brpLabel.appendChild(brpSpan);

            const brpId = document.createElement('div');
            brpId.className = 'font-mono text-xs mt-1 p-2 bg-gray-600 rounded break-all text-gray-100';
            brpId.textContent = props.identificatie || '-';

            brpCard.appendChild(brpLabel);
            brpCard.appendChild(brpId);

            // Assemble everything
            mainDiv.appendChild(headerDiv);
            mainDiv.appendChild(infoCard);
            mainDiv.appendChild(brpCard);

            // Existing plot info if applicable
            if (existingPlot) {
                const existingCard = document.createElement('div');
                existingCard.className = 'bg-gray-700 rounded-xl p-3 border border-green-600 shadow-lg';

                const existingHeader = document.createElement('div');
                existingHeader.className = 'flex items-center text-green-400 mb-2';
                const checkmark = document.createElement('span');
                checkmark.className = 'mr-2';
                checkmark.textContent = '✅';
                const headerText = document.createElement('span');
                headerText.className = 'font-semibold';
                headerText.textContent = 'Dit perceel is al toegevoegd';
                existingHeader.appendChild(checkmark);
                existingHeader.appendChild(headerText);

                const existingDetails = document.createElement('div');
                existingDetails.className = 'text-sm text-gray-300';
                existingDetails.innerHTML = `
                    <strong>Naam:</strong> ${existingPlot.name}<br>
                    ${existingPlot.description ? `<strong>Beschrijving:</strong> ${existingPlot.description}<br>` : ''}
                    <strong>Oppervlakte:</strong> ${existingPlot.size_hectares} ha
                `;

                existingCard.appendChild(existingHeader);
                existingCard.appendChild(existingDetails);
                mainDiv.appendChild(existingCard);
            }

            parcelContent.appendChild(mainDiv);

            // Update form fields only for new parcels
            if (!existingPlot) {
                document.getElementById('plot-name').value = props.gewas || `Perceel ${props.identificatie}`;
                document.getElementById('plot-description').value =
                    `BRP perceel ${props.identificatie} (${props.gewas || '-'}) - ${hectares} ha`;
                document.getElementById('plot-size').value = hectares;
            }
        }

        function highlightParcel(feature) {
            if (highlightLayer) map.removeLayer(highlightLayer);
            highlightLayer = L.geoJSON(feature, {
                style: {
                    color: '#10B981',
                    weight: 3,
                    fillColor: '#10B981',
                    fillOpacity: 0.3,
                    dashArray: '5, 5'
                }
            }).addTo(map);
        }

        async function handleMapClick(e) {
            const {
                lat,
                lng
            } = e.latlng;

            // Show loading state
            document.getElementById('info-panel').classList.remove('hidden');
            const parcelContent = document.getElementById('parcel-content');
            parcelContent.innerHTML = '';

            const loadingDiv = document.createElement('div');
            loadingDiv.className = 'text-center py-8';
            const spinner = document.createElement('div');
            spinner.className = 'animate-spin text-4xl mb-3';
            spinner.textContent = '⏳';
            const loadingText = document.createElement('p');
            loadingText.className = 'text-gray-400';
            loadingText.textContent = 'Perceel gegevens laden...';

            loadingDiv.appendChild(spinner);
            loadingDiv.appendChild(loadingText);
            parcelContent.appendChild(loadingDiv);

            try {
                const feature = await fetchCropParcel(lat, lng);

                if (feature) {
                    highlightParcel(feature);
                    const existingPlot = findExistingPlotByCoordinates(feature);
                    showParcelInfo(feature, existingPlot);
                } else {
                    if (highlightLayer) map.removeLayer(highlightLayer);
                    const parcelContent = document.getElementById('parcel-content');
                    parcelContent.innerHTML = '';

                    const noDataDiv = document.createElement('div');
                    noDataDiv.className = 'text-center py-8';
                    const icon = document.createElement('div');
                    icon.className = 'text-4xl mb-3';
                    icon.textContent = '❌';
                    const message = document.createElement('p');
                    message.className = 'text-gray-400';
                    message.textContent = 'Geen perceel gevonden op deze locatie';

                    noDataDiv.appendChild(icon);
                    noDataDiv.appendChild(message);
                    parcelContent.appendChild(noDataDiv);
                }
            } catch (error) {
                console.error('Error fetching parcel data:', error);
                const parcelContent = document.getElementById('parcel-content');
                parcelContent.innerHTML = '';

                const errorDiv = document.createElement('div');
                errorDiv.className = 'text-center py-8';
                const errorIcon = document.createElement('div');
                errorIcon.className = 'text-4xl mb-3';
                errorIcon.textContent = '❌';
                const errorText = document.createElement('p');
                errorText.className = 'text-red-400';
                errorText.textContent = 'Fout bij laden van perceel gegevens';
                const retryBtn = document.createElement('button');
                retryBtn.className = 'mt-2 text-blue-400 hover:text-blue-300 underline text-sm';
                retryBtn.textContent = 'Opnieuw proberen';
                retryBtn.onclick = () => handleMapClick({
                    latlng: {
                        lat,
                        lng
                    }
                });

                errorDiv.appendChild(errorIcon);
                errorDiv.appendChild(errorText);
                errorDiv.appendChild(retryBtn);
                parcelContent.appendChild(errorDiv);
            }
        }

        map.on('click', handleMapClick);

        // Save functionality
        document.getElementById('save-btn').addEventListener('click', async () => {
            if (!selectedFeature) return;

            const saveBtn = document.getElementById('save-btn');
            const originalText = saveBtn.innerHTML;
            saveBtn.innerHTML = '<span class="mr-1">⏳</span>Opslaan...';
            saveBtn.disabled = true;

            const props = selectedFeature.properties;
            const areaM2 = turf.area(selectedFeature);
            const hectares = (areaM2 / 10000).toFixed(2);
            const centroid = turf.center(selectedFeature).geometry.coordinates;

            const payload = {
                name: document.getElementById('plot-name').value,
                description: document.getElementById('plot-description').value,
                size_hectares: hectares,
                soil_type: null,
                location: props.identificatie,
                latitude: centroid[1],
                longitude: centroid[0],
                polygon_coordinates: selectedFeature.geometry,
                image_path: null,
                additional_info: {
                    jaar: props.jaar,
                    gewas: props.gewas,
                    gewasgroep: props.gewasgroep,
                    gewascode: props.gewascode,
                },
                is_active: true,
            };

            if (selectedPlotId) {
                payload.id = selectedPlotId;
            }

            try {
                const res = await fetch("{{ route('landplots.store') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify(payload)
                });

                if (res.ok) {
                    const savedPlot = await res.json();

                    // Show success message
                    saveBtn.innerHTML = '<span class="mr-1">✅</span>Toegevoegd!';
                    saveBtn.classList.remove('bg-green-600', 'hover:bg-green-500');
                    saveBtn.classList.add('bg-green-500');

                    setTimeout(() => {
                        saveBtn.innerHTML = originalText;
                        saveBtn.classList.add('bg-green-600', 'hover:bg-green-500');
                        saveBtn.classList.remove('bg-green-500');
                        saveBtn.disabled = false;
                    }, 2000);

                    loadSavedLandPlots();
                    selectedPlotId = savedPlot.id;

                    const existingPlot = farmPlots.find(p => p.id === savedPlot.id);
                    if (existingPlot) {
                        showParcelInfo(selectedFeature, existingPlot);
                    }
                } else {
                    const error = await res.text();
                    throw new Error('Fout bij opslaan: ' + error);
                }
            } catch (error) {
                console.error('Save error:', error);
                saveBtn.innerHTML = '<span class="mr-1">❌</span>Fout opgetreden';
                saveBtn.classList.remove('bg-green-600', 'hover:bg-green-500');
                saveBtn.classList.add('bg-red-500');

                setTimeout(() => {
                    saveBtn.innerHTML = originalText;
                    saveBtn.classList.add('bg-green-600', 'hover:bg-green-500');
                    saveBtn.classList.remove('bg-red-500');
                    saveBtn.disabled = false;
                }, 3000);

                alert(error.message);
            }
        });

        // Load saved LandPlots
        async function loadSavedLandPlots() {
            try {
                const res = await fetch("{{ route('landplots.index') }}");
                if (!res.ok) {
                    console.error('Failed to fetch landplots:', res.status);
                    return;
                }

                farmPlots = await res.json();

                // Clear old layers
                map.eachLayer(layer => {
                    if (layer instanceof L.GeoJSON || layer instanceof L.Marker) {
                        if (!layer._url) map.removeLayer(layer);
                    }
                });

                farmPlots.forEach(plot => {
                    if (plot.polygon_coordinates) {
                        // Add parcel outline
                        L.geoJSON(plot.polygon_coordinates, {
                            style: {
                                color: '#F59E0B',
                                weight: 2,
                                fillColor: '#F59E0B',
                                fillOpacity: 0.2
                            }
                        }).addTo(map);

                        // Add crop icon marker with proper sizing
                        if (plot.additional_info?.gewascode) {
                            const icon = L.divIcon({
                                html: `<div class="bg-white rounded-full p-1 shadow-lg border-2 border-orange-400">
                                         <img src="${cropImage(plot.additional_info.gewascode)}" class="w-6 h-6 rounded-full object-fit-cover">
                                       </div>`,
                                iconSize: [32, 32],
                                className: 'custom-crop-icon'
                            });

                            L.marker([plot.latitude, plot.longitude], {
                                    icon
                                })
                                .addTo(map)
                                .bindPopup(`
                                    <div class="text-center p-2 min-w-[150px]">
                                        <img src="${cropImage(plot.additional_info.gewascode)}" class="w-8 h-8 mx-auto rounded-lg mb-2 object-fit-cover">
                                        <div class="font-semibold text-lg mb-1">${plot.name}</div>
                                        <div class="text-green-600 mb-1">${plot.additional_info.gewas || ''}</div>
                                        <div class="text-sm text-gray-600">${plot.size_hectares} ha</div>
                                    </div>
                                `, {
                                    maxWidth: 200,
                                    className: 'custom-popup'
                                });
                        }
                    }
                });

                updateFarmOverview();
            } catch (error) {
                console.error('Error loading landplots:', error);
            }
        }

        setTimeout(() => {
            map.invalidateSize();
            loadSavedLandPlots();
        }, 100);
    </script>
@endpush
