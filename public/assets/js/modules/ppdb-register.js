/**
 * PPDB Registration Module
 * Path: public/assets/js/modules/ppdb-register.js
 *
 * Handles:
 * - Form submission
 * - Validation error display (alerts + inline)
 * - Location cascading selectors
 */

const PpdbRegisterModule = {
    formSelector: '#formRegister',
    btnSubmitSelector: '#btnSubmit',
    _geocodeTimer: null,
    _domisiliMap: null,
    _domisiliMarker: null,
    _domisiliRouteLayer: null,
    _sekolahLat: 0,
    _sekolahLon: 0,
    _sekolahNama: 'Sekolah',
    
    init() {
        const form = document.getElementById('formRegister');
        if (!form) return;

        PpdbRegisterModule.initLocationSelectors();
        PpdbRegisterModule.initDomisiliMap();
        PpdbRegisterModule.initFormSubmit();
    },

    initFormSubmit() {
        const form = document.querySelector(this.formSelector);
        const btnSubmit = document.querySelector(this.btnSubmitSelector);

        if (!form || !btnSubmit) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            // Clear previous errors
            document.querySelectorAll('.invalid-feedback').forEach(el => {
                el.textContent = '';
                el.style.display = 'none';
            });

            const formData = new FormData(form);

            // Show loading state
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendaftar...';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                // Always expect JSON
                const result = await response.json();

                if (result.success) {
                    // Registration successful
                    UI.toast('✅ Pendaftaran berhasil! Silakan cek email untuk verifikasi.', 'success');
                    setTimeout(() => {
                        window.location.href = App.BASE_URL + '/ppdb/login';
                    }, 2000);
                } else if (result.errors && Object.keys(result.errors).length > 0) {
                    // Validation errors - show inline + alert
                    PpdbRegisterModule.displayValidationErrors(result.errors);
                    
                    // Show first error as ALERT
                    const firstErrorMsg = Object.values(result.errors)[0];
                    UI.toast(`❌ ${firstErrorMsg}`, 'error');
                } else {
                    // Generic error
                    UI.toast(result.message || '❌ Pendaftaran gagal', 'error');
                }
            } catch (error) {
                console.error('Form submission error:', error);
                UI.toast('❌ Terjadi kesalahan: ' + error.message, 'error');
            } finally {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = '<i class="fas fa-pencil-alt"></i> Daftar Sekarang';
            }
        });
    },

    displayValidationErrors(errors) {
        Object.entries(errors).forEach(([fieldName, errorMsg]) => {
            const errorEl = document.getElementById('error-' + fieldName);
            if (errorEl) {
                errorEl.textContent = errorMsg;
                errorEl.style.display = 'block';
                
                // Also add .is-invalid class to input for Bootstrap styling
                const inputEl = document.getElementById(fieldName);
                if (inputEl) {
                    inputEl.classList.add('is-invalid');
                }
            }
        });
    },

    initLocationSelectors() {
        // Get location selectors - TEMPAT LAHIR
        const provinsiLahir = document.getElementById('provinsi_lahir');
        const kabupatenLahir = document.getElementById('kabupaten_lahir');
        const kecamatanLahir = document.getElementById('kecamatan_lahir');
        const desaLahir = document.getElementById('desa_lahir');

        if (!provinsiLahir) return;

        // Load initial provinsi list
        PpdbRegisterModule.loadProvinsi();

        // Provinsi → Kabupaten
        provinsiLahir.addEventListener('change', async (e) => {
            const selectedIdx = e.target.selectedIndex;
            if (selectedIdx > 0) {
                const code = e.target.options[selectedIdx].dataset.code;
                await PpdbRegisterModule.loadKabupaten(code, 'lahir');
                PpdbRegisterModule.clearSelect(kecamatanLahir, '— Pilih Kecamatan —');
                PpdbRegisterModule.clearSelect(desaLahir, '— Pilih Desa —');
            }
        });

        // Kabupaten → Kecamatan
        if (kabupatenLahir) {
            kabupatenLahir.addEventListener('change', async (e) => {
                const selectedIdx = e.target.selectedIndex;
                if (selectedIdx > 0) {
                    const code = e.target.options[selectedIdx].dataset.code;
                    await PpdbRegisterModule.loadKecamatan(code, 'lahir');
                    PpdbRegisterModule.clearSelect(desaLahir, '— Pilih Desa —');
                }
            });
        }

        // Kecamatan → Desa
        if (kecamatanLahir) {
            kecamatanLahir.addEventListener('change', async (e) => {
                const selectedIdx = e.target.selectedIndex;
                if (selectedIdx > 0) {
                    const code = e.target.options[selectedIdx].dataset.code;
                    await PpdbRegisterModule.loadDesa(code, 'lahir');
                }
            });
        }

        // Desa
        if (desaLahir) {
            desaLahir.addEventListener('change', (e) => {
                // No further cascading for desa
            });
        }

        // ===== DOMISILI LOCATION SELECTORS =====
        const provinsiDomisiliCode = document.getElementById('provinsi_domisili_code');
        const kotaDomisiliCode = document.getElementById('kota_domisili_code');
        const kecamatanDomisiliCode = document.getElementById('kecamatan_domisili_code');
        const desaDomisiliCode = document.getElementById('desa_domisili_code');

        if (!provinsiDomisiliCode) return;

        // Load initial provinsi list for domisili
        PpdbRegisterModule.loadProvinsi('domisili');

        // Provinsi → Kabupaten (Domisili)
        provinsiDomisiliCode.addEventListener('change', async (e) => {
            const selectedIdx = e.target.selectedIndex;
            if (selectedIdx > 0) {
                const code = e.target.options[selectedIdx].dataset.code;
                await PpdbRegisterModule.loadKabupaten(code, 'domisili');
                PpdbRegisterModule.clearSelect(kecamatanDomisiliCode, '— Pilih Kecamatan —');
                PpdbRegisterModule.clearSelect(desaDomisiliCode, '— Pilih Desa —');
            }
            PpdbRegisterModule._scheduleGeocodeDomisili();
        });

        // Kabupaten → Kecamatan (Domisili)
        if (kotaDomisiliCode) {
            kotaDomisiliCode.addEventListener('change', async (e) => {
                const selectedIdx = e.target.selectedIndex;
                if (selectedIdx > 0) {
                    const code = e.target.options[selectedIdx].dataset.code;
                    await PpdbRegisterModule.loadKecamatan(code, 'domisili');
                    PpdbRegisterModule.clearSelect(desaDomisiliCode, '— Pilih Desa —');
                }
                PpdbRegisterModule._scheduleGeocodeDomisili();
            });
        }

        // Kecamatan → Desa (Domisili)
        if (kecamatanDomisiliCode) {
            kecamatanDomisiliCode.addEventListener('change', async (e) => {
                const selectedIdx = e.target.selectedIndex;
                if (selectedIdx > 0) {
                    const code = e.target.options[selectedIdx].dataset.code;
                    await PpdbRegisterModule.loadDesa(code, 'domisili');
                }
                PpdbRegisterModule._scheduleGeocodeDomisili();
            });
        }

        // Desa (Domisili)
        if (desaDomisiliCode) {
            desaDomisiliCode.addEventListener('change', (e) => {
                PpdbRegisterModule._scheduleGeocodeDomisili();
            });
        }
    },

    initDomisiliMap() {
        const mapEl = document.getElementById('domisili-map');
        if (!mapEl || typeof window.L === 'undefined') return;

        this._sekolahLat = parseFloat(mapEl.dataset.sekolahLat || '0') || 0;
        this._sekolahLon = parseFloat(mapEl.dataset.sekolahLon || '0') || 0;
        this._sekolahNama = mapEl.dataset.sekolahNama || 'Sekolah';

        const latInput = document.getElementById('lat_domisili');
        const lonInput = document.getElementById('lon_domisili');
        const initLat = parseFloat(latInput?.value || '');
        const initLon = parseFloat(lonInput?.value || '');

        const hasInitCoords = !Number.isNaN(initLat) && !Number.isNaN(initLon);
        const defaultLat = hasInitCoords ? initLat : -7.250445;
        const defaultLon = hasInitCoords ? initLon : 112.768845;
        const defaultZoom = hasInitCoords ? 15 : 5;

        this._domisiliMap = L.map('domisili-map').setView([defaultLat, defaultLon], defaultZoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(this._domisiliMap);

        if (this._sekolahLat !== 0 && this._sekolahLon !== 0) {
            const sekolahIcon = L.divIcon({
                className: '',
                html: '<div style="width:26px;height:26px;background:#f39c12;border:3px solid #e67e22;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 2px 6px rgba(0,0,0,0.4);"><div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%) rotate(45deg);font-size:12px;line-height:1;">🏫</div></div>',
                iconSize: [26, 26],
                iconAnchor: [13, 26],
                popupAnchor: [0, -28]
            });

            L.marker([this._sekolahLat, this._sekolahLon], {
                icon: sekolahIcon,
                interactive: true,
                zIndexOffset: 1000
            })
                .bindPopup('<div style="font-size:12px;min-width:160px;"><strong style="color:#e67e22;">🏫 Lokasi Sekolah</strong><br><strong>' + this._sekolahNama + '</strong><br><span style="color:#7f8c8d;font-size:10px;">lat: ' + this._sekolahLat + ', lon: ' + this._sekolahLon + '</span></div>')
                .bindTooltip('📍 ' + this._sekolahNama, { permanent: false, direction: 'top' })
                .addTo(this._domisiliMap);

            L.circle([this._sekolahLat, this._sekolahLon], {
                radius: 10000,
                color: '#e67e22',
                weight: 2,
                opacity: 0.6,
                fill: true,
                fillColor: '#f39c12',
                fillOpacity: 0.06,
                dashArray: '6, 4',
                interactive: false
            }).bindTooltip('Radius 10 km dari Sekolah', { sticky: true }).addTo(this._domisiliMap);
        }

        if (hasInitCoords) {
            this._placeMarker(L.latLng(initLat, initLon), { recenter: false });
        }

        this._domisiliMap.on('click', (e) => {
            this._placeMarker(e.latlng);
        });

        this._bindDomisiliMapSearch();
        this._bindDomisiliMapGps();
        this._bindDomisiliMapRoute();

        window._domisiliMapPlaceMarker = (latlng, options = {}) => {
            this._placeMarker(latlng, {
                recenter: options.recenter !== false,
                withRoute: true,
                skipReverse: !!options.skipReverse,
            });
        };
    },

    _updateCoords(lat, lon) {
        const latInput = document.getElementById('lat_domisili');
        const lonInput = document.getElementById('lon_domisili');
        const display = document.getElementById('domisili-coords-display');
        const rLat = parseFloat(lat).toFixed(7);
        const rLon = parseFloat(lon).toFixed(7);

        if (latInput) latInput.value = rLat;
        if (lonInput) lonInput.value = rLon;
        if (display) display.textContent = `${rLat}, ${rLon}`;
    },

    _placeMarker(latlng, options = {}) {
        if (!this._domisiliMap) return;

        const { recenter = true, withRoute = true, skipReverse = false } = options;

        if (this._domisiliMarker) {
            this._domisiliMarker.setLatLng(latlng);
        } else {
            this._domisiliMarker = L.marker(latlng, { draggable: true }).addTo(this._domisiliMap);
            this._domisiliMarker.on('dragend', (e) => {
                const ll = e.target.getLatLng();
                this._updateCoords(ll.lat, ll.lng);
                if (withRoute && this._sekolahLat && this._sekolahLon) {
                    this._drawRoute(ll.lat, ll.lng);
                }
            });
        }

        if (recenter) {
            this._domisiliMap.setView(latlng, Math.max(this._domisiliMap.getZoom(), 15));
        }

        this._updateCoords(latlng.lat, latlng.lng);
        if (withRoute && this._sekolahLat && this._sekolahLon) {
            this._drawRoute(latlng.lat, latlng.lng);
        }

        if (!skipReverse) {
            this._reverseGeocodeToDomisiliSelects(latlng.lat, latlng.lng);
        }
    },

    _levenshtein(a, b) {
        const m = a.length;
        const n = b.length;
        const d = [];
        for (let i = 0; i <= m; i++) d[i] = [i];
        for (let j = 0; j <= n; j++) d[0][j] = j;
        for (let i = 1; i <= m; i++) {
            for (let j = 1; j <= n; j++) {
                d[i][j] = a[i - 1] === b[j - 1]
                    ? d[i - 1][j - 1]
                    : 1 + Math.min(d[i - 1][j], d[i][j - 1], d[i - 1][j - 1]);
            }
        }
        return d[m][n];
    },

    _selectBestOption(select, name) {
        if (!select || !name) return null;
        const lower = String(name).toLowerCase().trim();
        const opts = Array.from(select.options || []).filter((o) => o.value);
        const stripPrefix = (s) => String(s).replace(/^(kabupaten|kota|kecamatan|kec\.?|kelurahan|kel\.?|desa)\s+/i, '').trim();

        let opt = opts.find((o) => String(o.value).toLowerCase() === lower);
        if (opt) {
            opt.selected = true;
            return opt;
        }

        const stripped = stripPrefix(lower);
        opt = opts.find((o) => stripPrefix(String(o.value).toLowerCase()) === stripped);
        if (opt) {
            opt.selected = true;
            return opt;
        }

        opt = opts.find((o) => {
            const value = String(o.value).toLowerCase();
            const strippedValue = stripPrefix(value);
            return value.includes(lower)
                || lower.includes(value)
                || strippedValue.includes(stripped)
                || stripped.includes(strippedValue);
        });
        if (opt) {
            opt.selected = true;
            return opt;
        }

        let best = null;
        let bestDist = Infinity;
        opts.forEach((o) => {
            const strippedValue = stripPrefix(String(o.value).toLowerCase());
            const maxAllowed = Math.max(1, Math.floor(Math.max(stripped.length, strippedValue.length) * 0.2));
            const dist = this._levenshtein(stripped, strippedValue);
            if (dist <= maxAllowed && dist < bestDist) {
                best = o;
                bestDist = dist;
            }
        });
        if (best) {
            best.selected = true;
            return best;
        }

        return null;
    },

    _reverseGeocodeToDomisiliSelects(lat, lon) {
        this._setGeocodeStatus('⏳ Mendeteksi alamat dari koordinat...');

        const url = 'https://nominatim.openstreetmap.org/reverse?lat=' + lat
            + '&lon=' + lon + '&format=json&addressdetails=1&zoom=14&accept-language=id';

        fetch(url, { headers: { 'Accept-Language': 'id,en' } })
            .then((r) => r.json())
            .then((data) => {
                const addr = data.address || {};
                const provinsi = addr.state || '';
                const kabupaten = addr.county || addr.regency || addr.city || addr.town || '';
                let kecamatan = addr.district || addr.municipality || addr.city_district || addr.suburb || '';
                let desa = addr.village || addr.suburb || addr.quarter || addr.neighbourhood || addr.hamlet || addr.residential || '';

                kecamatan = kecamatan.replace(/^(Kecamatan|Kec\.?)\s+/i, '').trim();
                desa = desa.replace(/^(Kelurahan|Kel\.?|Desa)\s+/i, '').trim();

                this._setGeocodeStatus('⏳ Memuat wilayah: ' + (provinsi || '?') + ' > ' + (kabupaten || '?') + ' > ' + (kecamatan || '?') + ' > ' + (desa || '?') + '...');

                const provSel = document.getElementById('provinsi_domisili_code');
                const provOpt = this._selectBestOption(provSel, provinsi);
                if (!provOpt || !provOpt.dataset.code) {
                    this._setGeocodeStatus('⚠️ Provinsi tidak ditemukan dalam daftar.');
                    return;
                }

                const provCode = provOpt.dataset.code;

                Api.get('/api/locations/kabupaten/' + provCode)
                    .then((kotaRes) => {
                        const kotaSel = document.getElementById('kota_domisili_code');
                        let kotaCode = '';

                        if (kotaRes.success && kotaRes.data) {
                            let html = '<option value="">— Pilih Kabupaten —</option>';
                            kotaRes.data.forEach((item) => {
                                html += '<option value="' + item.name + '" data-code="' + item.code + '">' + item.name + '</option>';
                            });
                            kotaSel.innerHTML = html;
                            const kotaOpt = this._selectBestOption(kotaSel, kabupaten);
                            kotaCode = kotaOpt?.dataset.code || '';
                        }

                        document.getElementById('kecamatan_domisili_code').innerHTML = '<option value="">— Pilih Kecamatan —</option>';
                        document.getElementById('desa_domisili_code').innerHTML = '<option value="">— Pilih Desa —</option>';

                        if (!kotaCode) {
                            this._setGeocodeStatus('⚠️ Kabupaten/Kota tidak ditemukan dalam daftar.');
                            return;
                        }

                        Api.get('/api/locations/kecamatan/' + kotaCode)
                            .then((kecRes) => {
                                const kecSel = document.getElementById('kecamatan_domisili_code');
                                let kecCode = '';

                                if (kecRes.success && kecRes.data) {
                                    let html = '<option value="">— Pilih Kecamatan —</option>';
                                    kecRes.data.forEach((item) => {
                                        html += '<option value="' + item.name + '" data-code="' + item.code + '">' + item.name + '</option>';
                                    });
                                    kecSel.innerHTML = html;
                                    const kecOpt = this._selectBestOption(kecSel, kecamatan);
                                    kecCode = kecOpt?.dataset.code || '';
                                }

                                document.getElementById('desa_domisili_code').innerHTML = '<option value="">— Pilih Desa —</option>';

                                if (!kecCode) {
                                    this._setGeocodeStatus('ℹ️ Kecamatan tidak terdeteksi. Silakan pilih manual.');
                                    return;
                                }

                                Api.get('/api/locations/desa/' + kecCode)
                                    .then((desaRes) => {
                                        const desaSel = document.getElementById('desa_domisili_code');
                                        if (desaRes.success && desaRes.data) {
                                            let html = '<option value="">— Pilih Desa —</option>';
                                            desaRes.data.forEach((item) => {
                                                html += '<option value="' + item.name + '" data-code="' + item.code + '">' + item.name + '</option>';
                                            });
                                            desaSel.innerHTML = html;
                                            this._selectBestOption(desaSel, desa);
                                        }

                                        const vProv = document.getElementById('provinsi_domisili_code')?.value || provinsi || '?';
                                        const vKota = document.getElementById('kota_domisili_code')?.value || kabupaten || '?';
                                        const vKec = document.getElementById('kecamatan_domisili_code')?.value || kecamatan || '?';
                                        const vDesa = document.getElementById('desa_domisili_code')?.value || desa || '?';
                                        this._setGeocodeStatus(
                                            '✅ Terdeteksi dari peta: <strong>' + vProv + '</strong> > <strong>' + vKota + '</strong> > <strong>' + vKec + '</strong> > <strong>' + vDesa + '</strong>'
                                        );
                                    })
                                    .catch(() => {
                                        this._setGeocodeStatus('⚠️ Gagal memuat data desa.');
                                    });
                            })
                            .catch(() => {
                                this._setGeocodeStatus('⚠️ Gagal memuat data kecamatan.');
                            });
                    })
                    .catch(() => {
                        this._setGeocodeStatus('⚠️ Gagal memuat data kabupaten/kota.');
                    });
            })
            .catch((err) => {
                console.error('reverseGeocodeToDomisiliSelects:', err);
                this._setGeocodeStatus('⚠️ Gagal mendeteksi alamat dari koordinat.');
            });
    },

    _clearRoute() {
        if (!this._domisiliMap) return;
        if (this._domisiliRouteLayer) {
            this._domisiliMap.removeLayer(this._domisiliRouteLayer);
            this._domisiliRouteLayer = null;
        }
        const routeInfo = document.getElementById('domisili-route-info');
        if (routeInfo) routeInfo.style.display = 'none';
    },

    _drawRoute(domLat, domLon) {
        if (!this._sekolahLat || !this._sekolahLon) return;

        const routeBtn = document.getElementById('domisili-map-route-btn');
        const routeInfo = document.getElementById('domisili-route-info');

        if (routeBtn) {
            routeBtn.disabled = true;
            routeBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        const url = 'https://router.project-osrm.org/route/v1/driving/'
            + domLon + ',' + domLat + ';'
            + this._sekolahLon + ',' + this._sekolahLat
            + '?overview=full&geometries=geojson';

        fetch(url)
            .then((r) => r.json())
            .then((data) => {
                if (routeBtn) {
                    routeBtn.disabled = false;
                    routeBtn.innerHTML = '<i class="fas fa-route"></i> Rute';
                }

                if (!data.routes || data.routes.length === 0) return;

                const route = data.routes[0];
                const coords = route.geometry.coordinates.map((c) => [c[1], c[0]]);
                const distKm = (route.legs[0].distance / 1000).toFixed(1);
                const durMin = Math.ceil(route.legs[0].duration / 60);

                this._clearRoute();
                this._domisiliRouteLayer = L.polyline(coords, {
                    color: '#2980b9',
                    weight: 4,
                    opacity: 0.85,
                }).addTo(this._domisiliMap);
                this._domisiliMap.fitBounds(this._domisiliRouteLayer.getBounds(), { padding: [50, 50] });

                if (routeInfo) {
                    routeInfo.innerHTML = '<i class="fas fa-route text-primary me-1"></i>'
                        + '<strong>' + distKm + ' km</strong>'
                        + ' &nbsp;&middot;&nbsp; <i class="fas fa-clock text-muted me-1"></i>'
                        + '<span class="text-muted">~' + durMin + ' menit</span>'
                        + ' &nbsp;<span class="text-muted small">(perkiraan via jalan raya ke ' + this._sekolahNama + ')</span>';
                    routeInfo.style.display = '';
                }
            })
            .catch(() => {
                if (routeBtn) {
                    routeBtn.disabled = false;
                    routeBtn.innerHTML = '<i class="fas fa-route"></i> Rute';
                }
            });
    },

    _bindDomisiliMapRoute() {
        const routeBtn = document.getElementById('domisili-map-route-btn');
        if (!routeBtn) return;

        routeBtn.addEventListener('click', () => {
            if (!this._domisiliMarker) {
                UI.toast('Tentukan dulu lokasi domisili di peta.', 'warning');
                return;
            }
            const ll = this._domisiliMarker.getLatLng();
            this._drawRoute(ll.lat, ll.lng);
        });
    },

    _bindDomisiliMapGps() {
        const gpsBtn = document.getElementById('domisili-map-gps-btn');
        if (!gpsBtn) return;

        gpsBtn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                UI.toast('Geolokasi tidak didukung browser ini.', 'warning');
                return;
            }

            gpsBtn.disabled = true;
            gpsBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    gpsBtn.disabled = false;
                    gpsBtn.innerHTML = '<i class="fas fa-crosshairs"></i>';
                    this._placeMarker(L.latLng(pos.coords.latitude, pos.coords.longitude));
                },
                () => {
                    gpsBtn.disabled = false;
                    gpsBtn.innerHTML = '<i class="fas fa-crosshairs"></i>';
                    UI.toast('Tidak dapat mengambil lokasi. Pastikan izin lokasi diberikan.', 'error');
                }
            );
        });
    },

    _bindDomisiliMapSearch() {
        const searchInput = document.getElementById('domisili-map-search');
        const searchBtn = document.getElementById('domisili-map-search-btn');
        const dropdown = document.getElementById('domisili-map-dropdown');
        if (!searchInput || !searchBtn || !dropdown) return;

        let timer = null;

        const showDropdown = (results) => {
            dropdown.innerHTML = '';
            if (!results || results.length === 0) {
                dropdown.style.display = 'none';
                return;
            }

            results.forEach((item) => {
                const a = document.createElement('a');
                a.href = '#';
                a.className = 'list-group-item list-group-item-action py-1 px-2 small';
                a.textContent = item.display_name;
                a.addEventListener('click', (e) => {
                    e.preventDefault();
                    dropdown.style.display = 'none';
                    searchInput.value = String(item.display_name || '').split(',')[0] || '';
                    this._placeMarker(L.latLng(parseFloat(item.lat), parseFloat(item.lon)));
                });
                dropdown.appendChild(a);
            });

            dropdown.style.display = 'block';
        };

        const geocodeSearch = (query) => {
            if (!query || query.length < 3) return;
            const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=id&q=' + encodeURIComponent(query);
            fetch(url, { headers: { 'Accept-Language': 'id,en' } })
                .then((r) => r.json())
                .then(showDropdown)
                .catch(() => {});
        };

        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                geocodeSearch(searchInput.value);
            }, 500);
        });

        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(timer);
                geocodeSearch(searchInput.value);
            }
            if (e.key === 'Escape') {
                dropdown.style.display = 'none';
            }
        });

        searchBtn.addEventListener('click', () => {
            clearTimeout(timer);
            geocodeSearch(searchInput.value);
        });

        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target) && e.target !== searchInput && e.target !== searchBtn) {
                dropdown.style.display = 'none';
            }
        });
    },

    _setGeocodeStatus(html) {
        const geocodeStatusEl = document.getElementById('geocode-status');
        if (!geocodeStatusEl) return;
        geocodeStatusEl.innerHTML = html;
        geocodeStatusEl.style.display = html ? 'block' : 'none';
    },

    _scheduleGeocodeDomisili() {
        if (this._geocodeTimer) {
            clearTimeout(this._geocodeTimer);
        }
        this._geocodeTimer = setTimeout(() => {
            this._geocodeDomisili();
        }, 350);
    },

    async _geocodeDomisili() {
        const desa = document.getElementById('desa_domisili_code')?.value || '';
        const kecamatan = document.getElementById('kecamatan_domisili_code')?.value || '';
        const kota = document.getElementById('kota_domisili_code')?.value || '';
        const provinsi = document.getElementById('provinsi_domisili_code')?.value || '';

        if (!provinsi && !kota && !kecamatan && !desa) {
            return;
        }

        this._setGeocodeStatus('<i class="fas fa-spinner fa-spin text-muted"></i> Mencari koordinat peta...');
        const q = [desa, kecamatan, kota, provinsi, 'Indonesia'].filter(Boolean).join(', ');

        try {
            const res = await Api.get('/api/locations/geocode', { q });
            if (res.success && res.data?.lat && res.data?.lon) {
                const lat = parseFloat(res.data.lat);
                const lon = parseFloat(res.data.lon);
                this._placeMarker(L.latLng(lat, lon), {
                    recenter: true,
                    withRoute: true,
                    skipReverse: true,
                });

                const displayName = String(res.data.display_name || '').split(',').slice(0, 3).join(',');
                this._setGeocodeStatus(
                    '<i class="fas fa-map-marker-alt text-success"></i> '
                    + 'Koordinat: <strong>' + lat.toFixed(7) + ', ' + lon.toFixed(7) + '</strong> '
                    + '<span class="text-muted">(' + displayName + ')</span>'
                );
            } else {
                this._setGeocodeStatus(
                    '<i class="fas fa-exclamation-triangle text-warning"></i> '
                    + (res.message || 'Koordinat tidak ditemukan. Koordinat sebelumnya dipertahankan.')
                );
            }
        } catch (err) {
            console.error('geocodeDomisili:', err);
            this._setGeocodeStatus(
                '<i class="fas fa-exclamation-triangle text-warning"></i> Gagal mengambil koordinat (cek koneksi)'
            );
        }
    },

    async loadProvinsi(type = 'lahir') {
        const selectId = type === 'lahir' ? 'provinsi_lahir' : 'provinsi_domisili_code';
        const select = document.getElementById(selectId);
        if (!select) return;
        try {
            const response = await Api.get('/api/locations/provinsi');
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Provinsi —</option>';
                response.data.forEach(item => {
                    // Set value to NAME for form submission, data-code to CODE for API calls
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error(`Error loading provinsi (${type}):`, error);
        }
    },

    async loadKabupaten(provinceCode, type = 'lahir') {
        const selectId = type === 'lahir' ? 'kabupaten_lahir' : 'kota_domisili_code';
        const select = document.getElementById(selectId);
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/kabupaten/${provinceCode}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Kabupaten —</option>';
                response.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error(`Error loading kabupaten (${type}):`, error);
        }
    },

    async loadKecamatan(regencyCode, type = 'lahir') {
        const selectId = type === 'lahir' ? 'kecamatan_lahir' : 'kecamatan_domisili_code';
        const select = document.getElementById(selectId);
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/kecamatan/${regencyCode}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Kecamatan —</option>';
                response.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error(`Error loading kecamatan (${type}):`, error);
        }
    },

    async loadDesa(districtCode, type = 'lahir') {
        const selectId = type === 'lahir' ? 'desa_lahir' : 'desa_domisili_code';
        const select = document.getElementById(selectId);
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/desa/${districtCode}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Desa —</option>';
                response.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error(`Error loading desa (${type}):`, error);
        }
    },

    clearSelect(selectEl, placeholder) {
        if (selectEl) {
            selectEl.innerHTML = `<option value="">${placeholder}</option>`;
        }
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => PpdbRegisterModule.init());
