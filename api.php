<?php
header("Content-Type:application/json;charset=utf-8");
header("Access-Control-Allow-Origin:*");

$configFile = 'config.json';
if (!file_exists($configFile)) {
    file_put_contents($configFile, json_encode([
        'db_host' => 'localhost',
        'db_user' => 'root',
        'db_pwd' => '',
        'db_name' => 'ktv_system',
        'lyric_color' => '#ffffff',
        'lyric_active_color' => '#ff3c3c',
        'lyric_size' => 28,
        'volume' => 80
    ]));
}

$config = json_decode(file_get_contents($configFile), true) ?: [];
$host = $config['db_host'] ?? 'localhost';
$user = $config['db_user'] ?? 'root';
$pwd = $config['db_pwd'] ?? '';
$dbname = $config['db_name'] ?? 'ktv_system';

$conn = @new mysqli($host, $user, $pwd, $dbname);
if ($conn->connect_error) {
    echo json_encode(['code' => 1, 'msg' => '数据库连接失败']);
    exit;
}

$action = $_GET['action'] ?? '';

// 管理员登录
if ($action == 'admin_login') {
    $user = $_POST['user'] ?? '';
    $pwd = $_POST['pwd'] ?? '';
    if ($user === 'admin' && $pwd === 'admin888') {
        echo json_encode(['code' => 0]);
    } else {
        echo json_encode(['code' => 1, 'msg' => '账号密码错误']);
    }
    exit;
}

// 保存配置
if ($action == 'save_config') {
    file_put_contents($configFile, json_encode($_POST));
    echo json_encode(['code' => 0, 'msg' => '保存成功']);
    exit;
}

// 获取配置
if ($action == 'get_config') {
    echo json_encode(['code' => 0, 'data' => $config]);
    exit;
}

// 用户注册
if ($action == 'reg') {
    $user = $_POST['user'];
    $pwd = $_POST['pwd'];
    $r = $conn->query("SELECT id FROM users WHERE username='$user'");
    if ($r->num_rows > 0) {
        echo json_encode(['code' => 1, 'msg' => '用户名已存在']);
    } else {
        $conn->query("INSERT INTO users (username,password) VALUES ('$user','$pwd')");
        echo json_encode(['code' => 0, 'msg' => '注册成功']);
    }
    exit;
}

// 用户登录
if ($action == 'login') {
    $user = $_POST['user'];
    $pwd = $_POST['pwd'];
    $r = $conn->query("SELECT id FROM users WHERE username='$user' AND password='$pwd'");
    if ($r->num_rows > 0) {
        $uid = $r->fetch_row()[0];
        echo json_encode(['code' => 0, 'uid' => $uid]);
    } else {
        echo json_encode(['code' => 1, 'msg' => '账号密码错误']);
    }
    exit;
}

// 添加点歌（自动排序）
if ($action == 'add_song') {
    $uid = $_POST['uid'];
    $tid = $_POST['tid'];
    $name = $_POST['name'];
    $artist = $_POST['artist'];
    $source = $_POST['source'];
    
    $r = $conn->query("SELECT MAX(sort) as m FROM song_list WHERE user_id='$uid'");
    $max = $r->fetch_assoc()['m'] ?? 0;
    $newSort = $max + 1;

    $conn->query("INSERT INTO song_list (user_id,track_id,song_name,artist,source,sort) VALUES ('$uid','$tid','$name','$artist','$source','$newSort')");
    echo json_encode(['code' => 0]);
    exit;
}

// 获取列表
if ($action == 'my_list') {
    $uid = $_GET['uid'];
    $r = $conn->query("SELECT id,track_id,song_name,artist,source FROM song_list WHERE user_id='$uid' ORDER BY sort ASC,id ASC");
    $list = [];
    while ($row = $r->fetch_assoc()) $list[] = $row;
    echo json_encode(['code' => 0, 'data' => $list]);
    exit;
}

// 删除歌曲
if ($action == 'del_song') {
    $id = $_GET['id'];
    $conn->query("DELETE FROM song_list WHERE id='$id'");
    echo json_encode(['code' => 0]);
    exit;
}

// ✅ 修复：上移/下移改为交换排序（彻底解决sort重复）
if ($action == 'sort') {
    $id = intval($_POST['id']);
    $type = $_POST['type'];

    // 1. 获取当前歌曲信息（必须带user_id，确保只操作同用户）
    $row = $conn->query("SELECT user_id, sort FROM song_list WHERE id = $id")->fetch_assoc();
    if (!$row) {
        echo json_encode(['code' => 1, 'msg' => '歌曲不存在']);
        exit;
    }
    $uid = $row['user_id'];
    $currentSort = $row['sort'];

    if ($type === 'up') {
        // 上移：找同用户、sort < currentSort 的最大sort（上一首）
        $prev = $conn->query("SELECT id, sort FROM song_list WHERE user_id = $uid AND sort < $currentSort ORDER BY sort DESC LIMIT 1")->fetch_assoc();
        if ($prev) {
            // 交换当前与上一首的sort
            $conn->query("UPDATE song_list SET sort = {$prev['sort']} WHERE id = $id");
            $conn->query("UPDATE song_list SET sort = $currentSort WHERE id = {$prev['id']}");
        }
    } elseif ($type === 'down') {
        // 下移：找同用户、sort > currentSort 的最小sort（下一首）
        $next = $conn->query("SELECT id, sort FROM song_list WHERE user_id = $uid AND sort > $currentSort ORDER BY sort ASC LIMIT 1")->fetch_assoc();
        if ($next) {
            // 交换当前与下一首的sort
            $conn->query("UPDATE song_list SET sort = {$next['sort']} WHERE id = $id");
            $conn->query("UPDATE song_list SET sort = $currentSort WHERE id = {$next['id']}");
        }
    }

    echo json_encode(['code' => 0]);
    exit;
}

echo json_encode(['code' => 1, 'msg' => '无效请求']);
?>