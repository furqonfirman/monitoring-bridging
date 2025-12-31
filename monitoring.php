<?php

date_default_timezone_set('Asia/Jakarta');

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard Monitoring Bridging BPJS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(to right, #e8f5e9, #f1f8e9);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0 !important;
            width: 100%;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header img {
            width: 100px;
            height: 100px;
            object-fit: contain;
        }

        .dashboard-title {
            font-weight: 800;
            font-size: 2.5rem;
            color: #2e7d32;
            text-align: left;
        }

        .clock-box {
            background: #000;
            color: #00ff33;
            border-radius: 15px;
            box-shadow: 0 0 25px rgba(0, 255, 51, 0.3);
            border: 2px solid #00ff33;

            display: flex;
            /* flex layout */
            align-items: center;
            /* vertikal tengah */
            justify-content: space-between;
            /* jarak antara jam dan lottie */
            padding: 20px 40px;
            width: 450px;
            max-width: 100%;
            font-family: 'Orbitron', 'Courier New', monospace;
        }

        .clock-content {
            display: flex;
            flex-direction: column;
            /* jam di atas, tanggal di bawah */
            justify-content: center;
            min-width: 250px;
            /* lebar tetap supaya teks tidak geser */
        }

        .clock-time {
            font-size: 3rem;
            letter-spacing: 3px;
            line-height: 1;
            margin: 0;
            white-space: nowrap;
        }

        .clock-date {
            font-size: 1rem;
            color: #a5d6a7;
            margin: 4px 0 0 0;
            letter-spacing: 1px;
            line-height: 1.2;
            white-space: nowrap;
        }

        #lottie-container {
            width: 100px;
            height: 100px;
            flex-shrink: 0;
            /* jangan ikut mengecil */
        }


        .card {
            border-top: 2px solid #43a047;
            border-right: 2px solid #43a047;
            border-bottom: 2px solid #43a047;
            border-left: none;
            border-radius: 15px;
            background: #ffffff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            position: relative;
            overflow: hidden;
            font-family: 'Tahoma', 'Courier New', monospace;
            height: 200px;
            min-height: 180px;
            margin-top: 0px;
        }


        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.15);
        }

        .card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 8px;
            height: 100%;
            background: linear-gradient(180deg, #43a047, #66bb6a);
        }

        .row {
            margin: 0 !important;
            gap: 0 !important;
        }

        .row>[class*="col-"] {
            padding: 5px;
            margin: 0 !important;
        }

        .status {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 5px;
        }

        .status.connected {
            color: #388e3c;
        }

        .status.disconnected {
            color: #c62828;
        }

        .status-icon {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }

        .status-icon.connected {
            background-color: #43a047;
            box-shadow: 0 0 6px #66bb6a;
        }

        .status-icon.disconnected {
            background-color: #c62828;
            box-shadow: 0 0 6px #ef5350;
        }

        .container {
            padding-left: 0 !important;
            padding-right: 0 !important;
            margin-top: 0 !important;
        }
    </style>
</head>

