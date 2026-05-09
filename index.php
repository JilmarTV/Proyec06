<?php

session_start();
if (!isset($_SESSION['verificado']) || $_SESSION['verificado'] !== true) {
    header('Location: camara.php');
    exit;
}
/**
 * Tres en Raya - Motor Alfa-Beta en PHP
 * Backend API + Interfaz Web completa
 * Uso: php -S localhost:8000 index.php
 */

// ─────────────────────────────────────────────
// PASO 1: REPRESENTACION DEL TABLERO
// ─────────────────────────────────────────────

define('LINEAS_GANADORAS', [
    [0,1,2], [3,4,5], [6,7,8],  // filas
    [0,3,6], [1,4,7], [2,5,8],  // columnas
    [0,4,8], [2,4,6]            // diagonales
]);

function verificarGanador(array $tablero, string $jugador): bool {
    foreach (LINEAS_GANADORAS as [$a, $b, $c]) {
        if ($tablero[$a] === $jugador &&
            $tablero[$b] === $jugador &&
            $tablero[$c] === $jugador) {
            return true;
        }
    }
    return false;
}

function lineasGanadoras(array $tablero, string $jugador): array {
    foreach (LINEAS_GANADORAS as $linea) {
        [$a, $b, $c] = $linea;
        if ($tablero[$a] === $jugador &&
            $tablero[$b] === $jugador &&
            $tablero[$c] === $jugador) {
            return $linea;
        }
    }
    return [];
}

function esEmpate(array $tablero): bool {
    return !in_array('', $tablero) &&
           !verificarGanador($tablero, 'X') &&
           !verificarGanador($tablero, 'O');
}

function movimientosPosibles(array $tablero): array {
    return array_keys(array_filter($tablero, fn($v) => $v === ''));
}

function juegoTerminado(array $tablero): bool {
    return verificarGanador($tablero, 'X') ||
           verificarGanador($tablero, 'O') ||
           esEmpate($tablero);
}

// ─────────────────────────────────────────────
// PASO 2 y 3: MINIMAX + PODA ALFA-BETA
// ─────────────────────────────────────────────

$contadorNodos = 0;
$contadorPodas = 0;

function minimax(
    array &$tablero,
    bool $esMaximizador,
    float $alfa,
    float $beta,
    int $profundidad,
    bool $usarPoda,
    int &$nodos,
    int &$podas
): array {
    $nodos++;

    if (verificarGanador($tablero, 'O')) return ['score' => 10 - $profundidad, 'mov' => -1];
    if (verificarGanador($tablero, 'X')) return ['score' => $profundidad - 10, 'mov' => -1];
    if (esEmpate($tablero))              return ['score' => 0,               'mov' => -1];

    $mejorMov = -1;

    if ($esMaximizador) {
        $mejorScore = PHP_INT_MIN;
        foreach (movimientosPosibles($tablero) as $mov) {
            $tablero[$mov] = 'O';
            $res = minimax($tablero, false, $alfa, $beta, $profundidad + 1, $usarPoda, $nodos, $podas);
            $tablero[$mov] = '';
            if ($res['score'] > $mejorScore) {
                $mejorScore = $res['score'];
                $mejorMov = $mov;
            }
            $alfa = max($alfa, $mejorScore);
            if ($usarPoda && $beta <= $alfa) { // PODA BETA
                $podas++;
                break;
            }
        }
        return ['score' => $mejorScore, 'mov' => $mejorMov];
    } else {
        $mejorScore = PHP_INT_MAX;
        foreach (movimientosPosibles($tablero) as $mov) {
            $tablero[$mov] = 'X';
            $res = minimax($tablero, true, $alfa, $beta, $profundidad + 1, $usarPoda, $nodos, $podas);
            $tablero[$mov] = '';
            if ($res['score'] < $mejorScore) {
                $mejorScore = $res['score'];
                $mejorMov = $mov;
            }
            $beta = min($beta, $mejorScore);
            if ($usarPoda && $beta <= $alfa) { // PODA ALFA
                $podas++;
                break;
            }
        }
        return ['score' => $mejorScore, 'mov' => $mejorMov];
    }
}

