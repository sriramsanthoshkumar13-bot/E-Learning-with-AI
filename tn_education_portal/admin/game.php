<?php
/**
 * Tamil Nadu Education Portal - Admin Mini Game
 * Memory Card Matching Game — A quick brain break for admins!
 */

require_once '../includes/config.php';
requireAdmin();

$pageTitle = 'Brain Break 🎮';
$pageIcon = 'gamepad';
$pageSubtitle = 'Take a quick break with a memory game!';

require_once 'includes/header.php';
?>

<style>
    .game-container {
        max-width: 700px;
        margin: 0 auto;
    }

    .game-stats {
        display: flex;
        gap: 20px;
        justify-content: center;
        margin-bottom: 25px;
    }

    .game-stat-box {
        background: white;
        border-radius: 12px;
        padding: 15px 30px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        min-width: 120px;
    }

    .game-stat-box .value {
        font-size: 28px;
        font-weight: 700;
        color: #2c3e50;
    }

    .game-stat-box .label {
        font-size: 12px;
        color: #95a5a6;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-top: 3px;
    }

    .game-stat-box.time .value { color: #e74c3c; }
    .game-stat-box.moves .value { color: #3498db; }
    .game-stat-box.score .value { color: #27ae60; }

    .game-board {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 25px;
    }

    .game-card {
        aspect-ratio: 1;
        border-radius: 12px;
        cursor: pointer;
        position: relative;
        perspective: 800px;
        transition: transform 0.1s ease;
    }

    .game-card:hover { transform: scale(1.03); }
    .game-card.matched { pointer-events: none; }

    .game-card-inner {
        width: 100%;
        height: 100%;
        position: relative;
        transform-style: preserve-3d;
        transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 12px;
    }

    .game-card.flipped .game-card-inner {
        transform: rotateY(180deg);
    }

    .game-card-front, .game-card-back {
        position: absolute;
        width: 100%;
        height: 100%;
        backface-visibility: hidden;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 36px;
    }

    .game-card-front {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: rgba(255,255,255,0.4);
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }

    .game-card-front i { font-size: 28px; }

    .game-card-back {
        transform: rotateY(180deg);
        background: white;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        border: 2px solid #f0f0f0;
    }

    .game-card.matched .game-card-back {
        background: linear-gradient(135deg, #a8edea, #fed6e3);
        border-color: #a8edea;
        animation: matchPop 0.4s ease;
    }

    @keyframes matchPop {
        0% { transform: rotateY(180deg) scale(1); }
        50% { transform: rotateY(180deg) scale(1.15); }
        100% { transform: rotateY(180deg) scale(1); }
    }

    .game-controls {
        display: flex;
        justify-content: center;
        gap: 15px;
    }

    .game-btn {
        padding: 12px 30px;
        border: none;
        border-radius: 10px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .game-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.15); }

    .game-btn.primary {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
    }

    .game-btn.secondary {
        background: #f0f0f0;
        color: #333;
    }

    .game-win-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(0,0,0,0.5);
        backdrop-filter: blur(5px);
        z-index: 9999;
        justify-content: center;
        align-items: center;
    }

    .game-win-overlay.active {
        display: flex;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .game-win-card {
        background: white;
        border-radius: 20px;
        padding: 40px;
        text-align: center;
        max-width: 400px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        animation: slideUp 0.4s ease;
    }

    @keyframes slideUp {
        from { transform: translateY(30px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    .game-win-card .trophy { font-size: 60px; margin-bottom: 15px; }
    .game-win-card h2 { color: #2c3e50; margin-bottom: 5px; }
    .game-win-card p { color: #7f8c8d; margin-bottom: 20px; }

    .game-win-stats {
        display: flex;
        justify-content: center;
        gap: 25px;
        margin-bottom: 25px;
    }

    .game-win-stats div {
        text-align: center;
    }

    .game-win-stats .val {
        font-size: 24px;
        font-weight: 700;
        color: #2c3e50;
    }

    .game-win-stats .lbl {
        font-size: 11px;
        color: #95a5a6;
        text-transform: uppercase;
    }

    .difficulty-select {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-bottom: 20px;
    }

    .diff-btn {
        padding: 8px 20px;
        border: 2px solid #eee;
        border-radius: 8px;
        background: white;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s ease;
    }

    .diff-btn:hover { border-color: #667eea; color: #667eea; }
    .diff-btn.active { background: #667eea; color: white; border-color: #667eea; }
</style>

<div class="game-container reveal">
    <div class="content-card" style="padding: 30px; text-align: center;">
        <h2 style="margin-bottom: 5px;">🧠 Memory Match</h2>
        <p style="color: #7f8c8d; margin-bottom: 20px;">Match all pairs to win! Test your memory.</p>

        <div class="difficulty-select">
            <button class="diff-btn active" onclick="setDifficulty(4)" id="diff4">4×4 Easy</button>
            <button class="diff-btn" onclick="setDifficulty(6)" id="diff6">4×6 Hard</button>
        </div>

        <div class="game-stats">
            <div class="game-stat-box time">
                <div class="value" id="timer">0:00</div>
                <div class="label">Time</div>
            </div>
            <div class="game-stat-box moves">
                <div class="value" id="moves">0</div>
                <div class="label">Moves</div>
            </div>
            <div class="game-stat-box score">
                <div class="value" id="pairs">0/8</div>
                <div class="label">Pairs</div>
            </div>
        </div>

        <div class="game-board" id="gameBoard"></div>

        <div class="game-controls">
            <button class="game-btn primary" onclick="resetGame()">
                <i class="fas fa-redo"></i> New Game
            </button>
            <button class="game-btn secondary" onclick="window.location.href='index.php'">
                <i class="fas fa-arrow-left"></i> Back
            </button>
        </div>
    </div>
</div>

<!-- Win Overlay -->
<div class="game-win-overlay" id="winOverlay">
    <div class="game-win-card">
        <div class="trophy">🏆</div>
        <h2>You Won!</h2>
        <p>Great memory! All pairs matched.</p>
        <div class="game-win-stats">
            <div>
                <div class="val" id="winTime">0:00</div>
                <div class="lbl">Time</div>
            </div>
            <div>
                <div class="val" id="winMoves">0</div>
                <div class="lbl">Moves</div>
            </div>
            <div>
                <div class="val" id="winScore">0</div>
                <div class="lbl">Score</div>
            </div>
        </div>
        <button class="game-btn primary" onclick="closeWin(); resetGame();">
            <i class="fas fa-redo"></i> Play Again
        </button>
    </div>
</div>

<script>
const emojis = ['📚','🎓','✏️','🏫','🧪','🔬','💻','🎯','📐','🌍','🧮','⚡'];
let cards = [];
let flippedCards = [];
let matchedPairs = 0;
let totalPairs = 8;
let moves = 0;
let timerInterval = null;
let seconds = 0;
let isLocked = false;
let cols = 4;

function setDifficulty(c) {
    cols = c;
    document.querySelectorAll('.diff-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('diff' + c).classList.add('active');
    totalPairs = (4 * c) / 2;
    resetGame();
}

function shuffle(arr) {
    for (let i = arr.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [arr[i], arr[j]] = [arr[j], arr[i]];
    }
    return arr;
}

function resetGame() {
    clearInterval(timerInterval);
    seconds = 0;
    moves = 0;
    matchedPairs = 0;
    flippedCards = [];
    isLocked = false;
    timerInterval = null;

    document.getElementById('timer').textContent = '0:00';
    document.getElementById('moves').textContent = '0';
    document.getElementById('pairs').textContent = '0/' + totalPairs;

    const board = document.getElementById('gameBoard');
    board.style.gridTemplateColumns = `repeat(${cols}, 1fr)`;
    
    const selected = emojis.slice(0, totalPairs);
    cards = shuffle([...selected, ...selected]);

    board.innerHTML = cards.map((emoji, i) => `
        <div class="game-card" onclick="flipCard(${i})" id="card${i}">
            <div class="game-card-inner">
                <div class="game-card-front"><i class="fas fa-question"></i></div>
                <div class="game-card-back">${emoji}</div>
            </div>
        </div>
    `).join('');
}

function startTimer() {
    if (timerInterval) return;
    timerInterval = setInterval(() => {
        seconds++;
        const m = Math.floor(seconds / 60);
        const s = seconds % 60;
        document.getElementById('timer').textContent = m + ':' + (s < 10 ? '0' : '') + s;
    }, 1000);
}

function flipCard(index) {
    if (isLocked) return;
    const card = document.getElementById('card' + index);
    if (card.classList.contains('flipped') || card.classList.contains('matched')) return;

    startTimer();
    card.classList.add('flipped');
    flippedCards.push({ index, emoji: cards[index], el: card });

    if (flippedCards.length === 2) {
        moves++;
        document.getElementById('moves').textContent = moves;

        if (flippedCards[0].emoji === flippedCards[1].emoji) {
            // Match!
            flippedCards[0].el.classList.add('matched');
            flippedCards[1].el.classList.add('matched');
            matchedPairs++;
            document.getElementById('pairs').textContent = matchedPairs + '/' + totalPairs;
            flippedCards = [];

            if (matchedPairs === totalPairs) {
                clearInterval(timerInterval);
                setTimeout(showWin, 500);
            }
        } else {
            // No match — flip back
            isLocked = true;
            setTimeout(() => {
                flippedCards[0].el.classList.remove('flipped');
                flippedCards[1].el.classList.remove('flipped');
                flippedCards = [];
                isLocked = false;
            }, 800);
        }
    }
}

function showWin() {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    const timeStr = m + ':' + (s < 10 ? '0' : '') + s;
    const score = Math.max(0, 1000 - (moves * 10) - (seconds * 2));

    document.getElementById('winTime').textContent = timeStr;
    document.getElementById('winMoves').textContent = moves;
    document.getElementById('winScore').textContent = score;
    document.getElementById('winOverlay').classList.add('active');
}

function closeWin() {
    document.getElementById('winOverlay').classList.remove('active');
}

document.getElementById('winOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeWin();
});

// Init
resetGame();
</script>

<?php require_once 'includes/footer.php'; ?>
