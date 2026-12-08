<?php
require_once __DIR__ . '/api/lib.php';
mango_session_start();

if (!mango_is_admin()) {
    header('Location: login.php');
    exit;
}

$statuses = mango_statuses();
$notice = '';
$error = '';
$editId = isset($_GET['edit']) ? mango_clean($_GET['edit'], 40) : '';
$filter = isset($_GET['status']) ? mango_clean($_GET['status'], 20) : 'all';
if (!isset($statuses[$filter]) && $filter !== 'all') {
    $filter = 'all';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = mango_clean(isset($_POST['action']) ? $_POST['action'] : '', 20);
    $id = mango_clean(isset($_POST['id']) ? $_POST['id'] : '', 40);

    if ($action === 'logout') {
        $_SESSION = array();
        session_destroy();
        header('Location: login.php');
        exit;
    }

    if ($action === 'delete' && $id !== '') {
        if (mango_delete_booking($id)) {
            $notice = 'Обращение удалено';
        } else {
            $error = 'Обращение не найдено';
        }
    } elseif ($action === 'status' && $id !== '') {
        $status = mango_clean(isset($_POST['status']) ? $_POST['status'] : '', 20);
        if (isset($statuses[$status]) && mango_update_booking($id, array('status' => $status))) {
            $notice = 'Статус обновлён: ' . $statuses[$status];
        } else {
            $error = 'Не удалось обновить статус';
        }
    } elseif ($action === 'save' && $id !== '') {
        $saved = mango_update_booking($id, array(
            'name' => isset($_POST['name']) ? $_POST['name'] : '',
            'phone' => isset($_POST['phone']) ? $_POST['phone'] : '',
            'email' => isset($_POST['email']) ? $_POST['email'] : '',
            'service' => isset($_POST['service']) ? $_POST['service'] : '',
            'specialist' => isset($_POST['specialist']) ? $_POST['specialist'] : '',
            'status' => isset($_POST['status']) ? $_POST['status'] : 'new',
            'message' => isset($_POST['message']) ? $_POST['message'] : '',
        ));
        if ($saved) {
            $notice = 'Обращение сохранено';
            $editId = '';
        } else {
            $error = 'Не удалось сохранить';
        }
    }

    $query = $filter !== 'all' ? '?status=' . rawurlencode($filter) : '';
    if ($notice) {
        $query .= ($query ? '&' : '?') . 'ok=1';
    }
    header('Location: admin.php' . $query);
    exit;
}

if (isset($_GET['ok'])) {
    $notice = 'Изменения сохранены';
}

$store = mango_read_store();
$bookings = $store['bookings'];
$counts = array('all' => count($bookings));
foreach ($statuses as $id => $label) {
    $counts[$id] = 0;
}
foreach ($bookings as $item) {
    $st = isset($item['status']) ? $item['status'] : 'new';
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
}

$visible = array();
foreach ($bookings as $item) {
    $st = isset($item['status']) ? $item['status'] : 'new';
    if ($filter === 'all' || $st === $filter) {
        $visible[] = $item;
    }
}