function obtenerMovimientoIA(array $tablero, bool $usarPoda): array {
    $nodos = 0;
    $podas = 0;
    $inicio = microtime(true);

    $res = minimax($tablero, true, PHP_INT_MIN, PHP_INT_MAX, 0, $usarPoda, $nodos, $podas);

    // Comparacion: minimax puro si usamos poda
    $nodosPuros = 0;
    $podasIgn = 0;
    if ($usarPoda) {
        $t2 = $tablero;
        minimax($t2, true, PHP_INT_MIN, PHP_INT_MAX, 0, false, $nodosPuros, $podasIgn);
    }

    return [
        'movimiento' => $res['mov'],
        'puntuacion' => $res['score'],
        'nodos'      => $nodos,
        'podas'      => $podas,
        'nodosPuros' => $usarPoda ? $nodosPuros : $nodos,
        'ahorrados'  => $usarPoda ? max(0, $nodosPuros - $nodos) : 0,
        'tiempoMs'   => round((microtime(true) - $inicio) * 1000, 2),
    ];
}

// ─────────────────────────────────────────────
// API JSON (para peticiones AJAX del frontend)
// ─────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['tablero']) || !is_array($data['tablero'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Tablero invalido']);
        exit;
    }

    $tablero  = array_map('strval', $data['tablero']);
    $usarPoda = $data['usarPoda'] ?? true;

    if (juegoTerminado($tablero)) {
        echo json_encode(['error' => 'Juego terminado']);
        exit;
    }

    $resultado = obtenerMovimientoIA($tablero, $usarPoda);
    $tablero[$resultado['movimiento']] = 'O';

    $estado = 'jugando';
    $lineaGanadora = [];
    if (verificarGanador($tablero, 'O')) {
        $estado = 'ia_gana';
        $lineaGanadora = lineasGanadoras($tablero, 'O');
    } elseif (esEmpate($tablero)) {
        $estado = 'empate';
    }

    echo json_encode([
        'tablero'      => $tablero,
        'movimiento'   => $resultado['movimiento'],
        'estado'       => $estado,
        'lineaGanadora'=> $lineaGanadora,
        'metricas'     => [
            'nodos'      => $resultado['nodos'],
            'podas'      => $resultado['podas'],
            'nodosPuros' => $resultado['nodosPuros'],
            'ahorrados'  => $resultado['ahorrados'],
            'tiempoMs'   => $resultado['tiempoMs'],
            'eficiencia' => $resultado['nodosPuros'] > 0
                ? round($resultado['ahorrados'] / $resultado['nodosPuros'] * 100) . '%'
                : '0%',
        ],
    ]);
    exit;
}

