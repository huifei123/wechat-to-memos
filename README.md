# WeChat-to-Memos Bridge

> 📝 将微信公众号消息自动同步到 [Memos](https://github.com/usememos/memos)，仅限指定用户使用  
> ✨ 作者：**幻冰 & 千问（Qwen）**  
> 📦 语言：PHP（无需框架，单文件部署）  
> 🔒 安全：白名单机制 + 静默忽略非授权用户

[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

---

## 🌟 功能亮点

- ✅ 用户通过微信公众号发送**文字消息** → 自动存入你的 Memos 实例  
- 🔐 **仅白名单用户**（通过 OpenID 控制）可触发记录，其他人完全无响应  
- 💬 成功后自动回复：`✅ 已记录！`  
- 🚫 非文本消息（图片/语音等）被静默忽略，不打扰  
- 📱 无需安装 App，用最熟悉的微信快速记事  
- 🏠 完全私有化部署，数据不经过第三方

适用于：
- 个人知识管理
- 快速语音转文字备忘（配合微信语音输入）
- 极简自动化工作流

---

## 🛠️ 部署前提

| 组件 | 要求 |
|------|------|
| **微信公众号** | 已认证的订阅号或服务号（需开通“服务器配置”） |
| **Web 服务器** | 支持 PHP 7.4+，公网可访问（如 Nginx/Apache） |
| **Memos 服务** | 已运行并开启 API（默认端口 `5230`） |
| **网络连通性** | Web 服务器能访问 Memos 所在内网（如同一局域网） |
| **域名与 HTTPS** | 微信要求服务器 URL 必须为 HTTPS（可用 [Let's Encrypt](https://letsencrypt.org/) 免费证书） |

---

## 🔧 配置步骤

### 1️⃣ 获取 Memos Personal Access Token (PAT)
1. 登录你的 Memos 账号  
2. 进入 **Settings → Personal Access Tokens**  
3. 点击 **Generate token**，复制生成的令牌（形如 `memos_pat_xxx...`）

### 2️⃣ 获取允许用户的 OpenID
> OpenID 是微信为每个关注者分配的唯一 ID（仅对当前公众号有效）

1. 临时修改 `wechat.php`，添加日志输出：
   ```php
   error_log("OpenID: " . (string) $ postObj->FromUserName);
2. 用目标微信账号向公众号发送任意消息
3. 查看服务器日志（如 /var/log/nginx/error.log），找到类似：OpenID: oAbc1234567890abcdefg
4. 复制该 OpenID（保留引号）
### **3️⃣ 配置** `wechat.php`

编辑脚本，替换以下关键配置：

```php
// 微信公众号后台设置的 Token（必须一致！）
define('WECHAT_TOKEN', 'your_wechat_token');

// 允许操作的用户 OpenID 白名单（可多个）
 $ ALLOWED_OPENIDS = [
    'oAbc1234567890abcdefg',   // ← 替换为你的 OpenID
    // 'oAnotherUser...',      // 可继续添加
];

// Memos API 地址（确保服务器能访问此内网地址）
define('MEMOS_API_URL', 'http://192.168.5.34:5230/api/v1/memos');

// 你的 Memos Personal Access Token
define('MEMOS_AUTH_TOKEN', 'memos_pat_ia48Jy21SKXX2S8CygCzNYJ5JD4FstMr');
```

### **4️⃣ 部署脚本**

1. 将 `wechat.php` 上传至 Web 根目录（如 `/var/www/html/wechat.php`）
2. **确保文件编码为 UTF-8 无 BOM**（推荐使用 VS Code 或 Notepad++）
3. 测试访问：`https://yourdomain.com/wechat.php`（应返回空或 405 错误）

### **5️⃣ 配置微信公众号**

1. 登录 [微信公众平台](https://mp.weixin.qq.com/)

2. 进入 **开发 → 基本配置**

3. 启用 

   服务器配置：

   - **URL**: `https://yourdomain.com/wechat.php`
   - **Token**: 填写你代码中的 `WECHAT_TOKEN`
   - **消息加解密方式**: 选择 **明文模式**

4. 点击 **提交**，微信将自动验证签名

✅ 验证成功后，系统即可正常工作！

## **📲 使用方式**

1. 用白名单中的微信账号向公众号发送文字

   > 例如：“买牛奶、鸡蛋，晚上 7 点前回家”

2. 稍等 1～2 秒，收到自动回复：`✅ 已记录！`

3. 登录 Memos，查看新备忘录 ✅

> ❌ 其他用户发送消息 → **无任何响应**（完全静默，保护隐私）

------

## **⚠️ 注意事项**

- **OpenID 会变化**：如果用户取消关注再重新关注，OpenID 会改变，需更新白名单。
- **内网访问限制**：若 Memos 运行在 `192.168.x.x`，确保 Web 服务器在同一局域网。
- **HTTPS 强制要求**：微信不支持 HTTP 的服务器 URL，请务必配置 SSL 证书。
- 安全保密：
  - 不要将 `MEMOS_AUTH_TOKEN` 提交到公开 Git 仓库
  - 建议 `.gitignore` 中排除配置文件（如使用单独的 `config.php`）
- 调试技巧：
  - 开启 PHP 错误日志：`error_log("Debug: ...");`
  - 使用 [ngrok](https://ngrok.com/) 或 [frp](https://github.com/fatedier/frp) 进行本地测试

------

## **📜 许可证**

本项目采用 [MIT License](https://www.qianwen.com/chat/LICENSE) —— 允许自由使用、修改和分发。

------

## **❤️ 致谢**

- [Memos](https://github.com/usememos/memos) — 开源、简洁、强大的备忘录工具
- 微信公众平台 — 提供稳定的消息推送能力
- 所有开源社区贡献者

------

> 🌈 **让记事回归简单，用最熟悉的方式，守护你的灵感瞬间。**
> —— 幻冰 & 千问（Qwen）