<body>
    <div class="container-fluid py-0">
        <div class="header">
            <div class="header-left">
                <img src="assets/logo.png" alt="Logo BPJS">
                <h2 class="dashboard-title">Dashboard Monitoring Bridging BPJS</h2>
            </div>
            <div class="clock-box">
                <div class="clock-content">
                    <div class="clock-time" id="clock-time">--:--:--</div>
                    <div class="clock-date" id="clock-date">-- -- ----</div>
                </div>
                <div id="lottie-container"></div>
            </div>
        </div>
        <div class="row" id="monitoring-cards"></div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.10.2/lottie.min.js"></script>
    <script>
        function updateClock() {
            const now = new Date();

            // Nama hari dan bulan dalam bahasa Indonesia
            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

            const dayName = days[now.getDay()];
            const day = String(now.getDate()).padStart(2, '0');
            const monthName = months[now.getMonth()];
            const year = now.getFullYear();

            // Format jam 24 jam dengan 2 digit
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');

            const time = `${hours}:${minutes}:${seconds}`;
            const date = `${dayName}, ${day} ${monthName} ${year}`;

            document.getElementById('clock-time').textContent = time;
            document.getElementById('clock-date').textContent = date;
        }
        setInterval(updateClock, 1000);
        updateClock();

        const container = document.getElementById("monitoring-cards");

        function renderCard(api) {
            const id = `${api.api}_${api.name ?? api.endpoint}`.replace(/\s+/g, '_');
            let card = document.getElementById(id);
            const statusClass = api.status === "CONNECTED" ? "connected" : "disconnected";

            const responseTimeDisplay = parseFloat(String(api.responseTime).trim());
            //console.log("Response Time:", responseTimeDisplay, "API:", api.api, api.name);

            let responseColor;
            if (responseTimeDisplay > 1000) {
                responseColor = 'red'; 
            } else if (responseTimeDisplay > 500) {
                responseColor = 'yellow'; 
            } else {
                responseColor = 'limegreen';
            }

            if (!card) {
                const col = document.createElement("div");
                col.className = "col-md-2 col-sm-4 mb-4 mt-3";
                col.innerHTML = `
                    <div class="card p-3" id="${id}">
                        <h6 class="card-title">${api.api} - ${api.name ?? api.endpoint}</h6>
                        <p class="status ${statusClass}">
                            <span class="status-icon ${statusClass}"></span>${api.status}
                        </p>
                        <p class="response-time">⚡ Response Time : <strong style="color:${responseColor}">${responseTimeDisplay} ms</strong></p>
                        <p class="last-update">⏱️Update: ${api.timestamp}</p>
                    </div>
                    `;
                container.appendChild(col);
            } else {
                // card.querySelector(".status").className = `status ${statusClass}`;
                // card.querySelector(".status").innerHTML = `<span class="status-icon ${statusClass}"></span>${api.status}`;
                // card.querySelector(".response-time strong").style.color = responseColor;
                // card.querySelector(".response-time strong").textContent = `${responseTimeDisplay} ms`;
                // card.querySelector(".last-update").textContent = `⏱️Update: ${api.timestamp}`;
                card.querySelector(".status").className = `status ${statusClass}`;
                card.querySelector(".status").innerHTML = `<span class="status-icon ${statusClass}"></span>${api.status}`;

                // [PERBAIKAN] Gunakan setProperty dengan 'important' supaya style warna pasti ter-override
                const responseElem = card.querySelector(".response-time strong");
                responseElem.textContent = `${responseTimeDisplay} ms`;
                responseElem.style.setProperty('color', responseColor, 'important');

                card.querySelector(".last-update").textContent = `⏱️Update: ${api.timestamp}`;
            }
        }

        const ws = new WebSocket("ws://111.16.211.168:8080");
        ws.onopen = () => {
            alert("✅ Terhubung ke WebSocket Server");
        };

        ws.onclose = () => {
            alert("❌ Koneksi ke WebSocket Server terputus!");
        };

        ws.onerror = err => {
            alert("⚠️ Terjadi kesalahan pada koneksi WebSocket!\nPeriksa jaringan atau server Anda.");
            console.error("WebSocket Error:", err);
        };
        ws.onmessage = (event) => {
            try {
                const data = JSON.parse(event.data);
                if (Array.isArray(data)) {
                    data.forEach(api => {
                        if (api.type === 'bpjs_hit') renderCard(api);
                    });
                } else if (data.type === 'bpjs_hit') {
                    renderCard(data);
                }
            } catch (e) {
                console.error("error e:", e);
            }
        };

        lottie.loadAnimation({
            container: document.getElementById('lottie-container'),
            renderer: 'svg',
            loop: true,
            autoplay: true,
            path: 'assets/rocket.json'
        });
    </script>
</body>

</html>