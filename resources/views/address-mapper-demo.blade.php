<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Address Mapper - Demo</title>
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --bg-dark: #0f172a;
            --bg-card: #1e293b;
            --text: #f1f5f9;
            --text-muted: #94a3b8;
            --border: #334155;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, var(--bg-dark) 0%, #1a1a2e 100%);
            color: var(--text);
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        header {
            text-align: center;
            margin-bottom: 3rem;
        }

        h1 {
            font-size: 2.5rem;
            background: linear-gradient(135deg, var(--primary) 0%, #a855f7 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 1.1rem;
        }

        .card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            border: 1px solid var(--border);
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.2);
        }

        .card-title {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-title::before {
            content: '';
            width: 4px;
            height: 1.25rem;
            background: var(--primary);
            border-radius: 2px;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-muted);
        }

        textarea, input[type="text"] {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--bg-dark);
            color: var(--text);
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        textarea:focus, input[type="text"]:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .areas-input {
            min-height: 200px;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 0.9rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.875rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(99, 102, 241, 0.4);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .result {
            display: none;
            padding: 1.5rem;
            border-radius: 12px;
            margin-top: 1.5rem;
        }

        .result.matched {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(16, 185, 129, 0.05) 100%);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .result.uncertain {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.15) 0%, rgba(245, 158, 11, 0.05) 100%);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .result.error {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.15) 0%, rgba(239, 68, 68, 0.05) 100%);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .result-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-matched {
            background: var(--success);
            color: white;
        }

        .status-uncertain {
            background: var(--warning);
            color: #1a1a2e;
        }

        .status-error {
            background: var(--danger);
            color: white;
        }

        .result-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .result-item {
            background: rgba(0, 0, 0, 0.2);
            padding: 1rem;
            border-radius: 8px;
        }

        .result-item-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.375rem;
        }

        .result-item-value {
            font-size: 1.1rem;
            font-weight: 500;
        }

        .confidence-bar {
            height: 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .confidence-fill {
            height: 100%;
            background: var(--success);
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        .loader {
            display: none;
            width: 24px;
            height: 24px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .example-areas {
            margin-top: 1rem;
            padding: 1rem;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 8px;
        }

        .example-btn {
            padding: 0.5rem 1rem;
            background: var(--bg-dark);
            border: 1px solid var(--border);
            border-radius: 6px;
            color: var(--text);
            cursor: pointer;
            font-size: 0.875rem;
            transition: all 0.2s;
        }

        .example-btn:hover {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.1);
        }

        .api-info {
            margin-top: 2rem;
            padding: 1.5rem;
            background: rgba(99, 102, 241, 0.1);
            border-radius: 12px;
            border: 1px solid rgba(99, 102, 241, 0.2);
        }

        .api-info h3 {
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .code-block {
            background: var(--bg-dark);
            padding: 1rem;
            border-radius: 8px;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 0.875rem;
            overflow-x: auto;
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            
            h1 {
                font-size: 1.75rem;
            }
            
            .card {
                padding: 1.25rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🗺️ Address Mapper</h1>
            <p class="subtitle">AI-powered delivery address matching</p>
        </header>

        <div class="card">
            <h2 class="card-title">Test Address Mapping</h2>
            
            <form id="mapForm">
                <div class="form-group">
                    <label for="address">Delivery Address</label>
                    <textarea id="address" placeholder="Enter the delivery address (Arabic or English)...&#10;Example: شارع التحرير بجوار مسجد الحصري - المهندسين"></textarea>
                </div>

                <div class="form-group">
                    <label for="areas">Areas (JSON Array)</label>
                    <textarea id="areas" class="areas-input" placeholder='[{"id": "1", "name": "Maadi"}, {"id": "2", "name": "Nasr City"}]'></textarea>
                    
                    <div class="example-areas">
                        <button type="button" class="example-btn" onclick="loadEgyptExample()">Load Egypt Areas Example</button>
                        <button type="button" class="example-btn" onclick="loadSaudiExample()">Load Saudi Arabia Example</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <span id="btnText">Map Address</span>
                    <div class="loader" id="loader"></div>
                </button>
            </form>

            <div class="result" id="result">
                <div class="result-header">
                    <span class="status-badge" id="statusBadge">MATCHED</span>
                </div>
                <div class="result-content" id="resultContent"></div>
            </div>
        </div>

        <div class="api-info">
            <h3>📡 API Endpoint</h3>
            <div class="code-block">
POST /api/address-mapper/map

Content-Type: application/json

{
  "address": "شارع التحرير - المهندسين",
  "areas": [
    {"id": "1", "name": "Mohandessin"},
    {"id": "2", "name": "Maadi"},
    {"id": "3", "name": "Nasr City"}
  ]
}
            </div>
        </div>
    </div>

    <script>
        const egyptAreas = [
            {"id": "1", "name": "Maadi"},
            {"id": "2", "name": "Nasr City"},
            {"id": "3", "name": "Mohandessin"},
            {"id": "4", "name": "Dokki"},
            {"id": "5", "name": "Heliopolis"},
            {"id": "6", "name": "Zamalek"},
            {"id": "7", "name": "New Cairo"},
            {"id": "8", "name": "6th of October"},
            {"id": "9", "name": "Giza"},
            {"id": "10", "name": "Downtown Cairo"},
            {"id": "11", "name": "Sheikh Zayed"},
            {"id": "12", "name": "Shoubra"}
        ];

        const saudiAreas = [
            {"id": "1", "name": "Riyadh - Al Olaya"},
            {"id": "2", "name": "Riyadh - Al Malaz"},
            {"id": "3", "name": "Jeddah - Al Balad"},
            {"id": "4", "name": "Jeddah - Al Rawdah"},
            {"id": "5", "name": "Dammam - Al Faisaliah"},
            {"id": "6", "name": "Makkah - Al Aziziyah"},
            {"id": "7", "name": "Madinah - Al Haram"}
        ];

        function loadEgyptExample() {
            document.getElementById('areas').value = JSON.stringify(egyptAreas, null, 2);
        }

        function loadSaudiExample() {
            document.getElementById('areas').value = JSON.stringify(saudiAreas, null, 2);
        }

        document.getElementById('mapForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const address = document.getElementById('address').value.trim();
            const areasText = document.getElementById('areas').value.trim();
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const loader = document.getElementById('loader');
            const resultDiv = document.getElementById('result');
            
            if (!address) {
                alert('Please enter an address');
                return;
            }

            let areas;
            try {
                areas = JSON.parse(areasText);
                if (!Array.isArray(areas) || areas.length === 0) {
                    throw new Error('Areas must be a non-empty array');
                }
            } catch (err) {
                alert('Invalid areas JSON: ' + err.message);
                return;
            }

            // Show loading state
            submitBtn.disabled = true;
            btnText.textContent = 'Mapping...';
            loader.style.display = 'inline-block';
            resultDiv.style.display = 'none';

            try {
                const response = await fetch('/api/address-mapper/map', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ address, areas })
                });

                const data = await response.json();
                displayResult(data, areas);
            } catch (err) {
                displayError('Request failed: ' + err.message);
            } finally {
                submitBtn.disabled = false;
                btnText.textContent = 'Map Address';
                loader.style.display = 'none';
            }
        });

        function displayResult(data, areas) {
            const resultDiv = document.getElementById('result');
            const statusBadge = document.getElementById('statusBadge');
            const resultContent = document.getElementById('resultContent');

            // Remove all status classes
            resultDiv.classList.remove('matched', 'uncertain', 'error');
            statusBadge.classList.remove('status-matched', 'status-uncertain', 'status-error');

            if (data.status === 'matched') {
                resultDiv.classList.add('matched');
                statusBadge.classList.add('status-matched');
                statusBadge.textContent = 'MATCHED';

                const areaName = areas.find(a => a.id === data.area_id)?.name || data.area_id;
                
                resultContent.innerHTML = `
                    <div class="result-item">
                        <div class="result-item-label">Matched Area</div>
                        <div class="result-item-value">${areaName}</div>
                    </div>
                    <div class="result-item">
                        <div class="result-item-label">Area ID</div>
                        <div class="result-item-value">${data.area_id}</div>
                    </div>
                    <div class="result-item">
                        <div class="result-item-label">Confidence</div>
                        <div class="result-item-value">${(data.confidence * 100).toFixed(0)}%</div>
                        <div class="confidence-bar">
                            <div class="confidence-fill" style="width: ${data.confidence * 100}%"></div>
                        </div>
                    </div>
                    <div class="result-item" style="grid-column: 1 / -1;">
                        <div class="result-item-label">Reason</div>
                        <div class="result-item-value">${data.reason}</div>
                    </div>
                `;
            } else if (data.status === 'uncertain') {
                resultDiv.classList.add('uncertain');
                statusBadge.classList.add('status-uncertain');
                statusBadge.textContent = 'UNCERTAIN';

                resultContent.innerHTML = `
                    <div class="result-item">
                        <div class="result-item-label">Confidence</div>
                        <div class="result-item-value">${(data.confidence * 100).toFixed(0)}%</div>
                        <div class="confidence-bar">
                            <div class="confidence-fill" style="width: ${data.confidence * 100}%; background: #f59e0b;"></div>
                        </div>
                    </div>
                    <div class="result-item" style="grid-column: 1 / -1;">
                        <div class="result-item-label">Reason</div>
                        <div class="result-item-value">${data.reason}</div>
                    </div>
                `;
            } else {
                displayError('Unexpected response status');
                return;
            }

            resultDiv.style.display = 'block';
        }

        function displayError(message) {
            const resultDiv = document.getElementById('result');
            const statusBadge = document.getElementById('statusBadge');
            const resultContent = document.getElementById('resultContent');

            resultDiv.classList.remove('matched', 'uncertain');
            resultDiv.classList.add('error');
            statusBadge.classList.remove('status-matched', 'status-uncertain');
            statusBadge.classList.add('status-error');
            statusBadge.textContent = 'ERROR';

            resultContent.innerHTML = `
                <div class="result-item" style="grid-column: 1 / -1;">
                    <div class="result-item-label">Error Message</div>
                    <div class="result-item-value">${message}</div>
                </div>
            `;

            resultDiv.style.display = 'block';
        }

        // Load Egypt example by default
        loadEgyptExample();
    </script>
</body>
</html>
