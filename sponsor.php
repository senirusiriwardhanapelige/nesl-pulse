<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

// From my Task 1 AI log (problem 3: anonymous sponsor report)
function getSponsorReport(PDO $pdo, int $sponsorId, int $campaignId): ?array
{
    $check = $pdo->prepare('SELECT 1 FROM campaign WHERE campaign_id = :c AND sponsor_id = :s');
    $check->execute([':c' => $campaignId, ':s' => $sponsorId]);
    if ($check->fetchColumn() === false) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT region_name, fan_count, engagement_count
         FROM campaign_stat WHERE campaign_id = :c ORDER BY region_name'
    );
    $stmt->execute([':c' => $campaignId]);

    $rows = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $row['hidden'] = (int)$row['fan_count'] < MIN_GROUP_SIZE;
        if ($row['hidden']) {
            $row['fan_count'] = null;
            $row['engagement_count'] = null;
        }
        $rows[] = $row;
    }
    return $rows;
}

function renderReportRow(array $row): string
{
    $region = htmlspecialchars((string)$row['region_name'], ENT_QUOTES, 'UTF-8');
    if ($row['hidden']) {
        return "<tr><td>$region</td><td colspan=\"2\">Hidden to protect privacy</td></tr>";
    }
    return "<tr><td>$region</td><td>" . (int)$row['fan_count'] . '</td><td>' . (int)$row['engagement_count'] . '</td></tr>';
}


if (current_role() !== 'sponsor') {
    http_response_code(403);
    render_header('Sponsor report');
    echo '<div class="alert alert-warning">Only sponsor accounts can see this page.</div>';
    render_footer();
    exit;
}

$pdo = db();
$stmt = $pdo->prepare('SELECT campaign_id, campaign_name FROM campaign WHERE sponsor_id = :s ORDER BY campaign_name');
$stmt->execute([':s' => logged_in_user_id()]);
$campaigns = $stmt->fetchAll();

render_header('Sponsor report');
?>
<p class="text-muted">Regions with fewer than <?= MIN_GROUP_SIZE ?> fans are hidden so no fan can be identified.</p>
<?php if (!$campaigns): ?><p class="text-muted">You have no campaigns yet.</p><?php endif; ?>
<?php foreach ($campaigns as $campaign): ?>
    <?php $rows = getSponsorReport($pdo, logged_in_user_id(), (int)$campaign['campaign_id']) ?? []; ?>
    <h2 class="h5 mt-4"><?= e($campaign['campaign_name']) ?></h2>
    <table class="table">
        <thead><tr><th scope="col">Region</th><th scope="col">Fans</th><th scope="col">Engagements</th></tr></thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <?= renderReportRow($row) ?>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endforeach; ?>
<?php render_footer(); ?>
