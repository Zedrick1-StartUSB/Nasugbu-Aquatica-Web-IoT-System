<header class="device-header">
    <div>
        <p class="welcome-label">LIVE DEVICE MONITORING</p>
        <h1>Water monitoring</h1>
        <p class="page-subtitle">Live readings and history from the aquarium sensors.</p>
    </div>
    <div class="device-status status-offline" id="device-status" aria-live="polite">
        <span aria-hidden="true"></span>
        <strong>Loading device status</strong>
        <small id="device-updated">Waiting for data</small>
    </div>
</header>

<section class="health-strip" aria-label="System health">
    <h2>System health</h2>
    <div class="health-chip health-waiting" id="health-device"><span aria-hidden="true">…</span><strong>Device</strong><span data-health-label>Loading</span></div>
    <div class="health-chip health-waiting" id="health-dht11"><span aria-hidden="true">…</span><strong>Temp &amp; Humidity sensor</strong><span data-health-label>Loading</span></div>
    <div class="health-chip health-waiting" id="health-ph"><span aria-hidden="true">…</span><strong>pH sensor</strong><span data-health-label>Loading</span></div>
    <div class="health-chip health-waiting" id="health-feeder"><span aria-hidden="true">…</span><strong>Feeder</strong><span data-health-label>Loading</span></div>
</section>

<div class="monitoring-alert" id="monitoring-alert" role="alert" hidden>
    <span class="monitoring-alert-icon" aria-hidden="true">!</span>
    <p id="monitoring-alert-text"></p>
    <button class="monitoring-alert-dismiss" id="monitoring-alert-dismiss" type="button" aria-label="Dismiss alert">×</button>
</div>
<div class="monitoring-toast" id="monitoring-toast" role="status" aria-live="polite" hidden></div>

<section class="row g-3 g-xl-4 monitoring-cards" aria-label="Live water and room measurements">
    <div class="col-12 col-md-4">
        <article class="monitor-card ph-card card border-0 h-100" id="ph-card">
            <div class="monitor-top">
                <div class="monitor-icon" aria-hidden="true">pH</div>
                <span class="reading-status status-offline" id="ph-status">— No data</span>
            </div>
            <p class="monitor-label">Water pH</p>
            <div class="reading-value"><span id="ph-value">--</span> <span>pH</span></div>
            <p class="reading-description">Current water acidity · <span id="ph-updated">Waiting for data</span></p>
            <div class="ph-scale" aria-label="pH scale from 0 to 14">
                <div class="ph-scale-track"><span id="ph-marker"></span></div>
                <div class="ph-scale-labels"><span>0</span><span>7</span><span>14</span></div>
            </div>
            <div class="measurement-note"><span class="measurement-note-icon" aria-hidden="true">↔</span><span><small>Safe range</small><strong>6.5–8.0 pH</strong></span></div>
            <div class="reading-stats" aria-label="pH statistics for selected range">
                <span>Min <strong id="ph-min">--</strong></span><span>Avg <strong id="ph-avg">--</strong></span><span>Max <strong id="ph-max">--</strong></span>
            </div>
        </article>
    </div>
    <div class="col-12 col-md-4">
        <article class="monitor-card humidity-card card border-0 h-100" id="humidity-card">
            <div class="monitor-top">
                <div class="monitor-icon" aria-hidden="true">%</div>
                <span class="reading-status status-offline" id="humidity-status">— No data</span>
            </div>
            <p class="monitor-label">Humidity</p>
            <div class="reading-value"><span id="humidity-reading">--</span> <span>%</span></div>
            <p class="reading-description">Ambient air · <span id="humidity-updated">Waiting for data</span></p>
            <div class="measurement-note"><span class="measurement-note-icon" aria-hidden="true">↔</span><span><small>Safe range</small><strong>40–70%</strong></span></div>
            <div class="reading-stats" aria-label="Humidity statistics for selected range">
                <span>Min <strong id="humidity-min">--</strong></span><span>Avg <strong id="humidity-avg">--</strong></span><span>Max <strong id="humidity-max">--</strong></span>
            </div>
        </article>
    </div>
    <div class="col-12 col-md-4">
        <article class="monitor-card temperature-card card border-0 h-100" id="temperature-card">
            <div class="monitor-top">
                <div class="monitor-icon" aria-hidden="true">°C</div>
                <span class="reading-status status-offline" id="temperature-status">— No data</span>
            </div>
            <p class="monitor-label">Water temperature</p>
            <div class="reading-value"><span id="temperature-reading">--</span> <span>°C</span></div>
            <p class="reading-description">Current aquarium temperature · <span id="temperature-updated">Waiting for data</span></p>
            <div class="measurement-note"><span class="measurement-note-icon" aria-hidden="true">↔</span><span><small>Safe range</small><strong>24–28 °C</strong></span></div>
            <div class="reading-stats" aria-label="Temperature statistics for selected range">
                <span>Min <strong id="temperature-min">--</strong></span><span>Avg <strong id="temperature-avg">--</strong></span><span>Max <strong id="temperature-max">--</strong></span>
            </div>
        </article>
    </div>