$editing = null;
if ($editId !== '') {
    foreach ($bookings as $item) {
        if (isset($item['id']) && $item['id'] === $editId) {
            $editing = $item;
            break;
        }
    }
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow, noarchive" />
    <title>Обращения — MANGO</title>
    <link rel="icon" href="favicon.svg" type="image/svg+xml" />
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="css/admin.css" />
  </head>
  <body class="admin-body">
    <header class="admin-top">
      <div>
        <p class="admin-brand">MANGO</p>
        <h1>Обращения с сайта</h1>
      </div>
      <div class="admin-top-actions">
        <a class="admin-btn" href="index.html">На сайт</a>
        <form method="post">
          <input type="hidden" name="action" value="logout" />
          <button class="admin-btn" type="submit">Выйти</button>
        </form>
      </div>
    </header>

    <?php if ($notice) { ?><p class="admin-flash"><?php echo h($notice); ?></p><?php } ?>
    <?php if ($error) { ?><p class="admin-error"><?php echo h($error); ?></p><?php } ?>

    <nav class="admin-filters">
      <a class="<?php echo $filter === 'all' ? 'is-active' : ''; ?>" href="admin.php">Все (<?php echo (int) $counts['all']; ?>)</a>
      <?php foreach ($statuses as $id => $label) { ?>
        <a class="<?php echo $filter === $id ? 'is-active' : ''; ?>" href="admin.php?status=<?php echo h($id); ?>"><?php echo h($label); ?> (<?php echo (int) $counts[$id]; ?>)</a>
      <?php } ?>
    </nav>

    <?php if (!$visible) { ?>
      <p class="admin-empty">Обращений пока нет</p>
    <?php } ?>

    <div class="admin-list">
      <?php foreach ($visible as $item) {
          $id = isset($item['id']) ? $item['id'] : '';
          $status = isset($item['status']) ? $item['status'] : 'new';
          $statusLabel = isset($statuses[$status]) ? $statuses[$status] : $status;
          ?>
        <article class="admin-card">
          <div class="admin-card-head">
            <div>
              <h2><?php echo h(isset($item['name']) ? $item['name'] : 'Без имени'); ?></h2>
              <p>
                <?php if (!empty($item['phone'])) { ?>
                  <a href="tel:<?php echo h($item['phone']); ?>"><?php echo h($item['phone']); ?></a>
                <?php } ?>
                <?php if (!empty($item['email'])) { ?>
                  · <?php echo h($item['email']); ?>
                <?php } ?>
              </p>
            </div>
            <span class="admin-status admin-status-<?php echo h($status); ?>"><?php echo h($statusLabel); ?></span>
          </div>
          <p class="admin-meta">
            <?php echo h(isset($item['service']) && $item['service'] !== '' ? $item['service'] : 'Процедура не указана'); ?>
            ·
            <?php echo h(isset($item['specialist']) && $item['specialist'] !== '' ? $item['specialist'] : 'Специалист не указан'); ?>
            ·
            <?php echo h(mango_format_date(isset($item['createdAt']) ? $item['createdAt'] : '')); ?>
          </p>
          <?php if (!empty($item['message'])) { ?>
            <p class="admin-message"><?php echo nl2br(h($item['message'])); ?></p>
          <?php } ?>
          <div class="admin-actions">
            <?php if ($status === 'new') { ?>
              <form method="post">
                <input type="hidden" name="action" value="status" />
                <input type="hidden" name="id" value="<?php echo h($id); ?>" />
                <input type="hidden" name="status" value="confirmed" />
                <button class="admin-btn admin-btn-primary" type="submit">Подтвердить</button>
              </form>
            <?php } ?>
            <?php if ($status === 'confirmed' || $status === 'new') { ?>
              <form method="post">
                <input type="hidden" name="action" value="status" />
                <input type="hidden" name="id" value="<?php echo h($id); ?>" />
                <input type="hidden" name="status" value="done" />
                <button class="admin-btn" type="submit">Отвечено</button>
              </form>
            <?php } ?>
            <a class="admin-btn" href="admin.php?edit=<?php echo h($id); ?><?php echo $filter !== 'all' ? '&status=' . h($filter) : ''; ?>">Изменить</a>
            <form method="post" onsubmit="return confirm('Удалить обращение?');">
              <input type="hidden" name="action" value="delete" />
              <input type="hidden" name="id" value="<?php echo h($id); ?>" />
              <button class="admin-btn admin-btn-danger" type="submit">Удалить</button>
            </form>
          </div>
        </article>
      <?php } ?>
    </div>

    <?php if ($editing) { ?>
      <div class="admin-modal">
        <form method="post" class="admin-modal-card">
          <h2>Редактирование обращения</h2>
          <input type="hidden" name="action" value="save" />
          <input type="hidden" name="id" value="<?php echo h($editing['id']); ?>" />
          <label>ФИО
            <input name="name" value="<?php echo h(isset($editing['name']) ? $editing['name'] : ''); ?>" required />
          </label>
          <label>Телефон
            <input name="phone" value="<?php echo h(isset($editing['phone']) ? $editing['phone'] : ''); ?>" required />
          </label>
          <label>Email
            <input name="email" type="email" value="<?php echo h(isset($editing['email']) ? $editing['email'] : ''); ?>" />
          </label>
          <label>Процедура
            <input name="service" value="<?php echo h(isset($editing['service']) ? $editing['service'] : ''); ?>" />
          </label>
          <label>Специалист
            <input name="specialist" value="<?php echo h(isset($editing['specialist']) ? $editing['specialist'] : ''); ?>" />
          </label>
          <label>Статус
            <select name="status">
              <?php foreach ($statuses as $id => $label) { ?>
                <option value="<?php echo h($id); ?>" <?php echo (isset($editing['status']) && $editing['status'] === $id) ? 'selected' : ''; ?>><?php echo h($label); ?></option>
              <?php } ?>
            </select>
          </label>
          <label>Сообщение
            <textarea name="message" rows="5"><?php echo h(isset($editing['message']) ? $editing['message'] : ''); ?></textarea>
          </label>
          <div class="admin-modal-actions">
            <a class="admin-btn" href="admin.php<?php echo $filter !== 'all' ? '?status=' . h($filter) : ''; ?>">Отмена</a>
            <button class="admin-btn admin-btn-primary" type="submit">Сохранить</button>
          </div>
        </form>
      </div>
    <?php } ?>
  </body>
</html>
