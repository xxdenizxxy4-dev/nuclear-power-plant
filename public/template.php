<?php
$user = currentUser();
$base = config()['app']['base_url'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NovaChat</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header>
        <h1>NovaChat</h1>
        <?php if ($user): ?>
            <nav>
                <a href="?page=dashboard">Panel</a>
                <a href="?page=logout">Çıkış</a>
            </nav>
        <?php endif; ?>
    </header>

    <?php if ($errors): ?>
        <div class="alert error"><?php foreach ($errors as $error) { echo '<p>' . e($error) . '</p>'; } ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($page === 'register' || (!$user && $page !== 'login')): ?>
        <section class="card">
            <h2>Kayıt Ol</h2>
            <form method="post">
                <input type="hidden" name="action" value="register">
                <label>Kullanıcı adı</label>
                <input name="username" required>
                <label>Şifre</label>
                <input type="password" name="password" required>
                <button type="submit">Hesap Oluştur</button>
            </form>
            <p>Zaten hesabın var mı? <a href="?page=login">Giriş Yap</a></p>
        </section>
    <?php elseif (!$user || $page === 'login'): ?>
        <section class="card">
            <h2>Giriş Yap</h2>
            <form method="post">
                <input type="hidden" name="action" value="login">
                <label>Kullanıcı adı</label>
                <input name="username" required>
                <label>Şifre</label>
                <input type="password" name="password" required>
                <button type="submit">Giriş</button>
            </form>
            <p>Hesabın yok mu? <a href="?page=register">Kayıt Ol</a></p>
        </section>
    <?php elseif ($page === 'dashboard'): ?>
        <?php
        $friendStmt = db()->prepare('SELECT u.id, u.username FROM friendships f JOIN users u ON u.id = f.friend_id WHERE f.user_id = ? ORDER BY u.username');
        $friendStmt->execute([$user['id']]);
        $friends = $friendStmt->fetchAll();

        $groupStmt = db()->prepare('SELECT g.id, g.name FROM group_members gm JOIN groups_chat g ON g.id = gm.group_id WHERE gm.user_id = ? ORDER BY g.name');
        $groupStmt->execute([$user['id']]);
        $groups = $groupStmt->fetchAll();

        $query = trim($_GET['q'] ?? '');
        $usersFound = [];
        if ($query !== '') {
            $search = db()->prepare('SELECT id, username FROM users WHERE username LIKE ? AND id != ? LIMIT 20');
            $search->execute(['%' . $query . '%', $user['id']]);
            $usersFound = $search->fetchAll();
        }
        ?>
        <section class="grid">
            <div class="card">
                <h2>Merhaba, <?= e($user['username']) ?></h2>
                <form method="get">
                    <input type="hidden" name="page" value="dashboard">
                    <label>Kullanıcı/Grup Ara</label>
                    <input name="q" value="<?= e($query) ?>" placeholder="ör. ali veya yazılım kulübü">
                    <button type="submit">Ara</button>
                </form>
                <?php foreach ($usersFound as $u): ?>
                    <div class="row">
                        <span>@<?= e($u['username']) ?></span>
                        <form method="post">
                            <input type="hidden" name="action" value="add_friend">
                            <input type="hidden" name="target_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit">Arkadaş Ekle</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card">
                <h3>Arkadaşların</h3>
                <?php foreach ($friends as $f): ?>
                    <a class="pill" href="?page=chat&type=dm&id=<?= (int)$f['id'] ?>">@<?= e($f['username']) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="card">
                <h3>Grupların</h3>
                <form method="post">
                    <input type="hidden" name="action" value="create_group">
                    <input name="group_name" placeholder="Yeni grup adı" required>
                    <button type="submit">Grup Oluştur</button>
                </form>
                <?php foreach ($groups as $g): ?>
                    <a class="pill" href="?page=chat&type=group&id=<?= (int)$g['id'] ?>">#<?= e($g['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php elseif ($page === 'chat'): ?>
        <?php
        $type = ($_GET['type'] ?? 'dm') === 'group' ? 'group' : 'dm';
        $id = (int)($_GET['id'] ?? 0);

        if ($type === 'dm') {
            $titleStmt = db()->prepare('SELECT username AS title FROM users WHERE id = ?');
            $titleStmt->execute([$id]);
        } else {
            $titleStmt = db()->prepare('SELECT name AS title FROM groups_chat WHERE id = ?');
            $titleStmt->execute([$id]);
        }
        $title = $titleStmt->fetch()['title'] ?? 'Sohbet';

        $msgStmt = db()->prepare('SELECT m.*, u.username FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.conversation_type = ? AND m.conversation_id = ? ORDER BY m.created_at ASC LIMIT 150');
        $msgStmt->execute([$type, $id]);
        $messages = $msgStmt->fetchAll();
        ?>
        <section class="chat card">
            <h2><?= $type === 'dm' ? '@' : '#'; ?><?= e($title) ?></h2>
            <div class="messages">
                <?php foreach ($messages as $msg): ?>
                    <article class="message">
                        <strong><?= e($msg['username']) ?></strong>
                        <span class="time"><?= e($msg['created_at']) ?></span>
                        <?php if ($msg['message_text']): ?><p><?= nl2br(e($msg['message_text'])) ?></p><?php endif; ?>
                        <?php if ($msg['file_path']): ?>
                            <?php if (str_starts_with((string)$msg['file_type'], 'image/')): ?>
                                <a href="../<?= e($msg['file_path']) ?>" target="_blank"><img src="../<?= e($msg['file_path']) ?>" alt="resim"></a>
                            <?php else: ?>
                                <a href="../<?= e($msg['file_path']) ?>" target="_blank">📎 <?= e($msg['original_name'] ?: 'Dosya indir') ?></a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <form method="post" enctype="multipart/form-data" class="composer">
                <input type="hidden" name="action" value="send_message">
                <input type="hidden" name="conversation_type" value="<?= e($type) ?>">
                <input type="hidden" name="conversation_id" value="<?= $id ?>">
                <textarea name="message" placeholder="Mesaj yaz..."></textarea>
                <input type="file" name="attachment">
                <button type="submit">Gönder</button>
            </form>
        </section>
    <?php endif; ?>
</div>
</body>
</html>
