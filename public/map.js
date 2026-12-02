'use strict';
const statusText = document.querySelector('#trip-status');
const etaText = document.querySelector('#stop-eta');
const etaStop = document.querySelector('#eta-stop');
const trip = JSON.parse(document.querySelector('#trip-data').textContent);

if (window.L) {
    const map = L.map('map', {scrollWheelZoom: false});
    const routeBounds = L.latLngBounds(trip.points);
    const fit = () => map.fitBounds(routeBounds, {padding: [24, 24], maxZoom: 17});
    fit();
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).on('tileerror', () => {
        document.querySelector('#map').setAttribute('aria-label', 'Itinerário. Parte do mapa de ruas está indisponível.');
    }).addTo(map);

    const cumulative = [0];
    for (let index = 1; index < trip.points.length; index += 1) {
        cumulative.push(cumulative[index - 1] + map.distance(trip.points[index - 1], trip.points[index]));
    }
    const stopIndexes = [0];
    for (const stop of trip.stops.slice(1, -1)) {
        const start = stopIndexes.at(-1);
        let best = start;
        let distance = Infinity;
        for (let index = start; index < trip.points.length; index += 1) {
            const candidate = map.distance([stop.lat, stop.lng], trip.points[index]);
            if (candidate < distance) { best = index; distance = candidate; }
        }
        stopIndexes.push(best);
    }
    stopIndexes.push(trip.points.length - 1);

    const colors = {low: '#08796c', attention: '#aa4518', unknown: '#46566b'};
    for (let index = 0; index < stopIndexes.length - 1; index += 1) {
        const segment = trip.points.slice(stopIndexes[index], stopIndexes[index + 1] + 1);
        L.polyline(segment, {color: 'white', weight: 10, interactive: false, noClip: false}).addTo(map);
        L.polyline(segment, {color: colors[trip.stops[index].risk], weight: 6, interactive: false}).addTo(map);
    }
    trip.stops.forEach((stop, index) => {
        const label = document.createElement('span');
        label.textContent = stop.name;
        const isTerminal = stop.terminal === true;
        L.marker([stop.lat, stop.lng], {
            icon: L.divIcon({
                className: isTerminal ? 'map-stop map-terminal' : 'map-stop',
                html: isTerminal ? 'T' : String(index + 1),
                iconSize: isTerminal ? [32, 32] : [24, 24],
            }),
            title: stop.name,
            zIndexOffset: isTerminal ? 200 : 0,
        }).bindTooltip(label).addTo(map);
    });

    const bus = L.marker(trip.points[0], {
        icon: L.divIcon({className: 'map-bus', html: '🚌', iconSize: [36, 36]}),
        zIndexOffset: 1000,
        title: 'Ônibus simulado',
    }).addTo(map);
    const lat = document.querySelector('#lat');
    const lng = document.querySelector('#lng');
    const play = document.querySelector('#play');
    const duration = (trip.simulationSeconds ?? 15) * 1000;
    let elapsed = 0;
    let previousTime = null;
    let frame;
    let running = true;

    function renderEta(traveled) {
        const remaining = cumulative[stopIndexes[Number(etaStop.value)]] - traveled;
        let label;
        if (Math.abs(remaining) <= 1) {
            label = 'Ônibus na parada (simulação).';
        } else if (remaining < 0) {
            label = 'Ônibus já passou por esta parada nesta viagem.';
        } else {
            const seconds = Math.ceil(remaining / cumulative.at(-1) * duration / 1000);
            label = `Chegada simulada em ${seconds} s${running ? '.' : ' · viagem pausada.'}`;
        }
        if (etaText.textContent !== label) etaText.textContent = label;
    }

    function render() {
        const traveled = cumulative.at(-1) * elapsed / duration;
        const next = cumulative.findIndex(distance => distance > traveled);
        let position = trip.points.at(-1);
        if (next > 0) {
            const start = trip.points[next - 1];
            const end = trip.points[next];
            const fraction = (traveled - cumulative[next - 1]) / (cumulative[next] - cumulative[next - 1]);
            position = start.map((coordinate, index) => coordinate + (end[index] - coordinate) * fraction);
        }
        bus.setLatLng(position);
        if (lat && lng) { lat.value = position[0]; lng.value = position[1]; }
        const nextStop = stopIndexes.findIndex(index => cumulative[index] > traveled);
        const label = nextStop < 0 ? 'Ônibus no destino simulado.' :
            `Próxima parada · ${trip.stops[nextStop].name} · ${Math.ceil((cumulative[stopIndexes[nextStop]] - traveled) / cumulative.at(-1) * duration / 1000)} s (simulação)`;
        if (statusText.textContent !== label) statusText.textContent = label;
        renderEta(traveled);
    }
    function tick(time) {
        if (!running) return;
        if (previousTime !== null) elapsed = Math.min(duration, elapsed + time - previousTime);
        previousTime = time;
        render();
        if (elapsed < duration) frame = requestAnimationFrame(tick);
        else { running = false; play.textContent = 'Reproduzir'; }
    }
    function start(reset) {
        cancelAnimationFrame(frame);
        if (reset) elapsed = 0;
        previousTime = null;
        running = true;
        play.textContent = 'Pausar';
        render();
        frame = requestAnimationFrame(tick);
    }
    play.addEventListener('click', () => {
        if (running) {
            running = false;
            cancelAnimationFrame(frame);
            play.textContent = 'Retomar';
            render();
        } else start(elapsed >= duration);
    });
    document.querySelector('#restart').addEventListener('click', () => start(true));
    document.querySelector('#fit').addEventListener('click', fit);
    etaStop.addEventListener('change', render);
    start(true);
} else {
    statusText.textContent = 'Mapa indisponível. Consulte a lista de paradas.';
    etaText.textContent = 'Previsão indisponível.';
    etaStop.disabled = true;
    document.querySelectorAll('.map-footer button').forEach(button => { button.disabled = true; });
}
