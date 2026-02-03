<?php
/**
 * 微信公众号消息处理（仅限白名单用户）
 * 功能：
 * - 仅当指定 OpenID 用户发送文本消息时，才转发到 Memos 并回复“已记录”
 * - 其他用户/消息类型：静默忽略（不回复）
 */

// ===== 配置区 =====
define('WECHAT_TOKEN', 'your_wechat_token'); // ← 替换为你的 Token

// 👇 在此添加允许的用户 OpenID（可多个）
$ALLOWED_OPENIDS = [
    'oAbc1234567890abcdefg',   // 示例 OpenID 1
    'oXyz9876543210zyxwvu',    // 示例 OpenID 2
    // 添加更多...
];

define('MEMOS_API_URL', 'http://192.168.5.34:5230/api/v1/memos');
define('MEMOS_AUTH_TOKEN', 'memos_pat_ia48Jy21SKXX2S8CygCzNYJ5JD4FstMr');

error_reporting(0);

// 处理 GET：微信验证
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $signature = $_GET["signature"] ?? '';
    $timestamp = $_GET["timestamp"] ?? '';
    $nonce     = $_GET["nonce"] ?? '';
    $echostr   = $_GET["echostr"] ?? '';

    $tmpArr = [WECHAT_TOKEN, $timestamp, $nonce];
    sort($tmpArr, SORT_STRING);
    $tmpStr = implode('', $tmpArr);
    $sha1Str = sha1($tmpStr);

    if ($sha1Str === $signature && !empty($echostr)) {
        echo $echostr;
        exit;
    } else {
        http_response_code(403);
        exit('Verification failed');
    }
}

// 处理 POST：接收消息
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postStr = file_get_contents("php://input");
    if (empty($postStr)) {
        exit;
    }

    $postStr = preg_replace('/^\xEF\xBB\xBF/', '', $postStr);
    libxml_disable_entity_loader(true);
    $postObj = simplexml_load_string($postStr, 'SimpleXMLElement', LIBXML_NOCDATA);

    if (!$postObj) {
        exit;
    }

    // 只处理文本消息
    if ((string)$postObj->MsgType !== 'text') {
        exit; // 非文本消息直接忽略（不回复）
    }

    $fromUser = (string)$postObj->FromUserName;
    $toUser   = (string)$postObj->ToUserName;
    $content  = trim((string)$postObj->Content);

    // 🔒 检查是否在白名单中
    if (!in_array($fromUser, $ALLOWED_OPENIDS)) {
        // 不在白名单：静默忽略（不记录、不回复）
        exit;
    }

    // === 白名单用户：执行记录 + 回复 ===
    if (!empty($content)) {
        // 发送到 Memos
        $payload = [
            "state" => "STATE_UNSPECIFIED",
            "content" => $content,
            "visibility" => "VISIBILITY_UNSPECIFIED"
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, MEMOS_API_URL);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . MEMOS_AUTH_TOKEN,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        error_log("[Memos] User {$fromUser} recorded: '{$content}' | Status: {$httpCode}");
    }

    // 回复用户
    $replyContent = "✅ 已记录！";
    $xmlTpl = <<<XML
<xml>
<ToUserName><![CDATA[%s]]></ToUserName>
<FromUserName><![CDATA[%s]]></FromUserName>
<CreateTime>%s</CreateTime>
<MsgType><![CDATA[text]]></MsgType>
<Content><![CDATA[%s]]></Content>
</xml>
XML;

    header('Content-Type: text/xml; charset=utf-8');
    echo sprintf($xmlTpl, $fromUser, $toUser, time(), $replyContent);
    exit;
}

http_response_code(405);
exit('Method Not Allowed');
