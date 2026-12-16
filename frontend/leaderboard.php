<?php
require_once('common.php');

$board = api('get_leaderboard');

pageTop('Leaderboard');
?>
<h2>Leaderboard</h2>

<?php if (!isSuccess($board)): ?>
  <?php showError(errMsg($board, 'Could not load the leaderboard.')); ?>
<?php else: ?>

  <div class="cards">
    <div class="card"><div class="label">Your rank</div><div class="value">#<?php echo $board['my_rank']; ?> of <?php echo $board['players']; ?></div></div>
    <div class="card"><div class="label">Your total value</div><div class="value"><?php echo fmtUsd($board['my_value']); ?></div></div>
  </div>
  <p class="muted">Everyone starts with $10,000. Total value is your cash plus what your coins are worth right now.</p>

  <h3>Top 10</h3>
  <table>
    <tr>
      <th>Rank</th>
      <th>Player</th>
      <th>Total value</th>
      <th>Profit / loss</th>
    </tr>
    <?php foreach ($board['leaders'] as $p): ?>
      <tr class="<?php if ($p['me']) echo 'me'; ?>">
        <td>#<?php echo $p['rank']; ?></td>
        <td>
          <?php echo h($p['username']); ?>
          <?php if ($p['me']) echo " (you)"; ?>
        </td>
        <td><?php echo fmtUsd($p['total_value']); ?></td>
        <td class="<?php echo upDown($p['profit']); ?>"><?php echo fmtSigned($p['profit']); ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

<?php endif; ?>
<?php pageBottom(); ?>
