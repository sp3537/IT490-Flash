<?php
require_once('common.php');

$postId = 0;
if (isset($_GET['id'])) {
    $postId = (int)$_GET['id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];

    if ($action == "reply") {
        $body = trim($_POST['body']);
        $response = api('add_reply', ['post_id' => $postId, 'body' => $body]);
        $_SESSION['flash'] = ['ok' => isSuccess($response), 'msg' => errMsg($response)];
        header("Location: post.php?id=" . $postId);
        exit();
    }

    if ($action == "delete") {
        $response = api('delete_post', ['post_id' => $postId]);
        $_SESSION['flash'] = ['ok' => isSuccess($response), 'msg' => errMsg($response)];
        if (isSuccess($response)) {
            logEvent("info", $_SESSION['username'] . " deleted post " . $postId);
            header("Location: board.php");
        } else {
            header("Location: post.php?id=" . $postId);
        }
        exit();
    }
}

$result = api('get_post', ['post_id' => $postId]);

pageTop('Discussion');
?>
<p><a href="board.php">&larr; Back to the board</a></p>
<?php showFlash(); ?>

<?php if (!isSuccess($result)): ?>
  <?php showError(errMsg($result, 'Could not load this post.')); ?>
<?php else: ?>
  <?php $post = $result['post']; ?>

  <h2><?php echo h($post['title']); ?></h2>
  <p class="muted">Posted by <?php echo h($post['username']); ?> on <?php echo h($post['time']); ?></p>
  <div class="box"><?php echo nl2br(h($post['body'])); ?></div>

  <?php if ($post['mine']): ?>
    <form method="POST" action="post.php?id=<?php echo $postId; ?>">
      <input type="hidden" name="action" value="delete">
      <button class="sell" type="submit">Delete my post</button>
    </form>
  <?php endif; ?>

  <h3>Replies (<?php echo count($result['replies']); ?>)</h3>
  <?php if (empty($result['replies'])): ?>
    <p class="muted">No replies yet.</p>
  <?php else: ?>
    <?php foreach ($result['replies'] as $r): ?>
      <div class="box">
        <p class="muted"><?php echo h($r['username']); ?> said on <?php echo h($r['time']); ?>:</p>
        <?php echo nl2br(h($r['body'])); ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="box">
    <h3>Leave a reply</h3>
    <form method="POST" action="post.php?id=<?php echo $postId; ?>">
      <input type="hidden" name="action" value="reply">
      <textarea name="body" rows="3" maxlength="5000" required></textarea>
      <button type="submit">Reply</button>
    </form>
  </div>

<?php endif; ?>
<?php pageBottom(); ?>