</section>

<section class="monitoring-charts" aria-labelledby="history-heading">
    <div class="charts-heading">
        <div>
            <h2 id="history-heading">Sensor history</h2>
            <p>Bucketed readings; missing sensor data appears as a gap.</p>
        </div>
        <label for="history-range">Time range</label>
        <select id="history-range" class="form-select" aria-label="Chart time range">
            <option value="5m">Live · 5 minutes</option>
            <option value="1h">1 hour</option>
            <option value="24h">24 hours</option>
            <option value="7d">7 days</option>
        </select>
    </div>
    <div class="row g-3">
        <div class="col-12">
            <article class="chart-panel">
                <h3>Water pH</h3>
                <div class="chart-canvas-wrap"><canvas id="ph-chart" role="img" aria-label="Water pH history chart"></canvas></div>
            </article>
        </div>
        <div class="col-12 col-lg-6">
            <article class="chart-panel">
                <h3>Humidity</h3>
                <div class="chart-canvas-wrap"><canvas id="humidity-chart" role="img" aria-label="Humidity history chart"></canvas></div>
            </article>
        </div>
        <div class="col-12 col-lg-6">
            <article class="chart-panel">
                <h3>Temperature</h3>
                <div class="chart-canvas-wrap"><canvas id="temperature-chart" role="img" aria-label="Temperature history chart"></canvas></div>
            </article>
        </div>
    </div>
</section>

<section class="feeder-section" aria-labelledby="feeder-title">
    <div class="feeder-heading">
        <div>
            <p class="welcome-label">AUTOMATIC FEEDING</p>
            <h2 id="feeder-title">Fish feeder</h2>
        </div>
        <span id="feeder-message" class="feeder-message" role="status" aria-live="polite"></span>
    </div>

    <div class="row g-3 g-xl-4">
        <div class="col-12 col-lg-6">
            <article class="monitor-card feeder-card h-100">
                <div class="monitor-top">
                    <div class="monitor-icon feeder-icon" aria-hidden="true">&#128031;</div>
                    <span id="feeder-status-pill" class="feeder-status status-ready"><span></span>Ready</span>
                </div>
                <p class="monitor-label">Feeder controller</p>
                <div class="feeder-summary">
                    <div><small>Last fed</small><strong id="last-fed">No feeding yet</strong></div>
                    <div><small>Next alarm</small><strong id="next-feed">No alarm</strong></div>
                </div>
                <div class="feeder-control">
                    <button id="feed-now-button" type="button" class="btn feeder-button">Feed now</button>
                </div>
            </article>
        </div>

        <div class="col-12 col-lg-6">
            <article class="monitor-card feeder-card h-100">
                <div class="monitor-top">
                    <div>
                        <p class="monitor-label mb-1">Daily alarms</p>
                        <h3 class="feeder-card-title">Feeding schedule</h3>
                    </div>
                    <div class="monitor-icon feeder-icon" aria-hidden="true">◷</div>
                </div>
                <form id="alarm-form" class="alarm-form">
                    <div>
                        <label for="alarm-time">Time</label>
                        <input id="alarm-time" name="feed_time" type="time" class="form-control" required>
                    </div>
                    <button type="submit" class="btn feeder-button">Add alarm</button>
                </form>
                <div id="alarm-list" class="alarm-list" aria-live="polite"></div>
            </article>
        </div>

        <div class="col-12">
            <article class="monitor-card history-card">
                <div class="monitor-top"><div><p class="monitor-label mb-1">Activity</p><h3 class="feeder-card-title">Feeding history</h3></div></div>
                <div id="feeder-history" class="history-list" aria-live="polite"></div>
            </article>
        </div>
    </div>
</section>
