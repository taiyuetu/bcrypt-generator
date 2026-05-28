'use strict';

/* ─── DOM refs ──────────────────────────────────────────────── */
const genPasswordInput = document.getElementById('gen-password');
const toggleEye        = document.getElementById('toggleEye');
const eyeIcon          = document.getElementById('eyeIcon');
const charCount        = document.getElementById('charCount');
const costSlider       = document.getElementById('cost-slider');
const costLabel        = document.getElementById('costLabel');
const costHint         = document.getElementById('costHint');
const costNote         = document.getElementById('costNote');
const btnGenerate      = document.getElementById('btnGenerate');
const genError         = document.getElementById('genError');
const outputBlock      = document.getElementById('outputBlock');
const hashOutput       = document.getElementById('hashOutput');
const btnCopy          = document.getElementById('btnCopy');
const btnCopySnippet   = document.getElementById('btnCopySnippet');
const bdAlgo           = document.getElementById('bdAlgo');
const bdCost           = document.getElementById('bdCost');
const bdSalt           = document.getElementById('bdSalt');
const bdHash           = document.getElementById('bdHash');
const phpSnippet       = document.getElementById('phpSnippet');

const verPasswordInput = document.getElementById('ver-password');
const verHashInput     = document.getElementById('ver-hash');
const btnVerify        = document.getElementById('btnVerify');
const verError         = document.getElementById('verError');
const verifyResult     = document.getElementById('verifyResult');

/* ─── Helpers ───────────────────────────────────────────────── */
function showError(el, msg) {
    el.textContent = msg;
    el.classList.remove('hidden');
}

function hideError(el) {
    el.classList.add('hidden');
}

function setLoading(btn, loading, originalHTML) {
    if (loading) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> 处理中…';
    } else {
        btn.disabled = false;
        btn.innerHTML = originalHTML;
    }
}

async function postAjax(data) {
    const body = new URLSearchParams(data);
    const res = await fetch(window.location.pathname, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body,
    });
    if (!res.ok) throw new Error('服务器错误：' + res.status);
    return res.json();
}

function escapeHtml(str) {
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/* ─── 复制到剪贴板 ─────────────────────────────────────── */
function setupCopyBtn(btn, getTextFn) {
    btn.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(getTextFn());
            btn.classList.add('copied');
            const orig = btn.innerHTML;
            btn.innerHTML = btn.innerHTML.replace('复制', '已复制');
            setTimeout(() => {
                btn.classList.remove('copied');
                btn.innerHTML = orig;
            }, 2000);
        } catch {
            /* fallback: select text */
        }
    });
}

setupCopyBtn(btnCopy, () => hashOutput.textContent);
setupCopyBtn(btnCopySnippet, () => phpSnippet.textContent);

/* ─── Password visibility toggle ────────────────────────────── */
toggleEye.addEventListener('click', () => {
    const isPass = genPasswordInput.type === 'password';
    genPasswordInput.type = isPass ? 'text' : 'password';
    eyeIcon.innerHTML = isPass
        ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>'
        : '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>';
});

/* ─── Character counter ─────────────────────────────────────── */
genPasswordInput.addEventListener('input', () => {
    const len = genPasswordInput.value.length;
    charCount.textContent = len + ' / 72';
    charCount.style.color = len > 64 ? '#FF5F5F' : '';
});

/* ─── Cost slider ───────────────────────────────────────────── */
const COST_HINTS = {
    4:  ['过快', '仅用于测试，不安全。'],
    5:  ['过快', '仅用于测试，不安全。'],
    6:  ['较快', '不建议用于生产环境。'],
    7:  ['较快', '不建议用于生产环境。'],
    8:  ['较低', '适用于低价值账户。'],
    9:  ['较低', '适用于低价值账户。'],
    10: ['默认', 'PHP 默认值，适合大多数应用。'],
    11: ['良好', '适合生产环境的稳妥选择。'],
    12: ['推荐', '每增加 1，哈希耗时就会翻倍。生产环境建议使用 10–13。'],
    13: ['强', '适合敏感账户。'],
    14: ['很强', '频繁登录时可能会感觉较慢。'],
    15: ['极强', '服务器负载较高，请谨慎考虑。'],
    16: ['最大', '非常慢，仅适合特殊用途。'],
};

costSlider.addEventListener('input', () => {
    const v = parseInt(costSlider.value);
    costLabel.textContent = v;
    const [hint, note] = COST_HINTS[v] ?? ['', ''];
    costHint.textContent = hint;
    costNote.textContent = note;
});

