(function () {
    'use strict';

    var apiBase = '../../api/';
    var latestUrl = apiBase + 'latest.php';
    var historyUrl = apiBase + 'history.php';
    var message = document.getElementById('feeder-message');
    var statusPill = document.getElementById('feeder-status-pill');
    var feedButton = document.getElementById('feed-now-button');
    var alarmForm = document.getElementById('alarm-form');
    var alarmList = document.getElementById('alarm-list');
    var historyList = document.getElementById('feeder-history');
    var alertBanner = document.getElementById('monitoring-alert');
    var alertText = document.getElementById('monitoring-alert-text');
    var alertDismiss = document.getElementById('monitoring-alert-dismiss');
    var toast = document.getElementById('monitoring-toast');
    var rangeSelect = document.getElementById('history-range');
    var sensorTimer = null;
    var chartTimer = null;
    var feederTimer = null;
    var alarmTimer = null;
    var lastKnownAt = null;
    var sensorInFlight = false;
    var feederInFlight = false;
    var historyPromise = null;
    var historyRangeInFlight = null;
    var currentAlertKey = '';
    var dismissedAlertKey = '';
    var toastTimer = null;
    var currentRange = '5m';
    var charts = {};
    var componentStates = {
        device: null,
        dht11: null,
        ph_sensor: null,
        feeder: null
    };
    var recoveryPolls = {
        device: 0,
        dht11: 0,
        ph_sensor: 0,
        feeder: 0
    };
    var metricConfig = {
        ph: {
            label: 'Water pH',
            valueId: 'ph-value',
            statusId: 'ph-status',
            updatedId: 'ph-updated',
            minId: 'ph-min',
            avgId: 'ph-avg',
            maxId: 'ph-max',
            chartId: 'ph-chart',
            unit: 'pH',
            color: '--monitor-ph',
            safe: [6.5, 8],
            yMin: 0,
            yMax: 14,
            digits: 2,
            component: 'ph_sensor'
        },
        humidity: {
            label: 'Humidity',
            valueId: 'humidity-reading',
            statusId: 'humidity-status',
            updatedId: 'humidity-updated',
            minId: 'humidity-min',
            avgId: 'humidity-avg',
            maxId: 'humidity-max',
            chartId: 'humidity-chart',
            unit: '%',
            color: '--monitor-humidity',
            safe: [40, 70],
            yMin: 0,
            yMax: 100,
            digits: 1,
            component: 'dht11'
        },
        temperature: {
            label: 'Temperature',
            valueId: 'temperature-reading',
            statusId: 'temperature-status',
            updatedId: 'temperature-updated',
            minId: 'temperature-min',
            avgId: 'temperature-avg',
            maxId: 'temperature-max',
            chartId: 'temperature-chart',
            unit: '°C',
            color: '--monitor-temperature',
            safe: [24, 28],
            yMin: 15,
            yMax: 35,
            digits: 1,
            component: 'dht11'
        }
    };

    function fetchJson(url, options) {
        var controller = new AbortController();
        var timeout = window.setTimeout(function () {
            controller.abort();
        }, 8000);
        var requestOptions = Object.assign({}, options || {}, {
            cache: 'no-store',
            signal: controller.signal
        });

        return fetch(url, requestOptions).then(function (response) {
            if (!response.ok) {
                var serverError = new Error('Server returned HTTP ' + response.status + '.');
                serverError.type = 'server';
                serverError.status = response.status;
                throw serverError;
            }
            return response.json().catch(function () {
                var badDataError = new Error('The server response was not valid JSON.');
                badDataError.type = 'bad_data';
                throw badDataError;
            });
        }).catch(function (error) {
            if (error.type) {
                throw error;
            }
            if (error.name === 'AbortError') {
                var timeoutError = new Error('The server request timed out.');
                timeoutError.type = 'timeout';
                throw timeoutError;
            }
            var networkError = new Error('Cannot reach the server.');
            networkError.type = 'network';
            throw networkError;
        }).finally(function () {
            window.clearTimeout(timeout);
        });
    }

    function formatTime(value) {
        if (!value) {
            return 'No alarm';
        }
        var parts = String(value).split(':');
        var hours = Number(parts[0]);
        var minutes = parts[1] || '00';
        var suffix = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12 || 12;
        return String(hours).padStart(2, '0') + ':' + minutes + ' ' + suffix;
    }

    function formatDateTime(value) {
        if (!value) {
            return 'Not yet';
        }
        var dateValue = String(value).replace(' ', 'T');
        if (!/[zZ]|[+-]\d{2}:\d{2}$/.test(dateValue)) {
            dateValue += '+08:00';
        }
        var date = new Date(dateValue);
        return isNaN(date.getTime()) ? String(value) : new Intl.DateTimeFormat('en-PH', {
            timeZone: 'Asia/Manila',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        }).format(date);
    }

    function ageLabel(age) {
        if (age === null || age === undefined || !isFinite(Number(age))) {
            return 'No data yet';
        }
        var seconds = Math.max(0, Math.floor(Number(age)));
        if (seconds < 60) {
            return seconds + 's ago';
        }
        var minutes = Math.floor(seconds / 60);
        return minutes + ' min ago';
    }

    function showToast(text) {
        if (!toast) {
            return;
        }
        toast.textContent = text;
        toast.hidden = false;
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            toast.hidden = true;
        }, 5000);
    }

    function showMessage(text, isError) {
        if (!message) {
            return;
        }
        message.textContent = text || '';
        message.classList.toggle('is-error', Boolean(isError));
        message.classList.toggle('is-success', Boolean(text) && !isError);
    }

    function setReadingStatus(element, label, className) {
        if (!element) {
            return;
        }
        element.className = 'reading-status ' + className;
        element.textContent = label;
    }

    function updateHealthChip(id, state, label, icon) {
        var chip = document.getElementById(id);
        if (!chip) {
            return;
        }
        chip.className = 'health-chip health-' + state;
        chip.querySelector('span:first-child').textContent = icon;
        chip.querySelector('[data-health-label]').textContent = label;
    }

    function setDeviceStatus(online, age) {
        var deviceStatus = document.getElementById('device-status');
        var updated = document.getElementById('device-updated');
        if (!deviceStatus) {
            return;
        }
        deviceStatus.classList.toggle('status-offline', !online);
        deviceStatus.querySelector('strong').textContent = online ? 'Device online' : 'Device offline';
        if (updated) {
            updated.textContent = age === null || age === undefined
                ? (lastKnownAt ? 'Last server update ' + formatDateTime(lastKnownAt) : 'Waiting for data')
                : 'Heartbeat ' + ageLabel(age);
        }
    }

    function stableComponentStatus(name, rawStatus) {
        var previous = componentStates[name];
        if (rawStatus === 'ok') {
            if (previous === 'stale' || previous === 'offline') {
                recoveryPolls[name] += 1;
                if (recoveryPolls[name] < 2) {
                    return previous;
                }
                componentStates[name] = 'ok';
                recoveryPolls[name] = 0;
                showToast(name === 'ph_sensor' ? 'pH sensor is back online.' :
                    (name === 'dht11' ? 'Temperature and humidity sensor is back online.' :
                        (name === 'device' ? 'Device is back online.' : 'Feeder is back online.')));
                return 'ok';
            }
            componentStates[name] = 'ok';
            recoveryPolls[name] = 0;
            return 'ok';
        }
        recoveryPolls[name] = 0;
        if (rawStatus === 'stale' || rawStatus === 'offline') {
            componentStates[name] = rawStatus;
            return rawStatus;
        }
        if (previous === null) {
            componentStates[name] = rawStatus || 'no_data';
        }
        return componentStates[name] || rawStatus || 'no_data';
    }

    function componentStatus(data, name, fallbackAge) {
        if (data.components && data.components[name] && typeof data.components[name].status === 'string') {
            return data.components[name].status;
        }
        if (fallbackAge === null || fallbackAge === undefined) {
            return 'no_data';
        }
        if (name === 'device' || name === 'feeder') {
            return Number(fallbackAge) <= 5 ? 'ok' : 'offline';
        }
        return Number(fallbackAge) <= 10 ? 'ok' : 'stale';
    }

    function finiteOrNull(value) {
        return value !== null && value !== undefined && value !== '' && isFinite(Number(value))
            ? Number(value)
            : null;
    }

    function valueStatus(value, config) {
        if (value === null) {
            return ['No data', 'status-offline'];
        }
        if (value < config.safe[0] || value > config.safe[1]) {
            var danger = config.label === 'Water pH'
                ? value < 6 || value > 8.5
                : (config.label === 'Humidity' ? value < 30 || value > 80 : value < 22 || value > 30);
            return danger ? ['! Danger', 'status-danger'] : ['! Warning', 'status-warning'];
        }
        return ['✓ Normal', 'status-good'];
    }

    function renderMetric(metric, data, deviceOffline) {
        try {
            var config = metricConfig[metric];
            var value = finiteOrNull(data[metric]);
            var age = finiteOrNull(data[metric + '_age']);
            var statusElement = document.getElementById(config.statusId);
            var valueElement = document.getElementById(config.valueId);
            var updatedElement = document.getElementById(config.updatedId);
            var conditionElement = document.getElementById(metric + '-condition');
            var localComponent = metric === 'ph' ? componentStates.ph_sensor : componentStates.dht11;
            var isNoData = value === null || (localComponent === 'no_data' && age === null);

            if (valueElement) {
                valueElement.textContent = value === null ? 'No data' : value.toFixed(config.digits);
            }
            if (deviceOffline) {
                setReadingStatus(statusElement, '— Waiting for device', 'status-offline');
            } else if (isNoData || localComponent === 'stale' || localComponent === 'offline') {
                setReadingStatus(statusElement, '— No data', 'status-offline');
            } else {
                var status = valueStatus(value, config);
                setReadingStatus(statusElement, status[0], status[1]);
            }

            if (updatedElement) {
                updatedElement.textContent = value === null
                    ? 'Waiting for first reading'
                    : ((deviceOffline || localComponent === 'stale' || localComponent === 'offline')
                        ? 'Last reading ' + ageLabel(age)
                        : 'Updated ' + ageLabel(age));
            }
            if (conditionElement) {
                if (deviceOffline || isNoData || localComponent === 'stale' || localComponent === 'offline') {
                    conditionElement.textContent = 'Waiting for data';
                    conditionElement.className = 'monitor-text-container';
                } else if (value < config.safe[0]) {
                    conditionElement.textContent = 'Warning';
                    conditionElement.className = 'monitor-text-container bg-danger';
                } else if (value > config.safe[1]) {
                    conditionElement.textContent = 'Too much';
                    conditionElement.className = 'monitor-text-container bg-warning text-dark';
                } else {
                    conditionElement.textContent = 'Good';
                    conditionElement.className = 'monitor-text-container bg-success';
                }
            }
            if (metric === 'ph' && value !== null) {
                var marker = document.getElementById('ph-marker');
                if (marker) {
                    marker.style.left = (Math.max(0, Math.min(14, value)) / 14 * 100) + '%';
                }
            }
        } catch (error) {
            console.error('Could not render ' + metric + ' card:', error);
            showToast('A ' + metric + ' reading could not be displayed.');
        }
    }

    function renderAlert(data, states, deviceAge) {
        if (!alertBanner || !alertText) {
            return;
        }
        var issueKey = '';
        var text = '';
        if (states.device === 'offline') {
            issueKey = 'device-offline';
            text = 'Device offline (last contact ' + ageLabel(deviceAge) + '). Check power and Wi-Fi.';
        } else {
            var issues = [];
            var dhtAge = data.components && data.components.dht11 ? data.components.dht11.age_seconds : null;
            var phAge = data.components && data.components.ph_sensor ? data.components.ph_sensor.age_seconds : data.ph_age;
            if (states.dht11 === 'stale') {
                issues.push('Temperature and humidity sensor is not sending data (last reading ' +
                    ageLabel(dhtAge) + '). Check the sensor wiring.');
            }
            if (states.ph_sensor === 'stale') {
                issues.push('pH sensor is not sending data (last reading ' +
                    ageLabel(phAge) + '). Check the probe and module wiring.');
            }
            if (issues.length) {
                issueKey = 'sensors-' + [states.dht11, states.ph_sensor].join('-');
                var working = [];
                if (states.dht11 === 'ok') {
                    working.push('Temperature and humidity');
                }
                if (states.ph_sensor === 'ok') {
                    working.push('pH');
                }
                if (states.feeder === 'ok') {
                    working.push('the feeder');
                }
                var workingText = '';
                if (working.length === 1) {
                    workingText = ' ' + working[0] + ' is working normally.';
                } else if (working.length === 2) {
                    workingText = ' ' + working[0] + ' and ' + working[1] + ' are working normally.';
                } else if (working.length > 2) {
                    workingText = ' ' + working.slice(0, -1).join(', ') + ', and ' +
                        working[working.length - 1] + ' are working normally.';
                }
                text = issues.join(' ') + workingText;
            }
        }

        if (!issueKey) {
            currentAlertKey = '';
            dismissedAlertKey = '';
            alertBanner.hidden = true;
            return;
        }
        currentAlertKey = issueKey;
        alertText.textContent = text;
        alertBanner.hidden = dismissedAlertKey === issueKey;
    }

    function renderSensors(data) {
        if (!data || typeof data !== 'object') {
            var invalid = new Error('Latest sensor response was not an object.');
            invalid.type = 'bad_data';
            throw invalid;
        }
        lastKnownAt = new Date();
        var components = data.components || {};
        var rawDevice = componentStatus(data, 'device', data.age_seconds);
        var device = stableComponentStatus('device', rawDevice);
        var temperatureAge = finiteOrNull(data.temperature_age);
        var humidityAge = finiteOrNull(data.humidity_age);
        var dhtFallbackAge = temperatureAge === null && humidityAge === null
            ? null
            : Math.max(temperatureAge === null ? 0 : temperatureAge, humidityAge === null ? 0 : humidityAge);
        var dht = stableComponentStatus('dht11', componentStatus(data, 'dht11', dhtFallbackAge));
        var ph = stableComponentStatus('ph_sensor', componentStatus(data, 'ph_sensor', data.ph_age));
        var feeder = stableComponentStatus('feeder', componentStatus(data, 'feeder', data.age_seconds));
        var states = { device: device, dht11: dht, ph_sensor: ph, feeder: feeder };
        var deviceOffline = device === 'offline';
        var deviceAge = components.device ? components.device.age_seconds : data.age_seconds;

        setDeviceStatus(!deviceOffline, deviceAge);
        updateHealthChip('health-device', deviceOffline ? 'problem' : 'ok',
            deviceOffline ? 'Offline' : 'Online', deviceOffline ? '!' : '✓');
        updateHealthChip('health-dht11', deviceOffline ? 'waiting' : (dht === 'ok' ? 'ok' : (dht === 'stale' ? 'problem' : 'waiting')),
            deviceOffline ? 'Waiting' : (dht === 'ok' ? 'Online' : (dht === 'stale' ? 'Not reporting' : 'No data')),
            deviceOffline ? '…' : (dht === 'ok' ? '✓' : (dht === 'stale' ? '!' : '…')));
        updateHealthChip('health-ph', deviceOffline ? 'waiting' : (ph === 'ok' ? 'ok' : (ph === 'stale' ? 'problem' : 'waiting')),
            deviceOffline ? 'Waiting' : (ph === 'ok' ? 'Online' : (ph === 'stale' ? 'Not reporting' : 'No data')),
            deviceOffline ? '…' : (ph === 'ok' ? '✓' : (ph === 'stale' ? '!' : '…')));
        updateHealthChip('health-feeder', deviceOffline ? 'waiting' : (feeder === 'ok' ? 'ok' : 'problem'),
            deviceOffline ? 'Waiting' : (feeder === 'ok' ? 'Online' : 'Offline'),
            deviceOffline ? '…' : (feeder === 'ok' ? '✓' : '!'));

        renderMetric('ph', data, deviceOffline);
        renderMetric('humidity', data, deviceOffline);
        renderMetric('temperature', data, deviceOffline);
        renderAlert(data, states, deviceAge);
    }

    function showServerError(error) {
        var timeLabel = lastKnownAt ? formatDateTime(lastKnownAt) : 'not available';
        currentAlertKey = 'server-unreachable';
        alertText.textContent = lastKnownAt
            ? 'Cannot reach the server, showing the last known data from ' + timeLabel + '.'
            : 'Cannot reach the server. No sensor data has been loaded yet.';
        alertBanner.hidden = dismissedAlertKey === currentAlertKey;
        console.error('Monitoring request failed (' + (error.type || 'unknown') + '):', error);
    }

    function pollSensors() {
        if (document.hidden || sensorTimer !== null || sensorInFlight) {
            return;
        }
        sensorInFlight = true;
        var nextDelay = 1000;
        fetchJson(latestUrl).then(function (data) {
            renderSensors(data);
        }).catch(function (error) {
            if (error.type === 'bad_data') {
                showToast(error.message);
            } else {
                showServerError(error);
            }
            nextDelay = 5000;
        }).finally(function () {
            sensorInFlight = false;
            if (!document.hidden) {
                sensorTimer = window.setTimeout(function () {
                    sensorTimer = null;
                    pollSensors();
                }, nextDelay);
            }
        });
    }

    function formatAxisTime(timestamp, range) {
        var date = new Date(Number(timestamp) * 1000);
        var options = range === '5m'
            ? { hour: '2-digit', minute: '2-digit', second: '2-digit' }
            : (range === '1h'
                ? { hour: '2-digit', minute: '2-digit' }
                : { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
        return new Intl.DateTimeFormat('en-PH', Object.assign({ timeZone: 'Asia/Manila' }, options)).format(date);
    }

    function cssColor(name) {
        return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    }

    function rgbaFromHex(hex, alpha) {
        var clean = hex.replace('#', '');
        if (clean.length !== 6) {
            return 'rgba(37, 99, 235, ' + alpha + ')';
        }
        var red = parseInt(clean.slice(0, 2), 16);
        var green = parseInt(clean.slice(2, 4), 16);
        var blue = parseInt(clean.slice(4, 6), 16);
        return 'rgba(' + red + ', ' + green + ', ' + blue + ', ' + alpha + ')';
    }

    function createSafeBandPlugin(metric, config) {
        return {
            id: 'safe-range-' + metric,
            beforeDatasetsDraw: function (chart) {
                var y = chart.scales.y;
                var area = chart.chartArea;
                if (!y || !area) {
                    return;
                }
                var top = y.getPixelForValue(config.safe[1]);
                var bottom = y.getPixelForValue(config.safe[0]);
                var context = chart.ctx;
                context.save();
                context.fillStyle = rgbaFromHex(cssColor('--brand-secondary'), 0.12);
                context.fillRect(area.left, top, area.right - area.left, bottom - top);
                context.restore();
            }
        };
    }

    function destroyCharts() {
        Object.keys(charts).forEach(function (metric) {
            if (charts[metric]) {
                charts[metric].destroy();
                charts[metric] = null;
            }
        });
    }

    function renderChart(metric, points, range, updateExisting) {
        try {
            var config = metricConfig[metric];
            var canvas = document.getElementById(config.chartId);
            if (!canvas || !window.Chart) {
                throw new Error('Chart.js or chart canvas is unavailable.');
            }
            var labels = points.map(function (point) {
                return formatAxisTime(point.t, range);
            });
            var values = points.map(function (point) {
                var value = finiteOrNull(point[metric]);
                return { x: value === null ? null : value, t: Number(point.t) };
            });
            var color = cssColor(config.color);
            if (updateExisting && charts[metric]) {
                charts[metric].data.labels = labels;
                charts[metric].data.datasets[0].data = values.map(function (point) { return point.x; });
                charts[metric].$pointTimes = values.map(function (point) { return point.t; });
                charts[metric].update('none');
                return;
            }
            var chart = new Chart(canvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: config.label,
                        data: values.map(function (point) { return point.x; }),
                        borderColor: color,
                        backgroundColor: color,
                        borderWidth: 2,
                        pointRadius: range === '5m' ? 1.5 : 0,
                        pointHoverRadius: 4,
                        tension: 0.18,
                        spanGaps: false,
                        fill: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    interaction: { intersect: false, mode: 'index' },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function (items) {
                                    if (!items.length) {
                                        return '';
                                    }
                                    var index = items[0].dataIndex;
                                    return formatAxisTime(chart.$pointTimes[index], range);
                                },
                                label: function (context) {
                                    return config.label + ': ' +
                                        (context.parsed.y === null ? 'No data' : context.parsed.y.toFixed(config.digits) + ' ' + config.unit);
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: cssColor('--brand-muted'),
                                autoSkip: true,
                                maxTicksLimit: 6,
                                maxRotation: 0,
                                minRotation: 0,
                                font: { size: 10 }
                            }
                        },
                        y: {
                            min: config.yMin,
                            max: config.yMax,
                            grid: { color: rgbaFromHex(cssColor('--brand-border'), 0.7) },
                            ticks: {
                                color: cssColor('--brand-muted'),
                                maxTicksLimit: 6,
                                font: { size: 11 }
                            }
                        }
                    }
                },
                plugins: [createSafeBandPlugin(metric, config)]
            });
            chart.$pointTimes = values.map(function (point) { return point.t; });
            charts[metric] = chart;
        } catch (error) {
            console.error('Could not render ' + metric + ' chart:', error);
            showToast('The ' + metric + ' chart could not be displayed.');
        }
    }

    function renderStats(stats) {
        Object.keys(metricConfig).forEach(function (metric) {
            try {
                var config = metricConfig[metric];
                var values = stats && stats[metric] ? stats[metric] : {};
                [['min', config.minId], ['avg', config.avgId], ['max', config.maxId]].forEach(function (entry) {
                    var element = document.getElementById(entry[1]);
                    var value = finiteOrNull(values[entry[0]]);
                    if (element) {
                        element.textContent = value === null ? '--' : value.toFixed(config.digits);
                    }
                });
            } catch (error) {
                console.error('Could not render ' + metric + ' statistics:', error);
            }
        });
    }

    function loadHistory() {
        if (document.hidden || !window.Chart || !document.getElementById('ph-chart')) {
            return Promise.resolve();
        }
        if (historyPromise) {
            if (historyRangeInFlight !== currentRange) {
                return historyPromise.then(loadHistory);
            }
            return historyPromise;
        }
        var requestedRange = currentRange;
        var request = fetchJson(historyUrl + '?range=' + encodeURIComponent(requestedRange)).then(function (data) {
            if (requestedRange !== currentRange) {
                return;
            }
            if (!data || !Array.isArray(data.points) || data.points.length > 300 || data.range !== requestedRange) {
                var invalid = new Error('History response did not match the expected format.');
                invalid.type = 'bad_data';
                throw invalid;
            }
            renderStats(data.stats);
            Object.keys(metricConfig).forEach(function (metric) {
                renderChart(metric, data.points, requestedRange, true);
            });
        });
        historyRangeInFlight = requestedRange;
        historyPromise = request.finally(function () {
            historyPromise = null;
            historyRangeInFlight = null;
        });
        return historyPromise;
    }

    function scheduleChartPoll(delay) {
        window.clearTimeout(chartTimer);
        chartTimer = window.setTimeout(function () {
            chartTimer = null;
            loadHistory().catch(function (error) {
                console.error('Could not load sensor history:', error);
                showToast(error.message || 'Sensor history is unavailable.');
            }).finally(function () {
                if (!document.hidden) {
                    scheduleChartPoll(currentRange === '5m' || currentRange === '1h' ? 5000 : 30000);
                }
            });
        }, delay);
    }

    function setStatus(state, online) {
        var label = 'Ready';
        var className = 'status-ready';
        if (!online) {
            label = 'Offline';
            className = 'status-offline';
        } else if (state === 'waiting') {
            label = 'Waiting for feeder';
            className = 'status-waiting';
        } else if (state === 'feeding') {
            label = 'Feeding...';
            className = 'status-feeding';
        }
        statusPill.className = 'feeder-status ' + className;
        statusPill.textContent = '';
        var dot = document.createElement('span');
        statusPill.appendChild(dot);
        statusPill.appendChild(document.createTextNode(label));
        feedButton.disabled = !online || state === 'waiting' || state === 'feeding';
    }

    function renderFeederHistory(items) {
        historyList.textContent = '';
        if (!items.length) {
            var empty = document.createElement('div');
            empty.className = 'empty-feeder';
            empty.textContent = 'No feeding history yet.';
            historyList.appendChild(empty);
            return;
        }
        items.forEach(function (item) {
            var row = document.createElement('div');
            row.className = 'history-row';
            var info = document.createElement('div');
            info.className = 'history-info';
            var strong = document.createElement('strong');
            strong.textContent = formatDateTime(item.done_at || item.created_at);
            info.appendChild(strong);
            var badges = document.createElement('div');
            var source = document.createElement('span');
            source.className = 'source-badge';
            source.textContent = item.source === 'schedule' ? 'Alarm' : 'Manual';
            var status = document.createElement('span');
            status.className = 'history-status status-' + (item.status === 'done' ? 'fed' : item.status);
            status.textContent = item.status === 'done' ? 'Fed' : (item.status === 'expired' ? 'Missed' : 'Waiting');
            badges.appendChild(source);
            badges.appendChild(status);
            row.appendChild(info);
            row.appendChild(badges);
            historyList.appendChild(row);
        });
    }

    function renderSchedules(items) {
        alarmList.textContent = '';
        if (!items.length) {
            var empty = document.createElement('div');
            empty.className = 'empty-feeder';
            empty.textContent = 'No alarms set. Add one above.';
            alarmList.appendChild(empty);
            return;
        }
        items.forEach(function (item) {
            var row = document.createElement('div');
            row.className = 'alarm-row';
            var info = document.createElement('div');
            info.className = 'alarm-info';
            var time = document.createElement('strong');
            time.textContent = formatTime(item.feed_time);
            info.appendChild(time);
            var actions = document.createElement('div');
            actions.className = 'alarm-actions';
            var toggleLabel = document.createElement('label');
            toggleLabel.className = 'form-check form-switch mb-0';
            var toggle = document.createElement('input');
            toggle.className = 'form-check-input';
            toggle.type = 'checkbox';
            toggle.checked = Boolean(item.is_enabled);
            toggle.setAttribute('aria-label', 'Enable alarm at ' + formatTime(item.feed_time));
            toggle.addEventListener('change', function () {
                updateSchedule('toggle', item.id);
            });
            toggleLabel.appendChild(toggle);
            var remove = document.createElement('button');
            remove.className = 'alarm-delete';
            remove.type = 'button';
            remove.textContent = 'Delete';
            remove.addEventListener('click', function () {
                if (window.confirm('Delete this alarm?')) {
                    updateSchedule('delete', item.id);
                }
            });
            actions.appendChild(toggleLabel);
            actions.appendChild(remove);
            row.appendChild(info);
            row.appendChild(actions);
            alarmList.appendChild(row);
        });
    }

    function pollFeederStatus() {
        if (document.hidden || feederTimer !== null || feederInFlight) {
            return;
        }
        feederInFlight = true;
        fetchJson(apiBase + 'feeder_status.php').then(function (status) {
            setStatus(status.state, status.online);
            document.getElementById('last-fed').textContent = status.last_fed
                ? formatDateTime(status.last_fed.time) + ' (' + (status.last_fed.source === 'schedule' ? 'Alarm' : 'Manual') + ')'
                : 'No feeding yet';
            document.getElementById('next-feed').textContent = formatTime(status.next_feed);
            renderFeederHistory(Array.isArray(status.history) ? status.history : []);
        }).catch(function (error) {
            setStatus('idle', false);
            showMessage(error.message || 'Feeder service unavailable.', true);
            feederTimer = window.setTimeout(function () {
                feederTimer = null;
                feederInFlight = false;
                pollFeederStatus();
            }, 5000);
        }).finally(function () {
            if (feederTimer === null) {
                feederInFlight = false;
                if (!document.hidden) {
                    feederTimer = window.setTimeout(function () {
                        feederTimer = null;
                        pollFeederStatus();
                    }, 1500);
                }
            }
        });
    }

    function loadSchedules() {
        return fetchJson(apiBase + 'feeder_schedules.php').then(function (result) {
            if (!Array.isArray(result.schedules)) {
                throw new Error('Alarm response was invalid.');
            }
            renderSchedules(result.schedules);
        }).catch(function (error) {
            showMessage(error.message || 'Could not load alarms.', true);
        });
    }

    function scheduleAlarmRefresh() {
        window.clearTimeout(alarmTimer);
        if (document.hidden) {
            return;
        }
        alarmTimer = window.setTimeout(function () {
            alarmTimer = null;
            loadSchedules().finally(scheduleAlarmRefresh);
        }, 10000);
    }

    function refreshAfterAlarmChange() {
        loadSchedules().finally(scheduleAlarmRefresh);
    }

    function updateSchedule(action, id) {
        var data = new FormData();
        data.append('action', action);
        data.append('id', id);
        fetchJson(apiBase + 'feeder_schedules.php', { method: 'POST', body: data })
            .then(function (result) {
                if (!result.ok) {
                    throw new Error(result.error || 'Could not update alarm.');
                }
                showMessage('Alarm updated.', false);
                renderSchedules(result.schedules || []);
                scheduleAlarmRefresh();
            })
            .catch(function (error) {
                showMessage(error.message, true);
                refreshAfterAlarmChange();
            });
    }

    if (alertDismiss) {
        alertDismiss.addEventListener('click', function () {
            dismissedAlertKey = currentAlertKey;
            alertBanner.hidden = true;
        });
    }

    if (feedButton) {
        feedButton.addEventListener('click', function () {
        if (!window.confirm('Feed the fish now?')) {
            return;
        }
        feedButton.disabled = true;
        fetchJson(apiBase + 'feeder_feed_now.php', { method: 'POST' })
            .then(function (result) {
                if (!result.ok) {
                    throw new Error(result.error || 'Could not start feeding.');
                }
                showMessage('Feed command queued.', false);
                pollFeederStatus();
            })
            .catch(function (error) {
                showMessage(error.message, true);
                pollFeederStatus();
            });
        });
    }

    if (alarmForm) {
        alarmForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var data = new FormData(alarmForm);
        data.append('action', 'add');
        fetchJson(apiBase + 'feeder_schedules.php', { method: 'POST', body: data })
            .then(function (result) {
                if (!result.ok) {
                    throw new Error(result.error || 'Could not add alarm.');
                }
                alarmForm.reset();
                showMessage('Alarm added.', false);
                renderSchedules(result.schedules || []);
                scheduleAlarmRefresh();
            })
            .catch(function (error) {
                showMessage(error.message, true);
                refreshAfterAlarmChange();
            });
        });
    }

    if (rangeSelect) {
        rangeSelect.addEventListener('change', function () {
            currentRange = rangeSelect.value;
            destroyCharts();
            window.clearTimeout(chartTimer);
            chartTimer = null;
            loadHistory().then(function () {
                scheduleChartPoll(currentRange === '5m' || currentRange === '1h' ? 5000 : 30000);
            }).catch(function (error) {
                showToast(error.message || 'Sensor history is unavailable.');
                scheduleChartPoll(5000);
            });
        });
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            window.clearTimeout(sensorTimer);
            window.clearTimeout(chartTimer);
            window.clearTimeout(feederTimer);
            window.clearTimeout(alarmTimer);
            sensorTimer = null;
            chartTimer = null;
            feederTimer = null;
            alarmTimer = null;
            return;
        }
        pollSensors();
        if (document.getElementById('ph-chart')) {
            loadHistory().catch(function (error) {
                showToast(error.message || 'Sensor history is unavailable.');
            }).finally(function () {
                scheduleChartPoll(currentRange === '5m' || currentRange === '1h' ? 5000 : 30000);
            });
        }
        if (feedButton) {
            pollFeederStatus();
            loadSchedules().finally(scheduleAlarmRefresh);
        }
    });

    document.addEventListener('aquatica:chart-ready', function () {
        if (!document.getElementById('ph-chart')) {
            return;
        }
        destroyCharts();
        loadHistory().catch(function (error) {
            showToast(error.message || 'Sensor history is unavailable.');
        });
    });
    document.addEventListener('aquatica:chart-error', function () {
        if (!document.getElementById('ph-chart')) {
            return;
        }
        showToast('Charts could not load. Check the local Chart.js file or internet connection.');
    });

    window.addEventListener('error', function () {
        showToast('A page component encountered an error. Monitoring will continue.');
    });
    window.addEventListener('unhandledrejection', function () {
        showToast('A background request failed. The page will keep trying.');
    });

    pollSensors();
    if (document.getElementById('ph-chart')) {
        loadHistory().catch(function (error) {
            showToast(error.message || 'Sensor history is unavailable.');
        }).finally(function () {
            scheduleChartPoll(currentRange === '5m' || currentRange === '1h' ? 5000 : 30000);
        });
    }
    if (feedButton) {
        pollFeederStatus();
        loadSchedules().finally(scheduleAlarmRefresh);
    }
}());
