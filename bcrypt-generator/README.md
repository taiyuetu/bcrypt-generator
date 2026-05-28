# PHP BCrypt 哈希生成器

一个简洁、真实可用的 PHP 网页应用，用于通过 PHP 原生的 `password_hash()` 和 `password_verify()` 函数生成并验证 `PASSWORD_BCRYPT` 哈希。

## 环境要求

- PHP 7.4+（已在 PHP 8.x 上测试）
- 任意 Web 服务器：Apache、Nginx，或者 PHP 内置服务器

## 快速开始

### 方案 1 - PHP 内置服务器（最快）
```bash
cd bcrypt-generator
php -S localhost:8080
```
然后打开：http://localhost:8080

### 方案 2 - Apache / Nginx
将 `bcrypt-generator/` 文件夹放到你的 Web 根目录中，例如 `/var/www/html/`，然后访问对应 URL。

### 方案 3 - Laravel Valet / MAMP / XAMPP
把文件夹放到你的 Web 目录中，并通过本地域名访问。

## 项目结构

```
bcrypt-generator/
├── index.php          # 主应用 - 同时处理 UI 和 AJAX 接口
├── assets/
│   ├── style.css      # 所有样式
│   └── app.js         # AJAX + UI 交互
└── README.md
```

## 功能

- **生成** - 在服务器端真实调用 `password_hash($password, PASSWORD_BCRYPT, ['cost' => N])`
- **可调成本因子** - 4 到 16 的滑块，并按级别显示提示
- **哈希拆解** - 将 60 字符的哈希拆分为算法 / 成本 / 盐值 / 哈希段
- **PHP 代码片段** - 可直接复制的示例代码，展示 `password_hash()` + `password_verify()` + `password_needs_rehash()`
- **验证面板** - 在服务器端真实运行 `password_verify()`，生成后会自动填充哈希
- **复制按钮** - 复制哈希或完整 PHP 片段到剪贴板

## 工作方式

`index.php` 会通过 `X-Requested-With` 请求头检测 AJAX 请求并返回 JSON；否则会渲染完整 HTML 页面。没有框架，没有依赖 - 纯 PHP。

```
POST /index.php
  action=generate  → password_hash() → JSON
  action=verify    → password_verify() → JSON
```

## 安全说明

- 哈希过程在服务端完成，明文密码不会被保存
- BCrypt 的上限是 72 字节，应用会强制执行这个限制
- 生产环境请始终使用 HTTPS
