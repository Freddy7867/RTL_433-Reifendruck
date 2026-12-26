<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reifendruck</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            font-family: Arial, sans-serif;
        }

        img {
            width: 250px;
            height: 455px;
            transform: rotate(180deg);
        }

        .data-container {
            position: absolute;
            display: flex;
            flex-direction: column;
            gap: 5px;
            padding: 10px;
        }

        .data-container.VL { top: 0; left: 0; }
        .data-container.VR { top: 0; right: 0; }
        .data-container.HL { bottom: 0; left: 0; }
        .data-container.HR { bottom: 0; right: 0; }

        #status {
            position: absolute;
            left: 50%;
            bottom: 5px;
            transform: translateX(-50%);
            font-size: 12px;
            opacity: 0.7;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div><img src="Auto.jpg" alt="Auto"></div>

    <div class="data-container VL" id="VL-container">Suche Daten...</div>
    <div class="data-container VR" id="VR-container">Suche Daten...</div>
    <div class="data-container HL" id="HL-container">Suche Daten...</div>
    <div class="data-container HR" id="HR-container">Suche Daten...</div>
    <div id="status">Starte...</div>

    <script>
        const containers = ['VL', 'VR', 'HL', 'HR'];
        const statusEl = document.getElementById('status');
        let requestRunning = false;
        let controller = null;

        function setStatus(text) {
            statusEl.textContent = text;
        }

        function updateContainers(data) {
            containers.forEach((id) => {
                const el = document.getElementById(id + '-container');
                if (data && data[id] && data[id].length > 0) {
                    el.innerHTML = data[id][0];
                }
            });
        }

        async function updateData() {
            if (requestRunning) {
                return; // keine überlappenden Requests
            }

            requestRunning = true;
            controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 45000);

            try {
                setStatus('Aktualisiere...');
                const response = await fetch('get_data_fixed.php?ts=' + Date.now(), {
                    cache: 'no-store',
                    signal: controller.signal
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const payload = await response.json();
                const data = payload.data || payload; // Fallback, falls alter Endpoint genutzt wird
                updateContainers(data);

                const time = new Date((payload.updated_at || Date.now() / 1000) * 1000).toLocaleTimeString('de-DE');
                setStatus((payload.cached ? 'Cache' : 'Live') + ' · ' + time);
            } catch (error) {
                setStatus('Keine neuen Daten, alte Werte bleiben stehen');
            } finally {
                clearTimeout(timeout);
                requestRunning = false;
            }
        }

        updateData();
        // rtl_433 läuft 30 Sekunden. Daher nicht alle 10 Sekunden neu starten.
        setInterval(updateData, 35000);
    </script>
</body>
</html>
