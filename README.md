# WeChat-to-Memos Bridge  
**将微信公众号消息自动同步到 Memos，并仅响应指定用户**

> 📝 作者：**幻冰 & 千问（Qwen）**  
> 📦 语言：PHP  
> 🔒 安全：仅白名单用户可触发记录  
> 💡 用途：个人备忘、私有笔记自动化

---

## ✨ 功能说明

- 当你在微信公众号发送**文本消息**时，该消息会自动通过 API 同步到你的 [Memos](https://github.com/usememos/memos) 实例。
- **仅限指定微信用户（OpenID 白名单）** 的消息会被处理，其他人发送的消息将被静默忽略（不记录、不回复）。
- 成功记录后，自动回复用户：`✅ 已记录！`
- 非文本消息（如图片、语音）会被忽略（不回复）。

适用于：
- 个人快速记事（手机发微信 → 自动存入 Memos）
- 私有化部署的轻量级“语音转文字备忘录”前端
- 不想安装 App，但习惯用微信输入的用户

---

## 🛠️ 部署前提

1. **一个已认证的微信公众号**（订阅号或服务号均可）
2. **一台公网可访问的 Web 服务器**（支持 PHP 7.4+）
3. **Memos 服务已运行**，并启用了 Personal Access Token（PAT）
   - 默认地址示例：`http://192.168.5.34:5230`
4. 服务器能访问 Memos 所在内网（如同一局域网）

---

## 🔧 配置步骤

### 第一步：获取 Memos 的 Personal Access Token
1. 登录你的 Memos 账号
2. 进入 `Settings` → `Personal Access Tokens`
3. 点击 `Generate token`，复制生成的令牌（形如 `memos_pat_xxx...`）

### 第二步：获取允许用户的 OpenID
> OpenID 是微信为每个关注者分配的唯一 ID（仅对当前公众号有效）

1. 临时修改 `wechat.php`，在收到消息时记录 OpenID：
   ```php
   error_log("New user OpenID: " . (string) $ postObj->FromUserName);