// ─────────────────────────────────────────────
// INTERFAZ WEB HTML
// ─────────────────────────────────────────────
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tres en Raya · Motor Alfa-Beta</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;700;800&display=swap');
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:'Syne',sans-serif;background:#0f0f11;color:#e8e6f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem}
  .container{max-width:760px;width:100%}
  h1{font-size:2.4rem;font-weight:800;text-align:center;letter-spacing:-2px;margin-bottom:4px}
  .sub{text-align:center;font-family:'Space Mono',monospace;font-size:11px;color:#888;letter-spacing:2px;text-transform:uppercase;margin-bottom:2rem}
  .layout{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem}
  @media(max-width:560px){.layout{grid-template-columns:1fr}}
  .card{background:#18181c;border:1px solid #2a2a30;border-radius:14px;padding:1.25rem}
  .card h2{font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#666;margin-bottom:1rem}



  .card-jugador{background:#18181c;border:2px solid #4caf82;border-radius:14px;padding:1.25rem;display:flex;flex-direction:column;align-items:center;gap:0.75rem}
  .card-jugador h2{font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#4caf82;margin-bottom:0;}
  .foto-jugador{width:100%;border-radius:10px;border:3px solid #4caf82;box-shadow:0 0 12px rgba(76,175,130,0.4);display:block;}
  .nombre-display{font-family:'Space Mono',monospace;font-size:13px;color:#4caf82;font-weight:700;text-align:center;min-height:20px;}
  .input-nombre{width:100%;padding:8px;background:#111;border:1px solid #4caf82;border-radius:8px;color:#e8e6f0;font-family:'Space Mono',monospace;font-size:11px;outline:none;}
  .input-nombre::placeholder{color:#444;}
  .badge-ok{background:#0d2a1a;color:#4caf82;border:1px solid #4caf82;border-radius:20px;padding:4px 12px;font-size:10px;font-family:'Space Mono',monospace;letter-spacing:1px;}



  .btn-cambiar{width:100%;padding:9px;font-family:'Space Mono',monospace;font-size:10px;font-weight:700;letter-spacing:1px;border:1px solid #d96a4a;border-radius:8px;background:transparent;color:#d96a4a;cursor:pointer;transition:all 0.15s;text-decoration:none;text-align:center;display:block;margin-top:4px;}
  .btn-cambiar:hover{background:#2a1010;border-color:#d96a4a;}



  .mode-row{display:flex;gap:8px;margin-bottom:1rem}
  .mode-btn{flex:1;padding:8px;font-family:'Space Mono',monospace;font-size:10px;border:1px solid #333;border-radius:8px;background:transparent;color:#888;cursor:pointer;transition:all 0.15s}
  .mode-btn.active{background:#1a3a5c;color:#60a8e8;border-color:#2a5080}
  .scores{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:1rem}
  .sc{background:#111;border-radius:8px;padding:10px;text-align:center}
  .sc .lbl{font-size:10px;color:#555;letter-spacing:1px;text-transform:uppercase}
  .sc .val{font-size:1.8rem;font-weight:800;line-height:1}
  .sc-x .val{color:#4a90d9}.sc-d .val{color:#666}.sc-o .val{color:#d96a4a}
  .board{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
  .cell{aspect-ratio:1;background:#111;border:1px solid #2a2a30;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:800;cursor:pointer;transition:all 0.12s;user-select:none}
  .cell:hover:not(.taken){background:#1e1e24;border-color:#444}
  .cell.x{color:#4a90d9}.cell.o{color:#d96a4a}
  .cell.win{background:#1a3a20!important;border-color:#2a6a30!important}
  .cell.pop{animation:pop 0.2s ease}
  @keyframes pop{0%{transform:scale(0.6)}65%{transform:scale(1.12)}100%{transform:scale(1)}}
  .status{text-align:center;font-family:'Space Mono',monospace;font-size:12px;margin-top:10px;min-height:20px;color:#888}
  .btn-row{display:flex;gap:8px;margin-top:10px}
  button.act{flex:1;padding:9px;font-family:'Syne',sans-serif;font-size:13px;font-weight:700;border:1px solid #333;border-radius:8px;background:transparent;color:#ccc;cursor:pointer;transition:all 0.12s}
  button.act:hover{background:#222}
  button.act.prim{background:#1a3a5c;color:#60a8e8;border-color:#2a5080}
  .metric{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #222;font-family:'Space Mono',monospace;font-size:11px}
  .metric:last-child{border-bottom:none}
  .metric .k{color:#555}
  .metric .v{color:#e8e6f0;font-weight:700}
  .metric .v.hi{color:#4caf82}
  .log{max-height:200px;overflow-y:auto;margin-top:4px}
  .log-item{font-family:'Space Mono',monospace;font-size:10px;padding:4px 0;border-bottom:1px solid #1a1a1f;display:flex;gap:8px;color:#666}
  .log-item .num{color:#444;width:16px;flex-shrink:0}
  .log-item.ai .txt{color:#60a8e8}
  .turn{display:flex;align-items:center;gap:8px;justify-content:center;margin-bottom:8px;font-size:13px;font-weight:700}
  .dot{width:10px;height:10px;border-radius:50%}
  .dot-x{background:#4a90d9}.dot-o{background:#d96a4a}
</style>
</head>
<body>
<div class="container">
  <h1>Tres en Raya IA</h1>
  <div class="sub">PHP · Minimax · Poda Alfa-Beta</div>

  <div class="layout">
    <div>
      <div class="card">
        <div class="scores">
          <div class="sc sc-x"><div class="lbl">Humano X</div><div class="val" id="sc-x">0</div></div>
          <div class="sc sc-d"><div class="lbl">Empate</div><div class="val" id="sc-d">0</div></div>
          <div class="sc sc-o"><div class="lbl">IA O</div><div class="val" id="sc-o">0</div></div>
        </div>
        <div class="mode-row">
          <button class="mode-btn active" id="btn-ab" onclick="setMode('ab')">Alfa-Beta</button>
          <button class="mode-btn" id="btn-mm" onclick="setMode('mm')">Minimax puro</button>
        </div>
        <div class="turn" id="turn-ind">
          <div class="dot dot-x" id="turn-dot"></div>
          <span id="turn-txt">Tu turno (X)</span>
        </div>
        <div class="board" id="board">
          <?php for($i=0;$i<9;$i++): ?>
          <div class="cell" data-i="<?=$i?>" onclick="humanMove(<?=$i?>)"></div>
          <?php endfor; ?>
        </div>
        <div class="status" id="status">Haz clic en una celda para comenzar</div>
        <div class="btn-row">
          <button class="act" onclick="reset()">Nueva partida</button>
          <button class="act prim" onclick="iaFirst()">IA primero</button>
        </div>
      </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:1.5rem">



      <div class="card-jugador">
          <h2>Jugador Verificado</h2>
          <span class="badge-ok">✅ PERSONA DETECTADA</span>
          <?php
            $captura = $_SESSION['captura'] ?? '';
            if ($captura && file_exists(__DIR__ . '/capturas/' . $captura)):
          ?>
            <img 
              src="capturas/<?= htmlspecialchars($captura) ?>" 
              alt="Foto del jugador" 
              class="foto-jugador"
            >
          <?php else: ?>
              <div style="width:100%;height:120px;background:#111;border-radius:10px;border:2px dashed #4caf82;display:flex;align-items:center;justify-content:center;color:#444;font-size:12px;">Sin foto</div>
          <?php endif; ?>
          <input 
            class="input-nombre" 
            type="text" 
            id="input-nombre"
            placeholder="Escribe tu nombre..."
            maxlength="20"
            oninput="actualizarNombre(this.value)"
          >
          <div class="nombre-display" id="nombre-display">👤 Jugador</div>
          <a href="cerrar_sesion.php" class="btn-cambiar">🔄 Cambiar jugador</a>
      </div>




      <div class="card">
        <h2>Métricas de eficiencia</h2>
        <div class="metric"><span class="k">Nodos explorados</span><span class="v" id="m-nodos">0</span></div>
        <div class="metric"><span class="k">Podas realizadas</span><span class="v hi" id="m-podas">0</span></div>
        <div class="metric"><span class="k">Nodos ahorrados</span><span class="v hi" id="m-ahorrados">0</span></div>
        <div class="metric"><span class="k">Eficiencia poda</span><span class="v" id="m-eff">—</span></div>
        <div class="metric"><span class="k">Tiempo cálculo</span><span class="v" id="m-tiempo">—</span></div>
        <div class="metric"><span class="k">Modo activo</span><span class="v" id="m-modo">Alfa-Beta</span></div>
      </div>
      <div class="card">
        <h2>Registro de movimientos</h2>
        <div class="log" id="log"></div>
      </div>
    </div>
  </div>
</div>

<script>


function actualizarNombre(valor) {
    const display = document.getElementById('nombre-display');
    display.textContent = valor.trim() ? '👤 ' + valor.trim() : '👤 Jugador';
}



let tablero = Array(9).fill('');
let turnoHumano = true;
let juegoTerminado = false;
let modo = 'ab';
let scores = {x:0,o:0,d:0};
let logItems = [];
let numMov = 0;

function renderBoard() {
  document.querySelectorAll('.cell').forEach((c,i) => {
    c.textContent = tablero[i] === 'X' ? 'X' : tablero[i] === 'O' ? 'O' : '';
    c.className = 'cell' + (tablero[i] ? ' taken ' + tablero[i].toLowerCase() : '');
  });
}

function setStatus(msg) { document.getElementById('status').textContent = msg; }

function setTurn(human) {
  document.getElementById('turn-dot').className = 'dot ' + (human ? 'dot-x' : 'dot-o');
  document.getElementById('turn-txt').textContent = human ? 'Tu turno (X)' : 'IA calculando...';
}

function addLog(txt, isAi=false) {
  numMov++;
  logItems.unshift({num: numMov, txt, isAi});
  if (logItems.length > 20) logItems.pop();
  document.getElementById('log').innerHTML = logItems.map(l =>
    `<div class="log-item${l.isAi?' ai':''}"><span class="num">${l.num}</span><span class="txt">${l.txt}</span></div>`
  ).join('');
}

function updateMetrics(m) {
  document.getElementById('m-nodos').textContent = m.nodos;
  document.getElementById('m-podas').textContent = m.podas;
  document.getElementById('m-ahorrados').textContent = m.ahorrados;
  document.getElementById('m-eff').textContent = modo === 'ab' ? m.eficiencia : 'N/A';
  document.getElementById('m-tiempo').textContent = m.tiempoMs + ' ms';
}

function updateScores() {
  document.getElementById('sc-x').textContent = scores.x;
  document.getElementById('sc-d').textContent = scores.d;
  document.getElementById('sc-o').textContent = scores.o;
}

async function humanMove(i) {
  if (juegoTerminado || !turnoHumano || tablero[i]) return;
  tablero[i] = 'X';
  renderBoard();
  document.querySelectorAll('.cell')[i].classList.add('pop');
  addLog(`Humano → celda ${i+1}`);

  if (checkLocal('X')) { endGame('human_wins'); return; }
  if (tablero.every(c => c !== '')) { endGame('empate'); return; }

  turnoHumano = false;
  setTurn(false);
  setStatus('IA calculando...');
  await iaMove();
}

async function iaMove() {
  const resp = await fetch('', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({tablero, usarPoda: modo === 'ab'})
  });
  const data = await resp.json();
  tablero = data.tablero;
  renderBoard();
  const c = document.querySelectorAll('.cell')[data.movimiento];
  c.classList.add('pop');
  updateMetrics(data.metricas);
  const m = data.metricas;
  addLog(`IA (${modo==='ab'?'Alfa-Beta':'Minimax'}) → celda ${data.movimiento+1} | nodos:${m.nodos} podas:${m.podas} ahorrados:${m.ahorrados}`, true);

  if (data.estado === 'ia_gana') {
    data.lineaGanadora.forEach(i => document.querySelectorAll('.cell')[i].classList.add('win'));
    endGame('ia_wins'); return;
  }
  if (data.estado === 'empate') { endGame('empate'); return; }

  turnoHumano = true;
  setTurn(true);
  setStatus('');
}

function checkLocal(jugador) {
  const lineas = [[0,1,2],[3,4,5],[6,7,8],[0,3,6],[1,4,7],[2,5,8],[0,4,8],[2,4,6]];
  return lineas.some(([a,b,c]) => tablero[a]===jugador && tablero[b]===jugador && tablero[c]===jugador);
}

function endGame(tipo) {
  juegoTerminado = true;
  if (tipo === 'ia_wins') { setStatus('¡La IA gana! El agente es invencible.'); scores.o++; }
  else if (tipo === 'human_wins') { setStatus('¡Ganaste! (casi imposible)'); scores.x++; }
  else { setStatus('¡Empate! Jugaste perfectamente.'); scores.d++; }
  updateScores();
}

function reset() {
  tablero = Array(9).fill('');
  juegoTerminado = false;
  turnoHumano = true;
  numMov = 0;
  renderBoard();
  setStatus('Haz clic en una celda para comenzar');
  setTurn(true);
}

async function iaFirst() {
  reset();
  turnoHumano = false;
  setTurn(false);
  setStatus('IA calculando primer movimiento...');
  await iaMove();
}

function setMode(m) {
  modo = m;
  document.getElementById('btn-ab').className = 'mode-btn' + (m==='ab'?' active':'');
  document.getElementById('btn-mm').className = 'mode-btn' + (m==='mm'?' active':'');
  document.getElementById('m-modo').textContent = m==='ab'?'Alfa-Beta':'Minimax puro';
  reset();
}

renderBoard();
</script>
</body>
</html>
