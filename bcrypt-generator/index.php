<?php
declare(strict_types=1);

// ─── 处理 AJAX POST ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';

    if ($action === 'generate') {
        $password = $_POST['password'] ?? '';
        $cost     = (int) ($_POST['cost'] ?? 12);

        if ($password === '') {
            echo json_encode(['success' => false, 'error' => '密码不能为空。']);
            exit;
        }
        if (strlen($password) > 72) {
            echo json_encode(['success' => false, 'error' => 'BCrypt 只支持最多 72 个字符。']);
            exit;
        }
        if ($cost < 4 || $cost > 16) {
            echo json_encode(['success' => false, 'error' => '成本因子必须介于 4 到 16 之间。']);
            exit;
        }

        $options = ['cost' => $cost];
        $hash    = password_hash($password, PASSWORD_BCRYPT, $options);
        $info    = password_get_info($hash);

        // 解析 bcrypt 片段：$2y$12$<22 字符盐值><31 字符哈希>
        preg_match('/^(\$2[ayb]\$)(\d{2})\$(.{22})(.{31})$/', $hash, $m);

        echo json_encode([
            'success'    => true,
            'hash'       => $hash,
            'algo'       => $m[1]  ?? '',
            'cost_str'   => $m[2]  ?? '',
            'salt'       => $m[3]  ?? '',
            'hash_part'  => $m[4]  ?? '',
            'algo_name'  => $info['algoName'],
            'needs_rehash' => password_needs_rehash($hash, PASSWORD_BCRYPT, $options),
        ]);

    } elseif ($action === 'verify') {
        $password = $_POST['password'] ?? '';
        $hash     = $_POST['hash']     ?? '';

        if ($password === '' || $hash === '') {
            echo json_encode(['success' => false, 'error' => '两个字段都不能为空。']);
            exit;
        }

        $result = password_verify($password, $hash);

        echo json_encode([
            'success' => true,
            'match'   => $result,
        ]);

    } else {
        echo json_encode(['success' => false, 'error' => '未知操作。']);
    }

    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>BCrypt 哈希生成器 · PHP</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700&family=Unbounded:wght@400;700;900&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="assets/style.css" />
</head>
<body>

<div class="noise"></div>

<header class="site-header">
    <div class="header-inner">
        <div class="logo">
            <span class="logo-php">PHP</span>
            <span class="logo-title">BCrypt</span>
            <span class="logo-sub">password_hash()</span>
        </div>
        <div class="php-version">
            PHP <?= PHP_VERSION ?> &nbsp;·&nbsp; PASSWORD_BCRYPT
        </div>
    </div>
</header>

