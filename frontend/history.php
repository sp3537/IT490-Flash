<?php
require_once('common.php');

$coin = "";
if (isset($_GET['coin'])) {
    $coin = $_GET['coin'];
}

$side = "";
if (isset($_GET['side'])) {
    $side = $_GET['side'];
}

$history = api('get_trade_history', ['coin' => $coin, 'side' => $side]);

pageTop('Trade History');
?>
<h2>Trade History</h2>

<?php if (!isSuccess($history)): ?>
  <?php showError(errMsg($history, 'Could not load your trade history.')); ?>
<?php else: ?>

  <form method="GET" action="history.php">
    Coin:
    <select name="coin">
      <option value="">All coins</option>
      <?php
      foreach ($history['coins'] as $c) {
          $selected = "";
          if ($c == $coin) {
              $selected = "selected";
          }
          echo "<option value='" . h($c) . "' " . $selected . ">" . h($c) . "</option>";
      }
      ?>
    </select>

    Type:
    <select name="side">
      <option value="">Buys and sells</option>
      <option value="buy" <?php if ($side == "buy") echo "selected"; ?>>Buys only</option>
      <option value="sell" <?php if ($side == "sell") echo "selected"; ?>>Sells only</option>
    </select>

    <button type="submit">Filter</button>
  </form>

  <div class="cards">
    <div class="card"><div class="label">Number of trades</div><div class="value"><?php echo $history['count']; ?></div></div>
    <div class="card"><div class="label">Total bought</div><div class="value"><?php echo fmtUsd($history['total_bought']); ?></div></div>
    <div class="card"><div class="label">Total sold</div><div class="value"><?php echo fmtUsd($history['total_sold']); ?></div></div>
  </div>

  <?php if (empty($history['trades'])): ?>
    <p class="muted">No trades found.</p>
  <?php else: ?>
    <table>
      <tr>
        <th>Time</th>
        <th>Type</th>
        <th>Coin</th>
        <th>Amount</th>
        <th>Price</th>
        <th>Total</th>
        <th>Price now</th>
        <th>Change since</th>
      </tr>
      <?php foreach ($history['trades'] as $t): ?>
        <tr>
          <td><?php echo h($t['time']); ?></td>
          <td><?php echo h(strtoupper($t['side'])); ?></td>
          <td><a href="coin.php?id=<?php echo urlencode($t['coin_id']); ?>"><?php echo h(strtoupper($t['symbol'])); ?></a></td>
          <td><?php echo fmtAmount($t['amount']); ?></td>
          <td><?php echo fmtPrice($t['price']); ?></td>
          <td><?php echo fmtUsd($t['total']); ?></td>
          <td><?php echo fmtPrice($t['price_now']); ?></td>
          <td class="<?php echo upDown($t['change']); ?>"><?php echo fmtSigned($t['change']); ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

<?php endif; ?>
<?php pageBottom(); ?>
