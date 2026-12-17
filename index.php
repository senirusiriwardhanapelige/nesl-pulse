<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/gemini.php';

$pdo = db();

$match = $pdo->query(
    "SELECT f.match_id, h.team_id AS home_id, a.team_id AS away_id, h.team_name AS home, a.team_name AS away
     FROM fixture f
     JOIN team h ON h.team_id = f.home_team_id
     JOIN team a ON a.team_id = f.away_team_id
     WHERE f.match_status = 'live' LIMIT 1"
)->fetch();

$commentary = [];
$stats = [];
if ($match !== false && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simulate_round'])) {
    csrf_check();
    $stmt = $pdo->prepare('SELECT team_id FROM fixture f JOIN team t ON t.team_id IN (f.home_team_id, f.away_team_id) WHERE f.match_id = :m AND t.team_id = :t');
    $stmt->execute([':m' => $match['match_id'], ':t' => (int)$_POST['simulate_round']]);
    if ($stmt->fetchColumn() !== false) {
        $pdo->prepare("INSERT INTO match_event (match_id, event_time, event_type, team_id) VALUES (:m, :time, 'round_won', :t)")
            ->execute([':m' => $match['match_id'], ':time' => date('Y-m-d H:i:s'), ':t' => (int)$_POST['simulate_round']]);
    }
    redirect('index.php');
}

if ($match !== false) {
    $stmt = $pdo->prepare(
        'SELECT e.event_id, e.event_type, e.team_id, t.team_name, f.home_team_id
         FROM match_event e
         JOIN team t ON t.team_id = e.team_id
         JOIN fixture f ON f.match_id = e.match_id
         LEFT JOIN ai_commentary c ON c.event_id = e.event_id
         WHERE e.match_id = :m AND c.event_id IS NULL AND e.event_type = \'round_won\'
         ORDER BY e.event_time, e.event_id'
    );
    $stmt->execute([':m' => $match['match_id']]);
    foreach ($stmt->fetchAll() as $event) {
        $count = $pdo->prepare(
            "SELECT SUM(CASE WHEN e.team_id = f.home_team_id THEN 1 ELSE 0 END) AS home_rounds,
                    SUM(CASE WHEN e.team_id = f.away_team_id THEN 1 ELSE 0 END) AS away_rounds
             FROM match_event e JOIN fixture f ON f.match_id = e.match_id
             WHERE e.match_id = :m AND e.event_type = 'round_won' AND e.event_id <= :id"
        );
        $count->execute([':m' => $match['match_id'], ':id' => $event['event_id']]);
        $atTheTime = $count->fetch();
        $text = generateCommentary([
            'team_name'  => $event['team_name'],
            'event_type' => 'won a round',
            'score'      => $match['home'] . ' ' . (int)$atTheTime['home_rounds'] . ' - ' . (int)$atTheTime['away_rounds'] . ' ' . $match['away'],
        ]);
        if ($text !== null) {
            $pdo->prepare('INSERT INTO ai_commentary (event_id, commentary_text) VALUES (:e, :t)')
                ->execute([':e' => $event['event_id'], ':t' => $text]);
        }
    }

    [$homeScore, $awayScore] = match_score($pdo, (int)$match['match_id']);

    $stmt = $pdo->prepare(
        'SELECT e.event_time, c.commentary_text
         FROM ai_commentary c JOIN match_event e ON e.event_id = c.event_id
         WHERE e.match_id = :m AND c.is_hidden = 0
         ORDER BY e.event_time DESC, e.event_id DESC'
    );
    $stmt->execute([':m' => $match['match_id']]);
    $commentary = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        'SELECT p.player_name, t.team_name, s.kills, s.deaths, s.assists
         FROM player_match_stat s
         JOIN player p ON p.player_id = s.player_id
         JOIN team t ON t.team_id = p.team_id
         WHERE s.match_id = :m ORDER BY s.kills DESC'
    );
    $stmt->execute([':m' => $match['match_id']]);
    $stats = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow_team'])) {
    csrf_check();
    $userId = logged_in_user_id();
    $teamId = (int)$_POST['follow_team'];
    if ($userId === 0) {
        flash('warning', 'Log in to follow teams.');
    } else {
        $stmt = $pdo->prepare('SELECT 1 FROM team WHERE team_id = :t');
        $stmt->execute([':t' => $teamId]);
        if ($stmt->fetchColumn() !== false) {
            $stmt = $pdo->prepare('SELECT 1 FROM follow WHERE user_id = :u AND team_id = :t');
            $stmt->execute([':u' => $userId, ':t' => $teamId]);
            if ($stmt->fetchColumn() !== false) {
                $stmt = $pdo->prepare('DELETE FROM follow WHERE user_id = :u AND team_id = :t');
            } else {
                $stmt = $pdo->prepare('INSERT INTO follow (user_id, team_id) VALUES (:u, :t)');
            }
            $stmt->execute([':u' => $userId, ':t' => $teamId]);
        }
    }
    redirect('index.php');
}

if ($match !== false && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['userInput'])) {
    csrf_check();
    $userInput = trim((string)$_POST['userInput']);
    $facts = $match['home'] . ' ' . $homeScore . ' - ' . $awayScore . ' ' . $match['away'] . ".\nPlayer stats (kills/deaths/assists):\n";
    foreach ($stats as $s) {
        $facts .= $s['player_name'] . ' (' . $s['team_name'] . ') ' . $s['kills'] . '/' . $s['deaths'] . '/' . $s['assists'] . "\n";
    }
    $chat = handleChat($userInput, $facts);
    $_SESSION['chat_errors'] = $chat['errors'];
    if ($chat['answer'] !== null) {
        $_SESSION['last_question'] = $userInput;
        $_SESSION['last_answer'] = $chat['answer'];
    }
    redirect('index.php');
}
$errors = $_SESSION['chat_errors'] ?? [];
unset($_SESSION['chat_errors']);