/* ─── 生成 ──────────────────────────────────────────────── */
const genBtnHTML = btnGenerate.innerHTML;

btnGenerate.addEventListener('click', async () => {
    hideError(genError);
    const password = genPasswordInput.value;
    const cost     = costSlider.value;

    if (!password) { showError(genError, '密码不能为空。'); return; }

    setLoading(btnGenerate, true, genBtnHTML);

    try {
        const data = await postAjax({ action: 'generate', password, cost });

        if (!data.success) {
            showError(genError, data.error);
        } else {
            renderOutput(data, password, cost);
        }
    } catch (e) {
        showError(genError, '网络错误 - PHP 服务器是否正在运行？');
    }

    setLoading(btnGenerate, false, genBtnHTML);
});

/* ─── Render output ─────────────────────────────────────────── */
function renderOutput(data, password, cost) {
    hashOutput.textContent = data.hash;
    bdAlgo.textContent     = data.algo;
    bdCost.textContent     = data.cost_str;
    bdSalt.textContent     = data.salt;
    bdHash.textContent     = data.hash_part;

    const pw   = escapeHtml(password);
    const hash = escapeHtml(data.hash);

    phpSnippet.innerHTML =
`<span class="cmt">// ── 生成 ──────────────────────────────────────────────</span>
<span class="var">$password</span> = <span class="str">'${pw}'</span>;
<span class="var">$options</span>  = [<span class="str">'cost'</span> => <span class="num">${cost}</span>];

<span class="var">$hash</span> = <span class="fn">password_hash</span>(<span class="var">$password</span>, <span class="cn">PASSWORD_BCRYPT</span>, <span class="var">$options</span>);
<span class="cmt">// $hash = '${hash}'</span>

<span class="cmt">// ── 稍后验证 ──────────────────────────────────────────</span>
<span class="kw">if</span> (<span class="fn">password_verify</span>(<span class="var">$inputPassword</span>, <span class="var">$hash</span>)) {
    <span class="cmt">// ✓  密码正确 - 允许访问</span>
} <span class="kw">else</span> {
    <span class="cmt">// ✗  密码不匹配 - 拒绝访问</span>
}

<span class="cmt">// ── 检查是否需要重新哈希（在提升成本因子后） ─────────</span>
<span class="kw">if</span> (<span class="fn">password_needs_rehash</span>(<span class="var">$hash</span>, <span class="cn">PASSWORD_BCRYPT</span>, <span class="var">$options</span>)) {
    <span class="var">$newHash</span> = <span class="fn">password_hash</span>(<span class="var">$inputPassword</span>, <span class="cn">PASSWORD_BCRYPT</span>, <span class="var">$options</span>);
    <span class="cmt">// 将 $newHash 存入数据库</span>
}`;

    outputBlock.classList.remove('hidden');
    outputBlock.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

    /* 自动填充验证面板 */
    verHashInput.value = data.hash;
}

/* ─── 验证 ────────────────────────────────────────────────── */
const verBtnHTML = btnVerify.innerHTML;

btnVerify.addEventListener('click', async () => {
    hideError(verError);
    verifyResult.classList.add('hidden');

    const password = verPasswordInput.value;
    const hash     = verHashInput.value.trim();

    if (!password || !hash) {
        showError(verError, '密码和哈希都不能为空。');
        return;
    }

    setLoading(btnVerify, true, verBtnHTML);

    try {
        const data = await postAjax({ action: 'verify', password, hash });

        if (!data.success) {
            showError(verError, data.error);
        } else {
            verifyResult.className = 'verify-result ' + (data.match ? 'match' : 'no-match');
            verifyResult.innerHTML = data.match
                ? '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> password_verify() → <code style="font-family:monospace;font-size:13px;">true</code> &nbsp;- 密码匹配！'
                : '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> password_verify() → <code style="font-family:monospace;font-size:13px;">false</code> &nbsp;- 密码不匹配。';
            verifyResult.classList.remove('hidden');
        }
    } catch (e) {
        showError(verError, '网络错误 - PHP 服务器是否正在运行？');
    }

    setLoading(btnVerify, false, verBtnHTML);
});

/* ─── 回车快捷键 ───────────────────────────────────── */
genPasswordInput.addEventListener('keydown', e => {
    if (e.key === 'Enter') btnGenerate.click();
});
verPasswordInput.addEventListener('keydown', e => {
    if (e.key === 'Enter') btnVerify.click();
});
verHashInput.addEventListener('keydown', e => {
    if (e.key === 'Enter') btnVerify.click();
});
