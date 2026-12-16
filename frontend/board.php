<?php
require_once('common.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $body = trim($_POST['body']);

    $response = api('add_post', ['title' => $title, 'body' => $body]);

    if (isSuccess($response)) {
        logEvent("info", $_SESSION['username'] . " made a new post: " . $title);
        header("Location: post.php?id=" . $response['post_id']);
        exit();
    }

    $_SESSION['flash'] = ['ok' => false, 'msg' => errMsg($response)];
    header("Location: board.php");
    exit();
}

$posts = api('get_posts');

pageTop('Discussion Board');
?>
<h2>Discussion Board</h2>
<?php showFlash(); ?>

<div class="box">
  <h3>Start a new discussion</h3>
  <form method="POST" action="board.php">
    <input type="text" name="title" placeholder="Title" maxlength="150" required>
    <textarea name="body" rows="4" placeholder="What's on your mind?" maxlength="5000" required></textarea>
    <button type="submit">Post</button>
  </form>
</div>

<h3>Recent posts</h3>
<?php if (!isSuccess($posts)): ?>
  <?php showError(errMsg($posts, 'Could not load posts.')); ?>
<?php elseif (empty($posts['posts'])): ?>
  <p class="muted">No posts yet. Be the first!</p>
<?php else: ?>
  <table>
    <tr>
      <th>Title</th>
      <th>Posted by</th>
      <th>Replies</th>
      <th>Time</th>
    </tr>
    <?php foreach ($posts['posts'] as $p): ?>
      <tr>
        <td><a href="post.php?id=<?php echo $p['id']; ?>"><?php echo h($p['title']); ?></a></td>
        <td><?php echo h($p['username']); ?></td>
        <td><?php echo $p['replies']; ?></td>
        <td><?php echo h($p['time']); ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>
<?php pageBottom(); ?>