$stmt = $pdo->prepare(
    'SELECT t.team_id, t.team_name,
            (SELECT COUNT(*) FROM follow f WHERE f.team_id = t.team_id AND f.user_id = :u) AS followed
     FROM team t ORDER BY t.team_name'
);
$stmt->execute([':u' => logged_in_user_id()]);
$teams = $stmt->fetchAll();

render_header('Live match');
?>
<img src="assets/img/hero.svg" class="hero-img mb-4" alt="NeSL Pulse, National eSports League live">
<?php if ($match === false): ?>
    <div class="alert alert-info">There is no live match right now.</div>
<?php else: ?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4"><div class="card-body text-center">
            <span class="badge badge-live mb-2">LIVE</span>
            <div class="d-flex justify-content-center align-items-center gap-3">
                <img src="assets/img/team-<?= (int)$match['home_id'] ?>.svg" class="team-logo" alt="<?= e($match['home']) ?> logo">
                <div class="scoreboard"><?= e($match['home']) ?> <?= $homeScore ?> - <?= $awayScore ?> <?= e($match['away']) ?></div>
                <img src="assets/img/team-<?= (int)$match['away_id'] ?>.svg" class="team-logo" alt="<?= e($match['away']) ?> logo">
            </div>
            <a class="btn btn-sm btn-secondary mt-2" href="index.php">Refresh score</a>
        </div></div>

        <h2 class="h5">Commentary <span class="badge badge-ai">AI generated</span></h2>
        <?php if (!$commentary): ?><p class="text-muted">No commentary yet.</p><?php endif; ?>
        <?php foreach ($commentary as $c): ?>
            <div class="commentary-item">
                <div class="small text-muted"><?= e(date('H:i', strtotime((string)$c['event_time']))) ?></div>
                <?= e($c['commentary_text']) ?>
            </div>
        <?php endforeach; ?>

        <h2 class="h5 mt-4">Player stats</h2>
        <table class="table table-sm">
            <caption class="visually-hidden">Kills, deaths and assists for each player</caption>
            <thead><tr><th scope="col">Player</th><th scope="col">Team</th><th scope="col">Kills</th><th scope="col">Deaths</th><th scope="col">Assists</th></tr></thead>
            <tbody>
            <?php foreach ($stats as $s): ?>
                <tr><td><?= e($s['player_name']) ?></td><td><?= e($s['team_name']) ?></td><td><?= (int)$s['kills'] ?></td><td><?= (int)$s['deaths'] ?></td><td><?= (int)$s['assists'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="col-lg-5">
        <div class="card mb-4"><div class="card-body">
            <h2 class="h6">Simulate a round win (demo)</h2>
            <p class="small text-muted">Adds a match event so Gemini writes a new commentary line.</p>
            <form method="post" class="d-flex gap-2">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-secondary" name="simulate_round" value="<?= (int)$match['home_id'] ?>"><?= e($match['home']) ?></button>
                <button class="btn btn-sm btn-secondary" name="simulate_round" value="<?= (int)$match['away_id'] ?>"><?= e($match['away']) ?></button>
            </form>
        </div></div>
        <h2 class="h5">Chat with AI <span class="badge badge-ai">Gemini</span></h2>
        <form method="post" class="mb-3">
            <?= csrf_field() ?>
            <label class="form-label" for="userInput">Ask something about this match:</label>
            <input type="text" id="userInput" name="userInput" class="form-control mb-2" maxlength="300" required>
            <button type="submit" class="btn btn-accent">Send</button>
        </form>

        <?php if (isset($errors['input'])) : ?>
        <p class="text-danger"><?= e($errors['input']); ?></p>
        <?php endif; ?>
        <?php if (isset($errors['message'])) : ?>
        <p class="text-danger"><?= e($errors['message']); ?></p>
        <?php endif; ?>

        <?php if (!empty($_SESSION['last_answer'])): ?>
            <div class="card mb-3"><div class="card-body">
                <div class="small text-muted">You asked: <?= e($_SESSION['last_question']) ?></div>
                <h3 class="h6 mt-2">AI Response:</h3>
                <p class="mb-0"><?= e($_SESSION['last_answer']) ?></p>
            </div></div>
        <?php endif; ?>
        <h2 class="h5">Follow a team</h2>
        <?php if (logged_in_user_id() === 0): ?>
            <p class="text-muted">Log in to follow teams.</p>
        <?php endif; ?>
        <?php foreach ($teams as $t): ?>
            <form method="post" class="d-flex justify-content-between align-items-center mb-2">
                <?= csrf_field() ?>
                <input type="hidden" name="follow_team" value="<?= (int)$t['team_id'] ?>">
                <span class="d-flex align-items-center gap-2"><img src="assets/img/team-<?= (int)$t['team_id'] ?>.svg" class="team-logo-sm" alt=""><?= e($t['team_name']) ?></span>
                <button class="btn btn-sm <?= $t['followed'] ? 'btn-secondary' : 'btn-accent' ?>"><?= $t['followed'] ? 'Unfollow' : 'Follow' ?></button>
            </form>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
<?php render_footer(); ?>