<main class="main">

    <!-- ── 生成面板 ─────────────────────────────────────── -->
    <section class="panel" id="panel-generate">
        <div class="panel-label">01 / 生成</div>
        <h2 class="panel-title">为密码生成哈希</h2>

        <div class="form-group">
            <label class="form-label" for="gen-password">明文密码</label>
            <div class="input-wrap">
                <input type="password" id="gen-password" class="form-input" placeholder="例如：MyAdminPass@2024" autocomplete="off" maxlength="72" />
                <button class="toggle-eye" id="toggleEye" type="button" aria-label="显示或隐藏密码">
                    <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
                <span class="char-count" id="charCount">0 / 72</span>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="cost-slider">
                成本因子 &mdash; <span id="costLabel">12</span>
                <span class="cost-hint" id="costHint">推荐</span>
            </label>
            <div class="slider-track-wrap">
                <input type="range" id="cost-slider" class="slider" min="4" max="16" value="12" step="1" />
                <div class="slider-marks">
                    <span>4</span><span>8</span><span>12</span><span>16</span>
                </div>
            </div>
            <p class="field-note" id="costNote">每增加 1，哈希耗时就会翻倍。生产环境建议使用 10–13。</p>
        </div>

        <button class="btn-primary" id="btnGenerate" type="button">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            生成哈希
        </button>

        <div class="error-box hidden" id="genError"></div>

        <!-- Output -->
        <div class="output-block hidden" id="outputBlock">
            <div class="output-header">
                <span class="output-label">已生成的哈希</span>
                <button class="btn-copy" id="btnCopy" type="button" data-target="hashOutput">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    复制
                </button>
            </div>
            <div class="hash-display" id="hashOutput"></div>

            <!-- Breakdown -->
            <div class="breakdown-grid">
                <div class="breakdown-cell cell-algo">
                    <span class="bd-label">算法</span>
                    <span class="bd-val" id="bdAlgo"></span>
                </div>
                <div class="breakdown-cell cell-cost">
                    <span class="bd-label">成本</span>
                    <span class="bd-val" id="bdCost"></span>
                </div>
                <div class="breakdown-cell cell-salt">
                    <span class="bd-label">盐值（22 字符）</span>
                    <span class="bd-val" id="bdSalt"></span>
                </div>
                <div class="breakdown-cell cell-hash">
                    <span class="bd-label">哈希（31 字符）</span>
                    <span class="bd-val" id="bdHash"></span>
                </div>
            </div>

            <!-- PHP snippet -->
            <div class="snippet-wrap">
                <div class="snippet-header">
                    <span class="snippet-lang">PHP</span>
                    <button class="btn-copy" id="btnCopySnippet" type="button" data-target="phpSnippet">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        复制
                    </button>
                </div>
                <pre class="php-code" id="phpSnippet"></pre>
            </div>
        </div>
    </section>

    <!-- ── 验证面板 ────────────────────────────────────────── -->
    <section class="panel" id="panel-verify">
        <div class="panel-label">02 / 验证</div>
        <h2 class="panel-title">验证密码</h2>
        <p class="panel-desc">粘贴任意 bcrypt 哈希和一个明文密码。服务器会运行 <code>password_verify()</code> 并返回结果。</p>

        <div class="form-group">
            <label class="form-label" for="ver-password">明文密码</label>
            <input type="password" id="ver-password" class="form-input" placeholder="待测试的密码" autocomplete="off" />
        </div>

        <div class="form-group">
            <label class="form-label" for="ver-hash">BCrypt 哈希</label>
            <input type="text" id="ver-hash" class="form-input mono" placeholder="$2y$12$..." autocomplete="off" />
        </div>

        <button class="btn-secondary" id="btnVerify" type="button">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            验证密码
        </button>

        <div class="error-box hidden" id="verError"></div>
        <div class="verify-result hidden" id="verifyResult"></div>
    </section>

    <!-- ── 信息面板 ──────────────────────────────────────────── -->
    <section class="panel panel-info">
        <div class="panel-label">03 / 参考</div>
        <h2 class="panel-title">BCrypt 快速参考</h2>
        <div class="info-grid">
            <div class="info-card">
                <div class="info-icon">⚙️</div>
                <h3>哈希结构</h3>
                <p>长度为 60 个字符：<code>$2y$</code>（算法）+ 2 位成本因子 + 22 字符盐值 + 31 字符哈希。</p>
            </div>
            <div class="info-card">
                <div class="info-icon">🔑</div>
                <h3>自动加盐</h3>
                <p>PHP 每次都会生成加密安全的随机盐值，无需单独保存。</p>
            </div>
            <div class="info-card">
                <div class="info-icon">🔒</div>
                <h3>72 字符限制</h3>
                <p>BCrypt 会静默截断超过 72 字节的密码。更长的口令建议使用 Argon2id。</p>
            </div>
            <div class="info-card">
                <div class="info-icon">⏱️</div>
                <h3>成本因子</h3>
                <p>每增加 1，哈希时间都会翻倍。建议在你的硬件上控制在 250–500 毫秒。默认值是 10。</p>
            </div>
        </div>
    </section>

</main>

<footer class="site-footer">
    <span>使用 PHP <?= PHP_MAJOR_VERSION ?>.<?= PHP_MINOR_VERSION ?> · <code>PASSWORD_BCRYPT</code> · <?= date('Y') ?> 构建</span>
</footer>

<script src="assets/app.js"></script>
</body>
</html>
