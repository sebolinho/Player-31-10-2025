<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerador de Gradientes CSS - CineHax Play</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 800px;
            width: 100%;
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 2em;
        }

        .preview {
            width: 100%;
            height: 200px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .controls {
            display: grid;
            gap: 20px;
            margin-bottom: 25px;
        }

        .control-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        label {
            color: #555;
            font-weight: 600;
            font-size: 0.95em;
        }

        input[type="color"] {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        input[type="number"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1em;
            transition: border-color 0.3s;
        }

        input[type="number"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .angle-control {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .angle-wheel {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: conic-gradient(
                from 0deg,
                #ff6b6b 0deg,
                #feca57 60deg,
                #48dbfb 120deg,
                #1dd1a1 180deg,
                #ee5a6f 240deg,
                #c44569 300deg,
                #ff6b6b 360deg
            );
            position: relative;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            flex-shrink: 0;
        }

        .angle-wheel::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 80%;
            height: 80%;
            background: white;
            border-radius: 50%;
        }

        .angle-indicator {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 50%;
            height: 3px;
            background: linear-gradient(to right, transparent, #333);
            transform-origin: left center;
            transform: translate(0, -50%) rotate(135deg);
            transition: transform 0.1s ease;
            pointer-events: none;
        }

        .angle-indicator::after {
            content: '';
            position: absolute;
            right: -6px;
            top: 50%;
            transform: translateY(-50%);
            width: 12px;
            height: 12px;
            background: #667eea;
            border-radius: 50%;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.5);
        }

        .angle-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .angle-value {
            font-size: 3em;
            font-weight: bold;
            color: #667eea;
            text-align: center;
        }

        .angle-presets {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        .preset-btn {
            padding: 8px;
            background: #f0f0f0;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85em;
            transition: all 0.2s;
        }

        .preset-btn:hover {
            background: #e8e8e8;
            border-color: #667eea;
        }

        .preset-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .colors-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .code-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .code-output {
            background: #2d3748;
            color: #68d391;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-all;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            width: 100%;
            margin-bottom: 10px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }

        .btn:active {
            transform: translateY(0);
        }

        .copied {
            background: #48bb78 !important;
            box-shadow: 0 4px 15px rgba(72, 187, 120, 0.4) !important;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: #764ba2;
        }

        .back-link i {
            margin-right: 8px;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <a href="../dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i>Voltar ao Dashboard
        </a>
        
        <h1>🎨 Gerador de Gradientes CSS</h1>
        
        <div class="preview" id="preview"></div>
        
        <div class="controls">
            <div class="control-group">
                <label>Ângulo do Gradiente</label>
                <div class="angle-control">
                    <div class="angle-wheel" id="angleWheel">
                        <div class="angle-indicator" id="angleIndicator"></div>
                    </div>
                    <div class="angle-info">
                        <div class="angle-value"><span id="angleDisplay">135</span>°</div>
                        <div class="angle-presets">
                            <button class="preset-btn" data-angle="0">0° ↓</button>
                            <button class="preset-btn" data-angle="45">45° ↘</button>
                            <button class="preset-btn" data-angle="90">90° →</button>
                            <button class="preset-btn active" data-angle="135">135° ↗</button>
                            <button class="preset-btn" data-angle="180">180° ↑</button>
                            <button class="preset-btn" data-angle="225">225° ↖</button>
                            <button class="preset-btn" data-angle="270">270° ←</button>
                            <button class="preset-btn" data-angle="315">315° ↙</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="colors-row">
                <div class="control-group">
                    <label>Cor Inicial</label>
                    <input type="color" id="color1" value="#667eea">
                </div>
                
                <div class="control-group">
                    <label>Cor Final</label>
                    <input type="color" id="color2" value="#764ba2">
                </div>
            </div>
        </div>
        
        <div class="code-section">
            <label style="margin-bottom: 10px; display: block;">Código CSS:</label>
            <div class="code-output" id="codeOutput"></div>
        </div>
        
        <button class="btn" id="copyBtn">📋 Copiar Código</button>
        <button class="btn" id="saveBtn" style="background: linear-gradient(135deg, #38ef7d 0%, #11998e 100%);">💾 Salvar no .env</button>
    </div>

    <script>
        const preview = document.getElementById('preview');
        const codeOutput = document.getElementById('codeOutput');
        const angleWheel = document.getElementById('angleWheel');
        const angleIndicator = document.getElementById('angleIndicator');
        const angleDisplay = document.getElementById('angleDisplay');
        const color1Input = document.getElementById('color1');
        const color2Input = document.getElementById('color2');
        const copyBtn = document.getElementById('copyBtn');
        const saveBtn = document.getElementById('saveBtn');
        const presetBtns = document.querySelectorAll('.preset-btn');

        let currentAngle = 135;
        let isDragging = false;

        function updateGradient() {
            const color1 = color1Input.value;
            const color2 = color2Input.value;
            
            const gradient = `linear-gradient(${currentAngle}deg, ${color1} 0%, ${color2} 100%)`;
            
            preview.style.background = gradient;
            codeOutput.textContent = `background: ${gradient};`;
            angleDisplay.textContent = currentAngle;
            angleIndicator.style.transform = `translate(0, -50%) rotate(${currentAngle}deg)`;
            
            // Update active preset button
            presetBtns.forEach(btn => {
                if (parseInt(btn.dataset.angle) === currentAngle) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });
        }

        function calculateAngle(e) {
            const rect = angleWheel.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;
            const mouseX = e.clientX;
            const mouseY = e.clientY;
            
            let angle = Math.atan2(mouseY - centerY, mouseX - centerX) * (180 / Math.PI);
            angle = Math.round(angle + 90);
            
            if (angle < 0) angle += 360;
            if (angle >= 360) angle -= 360;
            
            return angle;
        }

        angleWheel.addEventListener('mousedown', (e) => {
            isDragging = true;
            currentAngle = calculateAngle(e);
            updateGradient();
        });

        document.addEventListener('mousemove', (e) => {
            if (isDragging) {
                currentAngle = calculateAngle(e);
                updateGradient();
            }
        });

        document.addEventListener('mouseup', () => {
            isDragging = false;
        });

        angleWheel.addEventListener('touchstart', (e) => {
            isDragging = true;
            const touch = e.touches[0];
            currentAngle = calculateAngle(touch);
            updateGradient();
            e.preventDefault();
        });

        document.addEventListener('touchmove', (e) => {
            if (isDragging) {
                const touch = e.touches[0];
                currentAngle = calculateAngle(touch);
                updateGradient();
            }
        });

        document.addEventListener('touchend', () => {
            isDragging = false;
        });

        presetBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                currentAngle = parseInt(btn.dataset.angle);
                updateGradient();
            });
        });

        color1Input.addEventListener('input', updateGradient);
        color2Input.addEventListener('input', updateGradient);

        copyBtn.addEventListener('click', () => {
            const textToCopy = codeOutput.textContent;
            navigator.clipboard.writeText(textToCopy).then(() => {
                copyBtn.textContent = '✅ Copiado!';
                copyBtn.classList.add('copied');
                
                setTimeout(() => {
                    copyBtn.textContent = '📋 Copiar Código';
                    copyBtn.classList.remove('copied');
                }, 2000);
            });
        });

        saveBtn.addEventListener('click', () => {
            const color1 = color1Input.value;
            const color2 = color2Input.value;
            const gradient = `linear-gradient(${currentAngle}deg, ${color1} 0%, ${color2} 100%)`;
            
            const envVars = `
# Gradiente gerado pelo Gerador de Gradientes CSS
PRIMARY_GRADIENT=${gradient}
PRIMARY_COLOR=${color1}
PRIMARY_DARK_COLOR=${color2}
`;
            
            const blob = new Blob([envVars], { type: 'text/plain' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'gradient_config.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            
            saveBtn.textContent = '✅ Arquivo Baixado!';
            saveBtn.classList.add('copied');
            
            setTimeout(() => {
                saveBtn.textContent = '💾 Salvar no .env';
                saveBtn.classList.remove('copied');
            }, 2000);
        });

        updateGradient();
    </script>
</body>
</html>
