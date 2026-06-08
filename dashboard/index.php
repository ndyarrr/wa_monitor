<?php
define('API_URL', 'http://localhost:3000');

function apiGet($endpoint)
{
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 5,
            'ignore_errors' => true,
        ]
    ]);
    $res = @file_get_contents(API_URL . $endpoint, false, $ctx);
    return $res ? json_decode($res, true) : [];
}

$status = apiGet('/status');
$stats = apiGet('/stats');
$msgs = apiGet('/messages?limit=20');

$isConnected = ($status['status'] ?? 'disconnected') === 'connected';
$phone = $status['phone_number'] ?? '-';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WA Monitor</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --bg: #F5F5F0;
            --surface: #FFFFFF;
            --border: rgba(0, 0, 0, 0.08);
            --text: #1A1A1A;
            --muted: #6B6B6B;
            --hint: #A0A0A0;
            --green: #25D366;
            --green-bg: #E7F8EE;
            --green-tx: #0F6E56;
            --blue-bg: #E6F1FB;
            --blue-tx: #185FA5;
            --red-bg: #FCEBEB;
            --red-tx: #A32D2D;
            --radius: 10px;
            --radius-lg: 14px;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Topbar */
        .topbar {
            background: var(--surface);
            border-bottom: 0.5px solid var(--border);
            height: 52px;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 15px;
        }

        .logo-icon {
            width: 28px;
            height: 28px;
            background: var(--green);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo-icon i {
            color: #fff;
            font-size: 16px;
        }

        .status-pill {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            padding: 4px 12px;
            border-radius: 20px;
        }

        .status-pill.connected {
            background: var(--green-bg);
            color: var(--green-tx);
        }

        .status-pill.disconnected {
            background: var(--red-bg);
            color: var(--red-tx);
        }

        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }

        .status-pill.connected .status-dot {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: .35
            }
        }

        /* Layout */
        .layout {
            display: flex;
            flex: 1;
        }

        /* Sidebar */
        .sidebar {
            width: 240px;
            flex-shrink: 0;
            background: var(--surface);
            border-right: 0.5px solid var(--border);
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 2px;
            position: sticky;
            top: 52px;
            height: calc(100vh - 52px);
            overflow-y: auto;
        }

        .nav-section {
            font-size: 10px;
            color: var(--hint);
            padding: 10px 10px 4px;
            text-transform: uppercase;
            letter-spacing: .06em;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border-radius: var(--radius);
            font-size: 14px;
            color: var(--muted);
            cursor: pointer;
            text-decoration: none;
            transition: all .12s;
        }

        .nav-item:hover {
            background: var(--bg);
            color: var(--text);
        }

        .nav-item.active {
            background: var(--green-bg);
            color: var(--green-tx);
            font-weight: 500;
        }

        .nav-item i {
            font-size: 18px;
        }

        .nav-spacer {
            flex: 1;
        }

        .nav-danger {
            color: #A32D2D !important;
        }

        .nav-danger:hover {
            background: var(--red-bg) !important;
        }

        /* Content */
        .content {
            flex: 1;
            padding: 24px;
            max-width: 1100px;
        }

        /* Tabs */
        .tab-section {
            display: none;
            flex-direction: column;
            gap: 20px;
        }

        .tab-section.active {
            display: flex;
        }

        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }

        .stat-card {
            background: #F0EEE8;
            border-radius: var(--radius);
            padding: 14px 16px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .stat-val {
            font-size: 24px;
            font-weight: 600;
        }

        .stat-sub {
            font-size: 11px;
            color: var(--hint);
            margin-top: 2px;
        }

        /* Panel */
        .panel {
            background: var(--surface);
            border: 0.5px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
        }

        .panel-header {
            padding: 14px 18px;
            border-bottom: 0.5px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .panel-title {
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .panel-title i {
            font-size: 16px;
            color: var(--muted);
        }

        /* Messages */
        .msg-list {
            display: flex;
            flex-direction: column;
        }

        .msg-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 18px;
            border-bottom: 0.5px solid var(--border);
        }

        .msg-item:last-child {
            border-bottom: none;
        }

        .msg-item:hover {
            background: var(--bg);
        }

        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }

        .msg-body {
            flex: 1;
            min-width: 0;
        }

        .msg-meta {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        .msg-name {
            font-size: 13px;
            font-weight: 500;
        }

        .msg-time {
            font-size: 11px;
            color: var(--hint);
        }

        .msg-text {
            font-size: 13px;
            color: var(--muted);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .badge {
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 4px;
            margin-left: 5px;
            vertical-align: middle;
        }

        .badge-group {
            background: var(--blue-bg);
            color: var(--blue-tx);
        }

        .badge-out {
            background: var(--bg);
            color: var(--hint);
        }

        /* Pairing */
        .pair-tabs {
            display: flex;
            gap: 2px;
            padding: 3px;
            background: var(--bg);
            border-radius: var(--radius);
            width: fit-content;
            margin-bottom: 16px;
        }

        .pair-tab {
            padding: 6px 16px;
            border-radius: 8px;
            font-size: 13px;
            cursor: pointer;
            border: none;
            background: none;
            color: var(--muted);
            transition: all .12s;
        }

        .pair-tab.active {
            background: var(--surface);
            color: var(--text);
            font-weight: 500;
            box-shadow: 0 .5px 3px rgba(0, 0, 0, .08);
        }

        .pair-card {
            background: var(--surface);
            border: 0.5px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 24px;
            max-width: 380px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .pair-card h3 {
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pair-card p {
            font-size: 13px;
            color: var(--muted);
            line-height: 1.6;
        }

        .qr-wrapper {
            width: 160px;
            height: 160px;
            border: 0.5px solid var(--border);
            border-radius: 10px;
            background: var(--bg);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .qr-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .qr-placeholder {
            text-align: center;
            color: var(--hint);
        }

        .qr-placeholder i {
            font-size: 48px;
            display: block;
            margin-bottom: 6px;
        }

        .qr-placeholder span {
            font-size: 12px;
        }

        .code-box {
            background: var(--green-bg);
            border-radius: var(--radius);
            padding: 12px 18px;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 5px;
            color: var(--green-tx);
        }

        /* Forms */
        input[type=text],
        input[type=number] {
            border: 0.5px solid var(--border);
            border-radius: var(--radius);
            padding: 8px 12px;
            font-size: 14px;
            background: var(--surface);
            color: var(--text);
            width: 100%;
            outline: none;
            transition: border-color .12s;
        }

        input:focus {
            border-color: var(--green);
        }

        .btn {
            padding: 8px 16px;
            border-radius: var(--radius);
            border: 0.5px solid var(--border);
            background: var(--surface);
            color: var(--text);
            font-size: 13px;
            cursor: pointer;
            transition: all .12s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn:hover {
            background: var(--bg);
        }

        .btn-primary {
            background: var(--green);
            color: #fff;
            border-color: var(--green);
        }

        .btn-primary:hover {
            background: #1db954;
            border-color: #1db954;
        }

        /* Search */
        .search-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .search-row input {
            max-width: 220px;
        }

        /* Spinner */
        .spin {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Empty */
        .empty {
            padding: 40px;
            text-align: center;
            color: var(--hint);
            font-size: 14px;
        }

        /* Media rendering */
        .msg-media {
            margin-top: 8px;
            max-width: 200px;
        }
        .msg-media img, .msg-media video {
            width: 100%;
            max-height: 150px;
            object-fit: cover;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        .msg-media img:hover, .msg-media video:hover {
            transform: scale(1.02);
        }
        .msg-media.sticker {
            max-width: 100px;
        }
        .msg-media.sticker img, .msg-media.sticker video {
            max-height: 100px;
            object-fit: contain;
            border: none;
            background: transparent;
        }

        /* Lightbox Overlay */
        .lightbox-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.85);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            backdrop-filter: blur(5px);
        }
        .lightbox-content {
            max-width: 90%;
            max-height: 90%;
            border-radius: var(--radius);
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            transform: scale(0.95);
            transition: transform 0.3s ease;
        }
        .lightbox-overlay.active {
            display: flex;
        }
        .lightbox-overlay.active .lightbox-content {
            transform: scale(1);
        }
        .lightbox-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: #fff;
            font-size: 30px;
            cursor: pointer;
            user-select: none;
        }

        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body>

    <!-- Topbar -->
    <div class="topbar">
        <div class="logo">
            <div class="logo-icon"><i class="ti ti-brand-whatsapp"></i></div>
            WA Monitor
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <div class="status-pill <?= $isConnected ? 'connected' : 'disconnected' ?>">
                <span class="status-dot"></span>
                <?= $isConnected ? "Terhubung · $phone" : 'Tidak terhubung' ?>
            </div>
            <?php if ($isConnected): ?>
                <button class="btn" onclick="disconnect()"><i class="ti ti-power"></i> Disconnect</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">
            <div class="nav-section">Menu</div>
            <a class="nav-item active" href="#" onclick="showTab('dashboard',this)"><i
                    class="ti ti-layout-dashboard"></i> Dashboard</a>
            <a class="nav-item" href="#" onclick="showTab('messages',this)"><i class="ti ti-message"></i> Pesan</a>
            <a class="nav-item" href="#" onclick="showTab('pairing',this)"><i class="ti ti-link"></i> Pairing WA</a>
            <div class="nav-section">Fitur</div>
            <a class="nav-item" href="#" onclick="showTab('autoreply',this)"><i class="ti ti-robot"></i> Auto Reply</a>
            <a class="nav-item" href="#" onclick="showTab('send',this)"><i class="ti ti-send"></i> Kirim Pesan</a>
            <div class="nav-spacer"></div>
            <a class="nav-item nav-danger" href="#" onclick="disconnect()"><i class="ti ti-power"></i> Disconnect</a>
        </div>

        <!-- Content -->
        <div class="content">

            <!-- Dashboard -->
            <div class="tab-section active" id="tab-dashboard">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-label">Total Pesan</div>
                        <div class="stat-val"><?= number_format($stats['total'] ?? 0) ?></div>
                        <div class="stat-sub">Semua waktu</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Hari Ini</div>
                        <div class="stat-val"><?= $stats['today'] ?? 0 ?></div>
                        <div class="stat-sub"><?= date('l, j M') ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Masuk</div>
                        <div class="stat-val"><?= $stats['incoming'] ?? 0 ?></div>
                        <div class="stat-sub">Dari kontak</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Dari Grup</div>
                        <div class="stat-val"><?= $stats['groups'] ?? 0 ?></div>
                        <div class="stat-sub">Pesan grup</div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="ti ti-message"></i> Pesan Terbaru</div>
                        <button class="btn" onclick="refreshMessages()"><i class="ti ti-refresh" id="refresh-icon"></i>
                            Refresh</button>
                    </div>
                    <div class="msg-list" id="msg-list">
                        <?php if (empty($msgs)): ?>
                            <div class="empty"><i class="ti ti-inbox"
                                    style="font-size:32px;display:block;margin-bottom:8px;"></i>Belum ada pesan</div>
                        <?php else: ?>
                            <?php foreach ($msgs as $m):
                                $initials = strtoupper(substr($m['from_name'] ?? '?', 0, 2));
                                $colors = [
                                    ['#E7F8EE', '#0F6E56'],
                                    ['#E6F1FB', '#185FA5'],
                                    ['#FAEEDA', '#854F0B'],
                                    ['#FBEAF0', '#993556'],
                                    ['#E1F5EE', '#085041'],
                                    ['#FAECE7', '#993C1D'],
                                ];
                                $c = $colors[abs(crc32($m['from_number'] ?? '')) % count($colors)];
                                $time = date('H:i', strtotime($m['timestamp']));
                                ?>
                                <div class="msg-item">
                                    <div class="avatar" style="background:<?= $c[0] ?>;color:<?= $c[1] ?>">
                                        <?= htmlspecialchars($initials) ?>
                                    </div>
                                    <div class="msg-body">
                                        <div class="msg-meta">
                                            <span class="msg-name">
                                                <?= htmlspecialchars($m['from_name'] ?? $m['from_number']) ?>
                                                <?php if ($m['is_group']): ?><span
                                                        class="badge badge-group">grup</span><?php endif; ?>
                                                <?php if (!$m['is_incoming']): ?><span
                                                        class="badge badge-out">terkirim</span><?php endif; ?>
                                            </span>
                                            <span class="msg-time"><?= $time ?></span>
                                        </div>
                                        <div class="msg-text">
                                            <?= htmlspecialchars($m['message']) ?>
                                            <?php if (!empty($m['media_url'])): ?>
                                                <?php $isVideo = (pathinfo($m['media_url'], PATHINFO_EXTENSION) === 'mp4' || $m['message_type'] === 'videoMessage'); ?>
                                                <div class="msg-media <?= ($m['message_type'] === 'stickerMessage') ? 'sticker' : '' ?>">
                                                    <?php if ($isVideo): ?>
                                                        <video src="<?= htmlspecialchars($m['media_url']) ?>" autoplay loop muted playsinline onclick="openLightbox(this.src, true)"></video>
                                                    <?php else: ?>
                                                        <img src="<?= htmlspecialchars($m['media_url']) ?>" alt="media" onclick="openLightbox(this.src, false)">
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Pesan -->
            <div class="tab-section" id="tab-messages">
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="ti ti-message"></i> Semua Pesan</div>
                        <div class="search-row">
                            <input type="text" placeholder="Cari pesan..." id="search-input" oninput="filterMessages()">
                        </div>
                    </div>
                    <div class="msg-list" id="all-msg-list">
                        <?php foreach ($msgs as $m):
                            $initials = strtoupper(substr($m['from_name'] ?? '?', 0, 2));
                            $colors = [
                                ['#E7F8EE', '#0F6E56'],
                                ['#E6F1FB', '#185FA5'],
                                ['#FAEEDA', '#854F0B'],
                                ['#FBEAF0', '#993556'],
                                ['#E1F5EE', '#085041'],
                                ['#FAECE7', '#993C1D'],
                            ];
                            $c = $colors[abs(crc32($m['from_number'] ?? '')) % count($colors)];
                            $time = date('H:i d/m', strtotime($m['timestamp']));
                            ?>
                            <div class="msg-item"
                                data-search="<?= strtolower(htmlspecialchars($m['from_name'] . ' ' . $m['message'])) ?>">
                                <div class="avatar" style="background:<?= $c[0] ?>;color:<?= $c[1] ?>">
                                    <?= htmlspecialchars($initials) ?>
                                </div>
                                <div class="msg-body">
                                    <div class="msg-meta">
                                        <span class="msg-name">
                                            <?= htmlspecialchars($m['from_name'] ?? $m['from_number']) ?>
                                            <?php if ($m['is_group']): ?><span
                                                    class="badge badge-group">grup</span><?php endif; ?>
                                        </span>
                                        <span class="msg-time"><?= $time ?></span>
                                    </div>
                                    <div class="msg-text">
                                        <?= htmlspecialchars($m['message']) ?>
                                        <?php if (!empty($m['media_url'])): ?>
                                            <?php $isVideo = (pathinfo($m['media_url'], PATHINFO_EXTENSION) === 'mp4' || $m['message_type'] === 'videoMessage'); ?>
                                            <div class="msg-media <?= ($m['message_type'] === 'stickerMessage') ? 'sticker' : '' ?>">
                                                <?php if ($isVideo): ?>
                                                    <video src="<?= htmlspecialchars($m['media_url']) ?>" autoplay loop muted playsinline onclick="openLightbox(this.src, true)"></video>
                                                <?php else: ?>
                                                    <img src="<?= htmlspecialchars($m['media_url']) ?>" alt="media" onclick="openLightbox(this.src, false)">
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Pairing -->
            <div class="tab-section" id="tab-pairing">
                <div>
                    <div class="pair-tabs">
                        <button class="pair-tab active" onclick="setPairTab('qr',this)"><i class="ti ti-qrcode"></i> QR
                            Code</button>
                        <button class="pair-tab" onclick="setPairTab('phone',this)"><i class="ti ti-phone"></i> Nomor
                            HP</button>
                    </div>
                    <div id="pair-qr" class="pair-card">
                        <h3><i class="ti ti-qrcode"></i> Scan QR Code</h3>
                        <p>Buka WhatsApp &rarr; Linked Devices &rarr; Link a Device, lalu scan QR di bawah ini.</p>
                        <div class="qr-wrapper" id="qr-wrapper">
                            <div class="qr-placeholder"><i class="ti ti-qrcode"></i><span>Klik tombol untuk muat
                                    QR</span></div>
                        </div>
                        <button class="btn btn-primary" onclick="loadQR(true)"><i class="ti ti-refresh"></i> Muat
                            QR</button>
                        <p id="qr-status" style="font-size:12px;color:var(--muted);"></p>
                    </div>
                    <div id="pair-phone" class="pair-card" style="display:none;">
                        <h3><i class="ti ti-phone"></i> Pairing via Nomor HP</h3>
                        <p>Masukkan nomor WA dengan kode negara (tanpa +). Contoh: <strong>628123456789</strong></p>
                        <div style="display:flex;gap:8px;">
                            <input type="text" id="phone-input" placeholder="628123456789" style="flex:1;">
                            <button class="btn btn-primary" onclick="requestPairingCode()"><i class="ti ti-send"></i>
                                Kirim</button>
                        </div>
                        <div id="pair-code-area" style="display:none;">
                            <p style="font-size:12px;color:var(--muted);margin-bottom:8px;">Masukkan kode ini di WA
                                &rarr; Linked Devices &rarr; Link with phone number:</p>
                            <div class="code-box" id="pair-code">----</div>
                        </div>
                        <p id="phone-status" style="font-size:12px;color:var(--muted);"></p>
                    </div>
                </div>
            </div>

            <!-- Kirim Pesan -->
            <div class="tab-section" id="tab-send">
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="ti ti-send"></i> Kirim Pesan</div>
                    </div>
                    <div style="padding:20px;display:flex;flex-direction:column;gap:12px;max-width:480px;">
                        <div>
                            <label style="font-size:13px;color:var(--muted);display:block;margin-bottom:6px;">Nomor
                                tujuan (62xxx)</label>
                            <input type="text" id="send-to" placeholder="628123456789">
                        </div>
                        <div>
                            <label
                                style="font-size:13px;color:var(--muted);display:block;margin-bottom:6px;">Pesan</label>
                            <textarea id="send-msg" rows="4"
                                style="width:100%;border:0.5px solid var(--border);border-radius:var(--radius);padding:10px 12px;font-size:14px;resize:vertical;font-family:inherit;background:var(--surface);color:var(--text);outline:none;"
                                placeholder="Tulis pesan..."></textarea>
                        </div>
                        <button class="btn btn-primary" onclick="sendMessage()" style="width:fit-content;"><i
                                class="ti ti-send"></i> Kirim</button>
                        <p id="send-status" style="font-size:13px;"></p>
                    </div>
                </div>
            </div>

            <!-- Auto Reply -->
            <div class="tab-section" id="tab-autoreply">
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="ti ti-robot"></i> Auto Reply</div>
                    </div>
                    <div style="padding:40px;text-align:center;color:var(--hint);">
                        <i class="ti ti-tools" style="font-size:32px;display:block;margin-bottom:8px;"></i>
                        Fitur ini akan segera hadir
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        const API = 'http://localhost:3000';

        function showTab(name, el) {
            document.querySelectorAll('.tab-section').forEach(s => s.classList.remove('active'));
            document.getElementById('tab-' + name).classList.add('active');
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
            if (el) el.classList.add('active');
            return false;
        }

        function setPairTab(type, el) {
            document.querySelectorAll('.pair-tab').forEach(t => t.classList.remove('active'));
            el.classList.add('active');
            document.getElementById('pair-qr').style.display = type === 'qr' ? 'flex' : 'none';
            document.getElementById('pair-phone').style.display = type === 'phone' ? 'flex' : 'none';
        }

        async function loadQR(forceReset = false) {
            const wrap = document.getElementById('qr-wrapper');
            const status = document.getElementById('qr-status');
            
            if (forceReset) {
                wrap.innerHTML = '<div class="qr-placeholder"><i class="ti ti-loader spin"></i></div>';
                status.textContent = 'Menyiapkan QR Code...';
                try {
                    await fetch(API + '/pair/qr', { method: 'POST' });
                    // Wait a moment for bot to process the reset
                    await new Promise(r => setTimeout(r, 2000));
                } catch (e) {
                    console.error("Failed to reset to QR mode:", e);
                }
            }

            wrap.innerHTML = '<div class="qr-placeholder"><i class="ti ti-loader spin"></i></div>';
            status.textContent = 'Memuat QR...';
            try {
                const res = await fetch(API + '/qr');
                const data = await res.json();
                if (data.status === 'connected') {
                    wrap.innerHTML = '<div class="qr-placeholder"><i class="ti ti-check" style="color:var(--green-tx);font-size:40px;"></i><span>Sudah terhubung</span></div>';
                    status.textContent = 'WhatsApp sudah terhubung.';
                } else if (data.qr) {
                    const canvas = document.createElement('canvas');
                    wrap.innerHTML = '';
                    wrap.appendChild(canvas);
                    const script = document.createElement('script');
                    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js';
                    script.onload = () => { new QRious({ element: canvas, value: data.qr, size: 160 }); };
                    document.head.appendChild(script);
                    status.textContent = 'Scan QR sebelum kedaluwarsa!';
                    setTimeout(() => loadQR(false), 20000);
                } else {
                    wrap.innerHTML = '<div class="qr-placeholder"><i class="ti ti-loader spin"></i><br><span>Menunggu QR Code...</span></div>';
                    status.textContent = 'Menghubungkan ke WhatsApp, silakan tunggu...';
                    setTimeout(() => loadQR(false), 3000);
                }
            } catch (e) {
                wrap.innerHTML = '<div class="qr-placeholder"><i class="ti ti-alert-circle"></i><span>Gagal konek ke bot</span></div>';
                status.textContent = 'Pastikan bot Node.js berjalan di port 3000.';
            }
        }

        async function requestPairingCode() {
            const phone = document.getElementById('phone-input').value.trim();
            const status = document.getElementById('phone-status');
            const codeArea = document.getElementById('pair-code-area');
            if (!phone) { status.textContent = 'Masukkan nomor HP dulu.'; return; }
            status.textContent = 'Meminta pairing code...';
            try {
                const res = await fetch(API + '/pair/phone', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ phone })
                });
                const data = await res.json();
                if (data.code) {
                    document.getElementById('pair-code').textContent = data.code;
                    codeArea.style.display = 'block';
                    status.textContent = '';
                } else {
                    status.textContent = data.error || 'Gagal mendapatkan kode.';
                }
            } catch (e) {
                status.textContent = 'Gagal konek ke bot. Pastikan Node.js berjalan.';
            }
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        async function refreshMessages() {
            const icon = document.getElementById('refresh-icon');
            if (icon) icon.classList.add('spin');
            try {
                const res = await fetch(API + '/messages?limit=20');
                const msgs = await res.json();
                const list = document.getElementById('msg-list');
                if (list) {
                    list.innerHTML = msgs.length ? msgs.map(m => {
                        const initials = (m.from_name || m.from_number || '?').slice(0, 2).toUpperCase();
                        const time = new Date(m.timestamp).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                        
                        const colors = [
                            ['#E7F8EE', '#0F6E56'],
                            ['#E6F1FB', '#185FA5'],
                            ['#FAEEDA', '#854F0B'],
                            ['#FBEAF0', '#993556'],
                            ['#E1F5EE', '#085041'],
                            ['#FAECE7', '#993C1D'],
                        ];
                        const hashCode = (str) => {
                            let hash = 0;
                            for (let i = 0; i < str.length; i++) {
                                hash = str.charCodeAt(i) + ((hash << 5) - hash);
                            }
                            return Math.abs(hash);
                        };
                        const colorIndex = hashCode(m.from_number || '') % colors.length;
                        const c = colors[colorIndex];
                        
                        const isVideo = m.media_url && (m.media_url.endsWith('.mp4') || m.message_type === 'videoMessage');
                        const mediaHtml = m.media_url ? `
                            <div class="msg-media ${m.message_type === 'stickerMessage' ? 'sticker' : ''}">
                                ${isVideo ? `
                                    <video src="${m.media_url}" autoplay loop muted playsinline onclick="openLightbox(this.src, true)"></video>
                                ` : `
                                    <img src="${m.media_url}" alt="media" onclick="openLightbox(this.src, false)">
                                `}
                            </div>
                        ` : '';
                        
                        return `<div class="msg-item">
                            <div class="avatar" style="background:${c[0]};color:${c[1]}">${initials}</div>
                            <div class="msg-body">
                                <div class="msg-meta">
                                    <span class="msg-name">
                                        ${escapeHtml(m.from_name || m.from_number)}
                                        ${m.is_group ? '<span class="badge badge-group">grup</span>' : ''}
                                        ${!parseInt(m.is_incoming) ? '<span class="badge badge-out">terkirim</span>' : ''}
                                    </span>
                                    <span class="msg-time">${time}</span>
                                </div>
                                <div class="msg-text">
                                    ${escapeHtml(m.message)}
                                    ${mediaHtml}
                                </div>
                            </div>
                        </div>`;
                    }).join('') : '<div class="empty">Belum ada pesan</div>';
                }
            } catch (e) { console.error(e); }
            if (icon) icon.classList.remove('spin');
        }

        function filterMessages() {
            const q = document.getElementById('search-input').value.toLowerCase();
            document.querySelectorAll('#all-msg-list .msg-item').forEach(el => {
                el.style.display = (el.dataset.search || '').includes(q) ? '' : 'none';
            });
        }

        async function sendMessage() {
            const to = document.getElementById('send-to').value.trim();
            const msg = document.getElementById('send-msg').value.trim();
            const status = document.getElementById('send-status');
            if (!to || !msg) { status.style.color = 'var(--red-tx)'; status.textContent = 'Nomor dan pesan wajib diisi.'; return; }
            status.style.color = 'var(--muted)'; status.textContent = 'Mengirim...';
            try {
                const res = await fetch(API + '/send', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ to, message: msg })
                });
                const data = await res.json();
                if (data.success) {
                    status.style.color = 'var(--green-tx)'; status.textContent = 'Pesan terkirim!';
                    document.getElementById('send-msg').value = '';
                } else {
                    status.style.color = 'var(--red-tx)'; status.textContent = data.error || 'Gagal kirim.';
                }
            } catch (e) { status.style.color = 'var(--red-tx)'; status.textContent = 'Gagal konek ke bot.'; }
        }

        async function disconnect() {
            if (!confirm('Yakin mau disconnect WhatsApp?')) return;
            try { await fetch(API + '/disconnect', { method: 'POST' }); location.reload(); }
            catch (e) { alert('Gagal disconnect.'); }
        }

        // Live update tanpa reload halaman (preserve tab aktif)
        setInterval(async () => {
            try {
                // Update status pill
                const statusRes = await fetch(API + '/status');
                const statusData = await statusRes.json();
                const isConn = statusData.status === 'connected';
                const pill = document.querySelector('.status-pill');
                if (pill) {
                    pill.className = 'status-pill ' + (isConn ? 'connected' : 'disconnected');
                    pill.innerHTML = '<span class="status-dot"></span>' + (isConn ? 'Terhubung · ' + (statusData.phone_number || '-') : 'Tidak terhubung');
                }

                // Update stats
                const statsRes = await fetch(API + '/stats');
                const stats = await statsRes.json();
                const statVals = document.querySelectorAll('.stat-val');
                if (statVals.length >= 4) {
                    statVals[0].textContent = Number(stats.total || 0).toLocaleString();
                    statVals[1].textContent = stats.today || 0;
                    statVals[2].textContent = stats.incoming || 0;
                    statVals[3].textContent = stats.groups || 0;
                }

                // Update pesan terbaru di dashboard
                await refreshMessages();
            } catch (e) {
                console.error('Live update error:', e);
            }
        }, 30000);

        // Lightbox functions
        function openLightbox(src, isVideo = false) {
            const lb = document.getElementById('lightbox');
            const img = document.getElementById('lightbox-img');
            const video = document.getElementById('lightbox-video');
            if (lb && img && video) {
                if (isVideo) {
                    img.style.display = 'none';
                    video.src = src;
                    video.style.display = 'block';
                } else {
                    video.style.display = 'none';
                    img.src = src;
                    img.style.display = 'block';
                }
                lb.classList.add('active');
            }
        }

        function closeLightbox() {
            const lb = document.getElementById('lightbox');
            const video = document.getElementById('lightbox-video');
            if (lb) lb.classList.remove('active');
            if (video) {
                video.pause();
                video.src = '';
            }
        }

        // Setup SSE for real-time messages
        try {
            const sse = new EventSource(API + '/events');
            
            sse.addEventListener('new_message', (e) => {
                const m = JSON.parse(e.data);
                
                // 1. Prepends to #msg-list
                const list = document.getElementById('msg-list');
                if (list) {
                    const empty = list.querySelector('.empty');
                    if (empty) empty.remove();
                    
                    const initials = (m.from_name || m.from_number || '?').slice(0, 2).toUpperCase();
                    const time = new Date(m.timestamp).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                    
                    const colors = [
                        ['#E7F8EE', '#0F6E56'],
                        ['#E6F1FB', '#185FA5'],
                        ['#FAEEDA', '#854F0B'],
                        ['#FBEAF0', '#993556'],
                        ['#E1F5EE', '#085041'],
                        ['#FAECE7', '#993C1D'],
                    ];
                    const hashCode = (str) => {
                        let hash = 0;
                        for (let i = 0; i < str.length; i++) {
                            hash = str.charCodeAt(i) + ((hash << 5) - hash);
                        }
                        return Math.abs(hash);
                    };
                    const colorIndex = hashCode(m.from_number || '') % colors.length;
                    const c = colors[colorIndex];
                    
                    const isVideo = m.media_url && (m.media_url.endsWith('.mp4') || m.message_type === 'videoMessage');
                    const mediaHtml = m.media_url ? `
                        <div class="msg-media ${m.message_type === 'stickerMessage' ? 'sticker' : ''}">
                            ${isVideo ? `
                                <video src="${m.media_url}" autoplay loop muted playsinline onclick="openLightbox(this.src, true)"></video>
                            ` : `
                                <img src="${m.media_url}" alt="media" onclick="openLightbox(this.src, false)">
                            `}
                        </div>
                    ` : '';
                    
                    const msgHtml = `
                        <div class="msg-item">
                            <div class="avatar" style="background:${c[0]};color:${c[1]}">${initials}</div>
                            <div class="msg-body">
                                <div class="msg-meta">
                                    <span class="msg-name">
                                        ${escapeHtml(m.from_name || m.from_number)}
                                        ${m.is_group ? '<span class="badge badge-group">grup</span>' : ''}
                                        ${!m.is_incoming ? '<span class="badge badge-out">terkirim</span>' : ''}
                                    </span>
                                    <span class="msg-time">${time}</span>
                                </div>
                                <div class="msg-text">
                                    ${escapeHtml(m.message)}
                                    ${mediaHtml}
                                </div>
                            </div>
                        </div>
                    `;
                    list.insertAdjacentHTML('afterbegin', msgHtml);
                    
                    while (list.children.length > 20) {
                        list.removeChild(list.lastChild);
                    }
                }
                
                // 2. Prepends to #all-msg-list
                const allList = document.getElementById('all-msg-list');
                if (allList) {
                    const empty = allList.querySelector('.empty');
                    if (empty) empty.remove();
                    
                    const initials = (m.from_name || m.from_number || '?').slice(0, 2).toUpperCase();
                    const time = new Date(m.timestamp).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit' });
                    
                    const colors = [
                        ['#E7F8EE', '#0F6E56'],
                        ['#E6F1FB', '#185FA5'],
                        ['#FAEEDA', '#854F0B'],
                        ['#FBEAF0', '#993556'],
                        ['#E1F5EE', '#085041'],
                        ['#FAECE7', '#993C1D'],
                    ];
                    const hashCode = (str) => {
                        let hash = 0;
                        for (let i = 0; i < str.length; i++) {
                            hash = str.charCodeAt(i) + ((hash << 5) - hash);
                        }
                        return Math.abs(hash);
                    };
                    const colorIndex = hashCode(m.from_number || '') % colors.length;
                    const c = colors[colorIndex];
                    
                    const isVideo = m.media_url && (m.media_url.endsWith('.mp4') || m.message_type === 'videoMessage');
                    const mediaHtml = m.media_url ? `
                        <div class="msg-media ${m.message_type === 'stickerMessage' ? 'sticker' : ''}">
                            ${isVideo ? `
                                <video src="${m.media_url}" autoplay loop muted playsinline onclick="openLightbox(this.src, true)"></video>
                            ` : `
                                <img src="${m.media_url}" alt="media" onclick="openLightbox(this.src, false)">
                            `}
                        </div>
                    ` : '';
                    
                    const msgHtml = `
                        <div class="msg-item" data-search="${escapeHtml((m.from_name || '') + ' ' + (m.message || '')).toLowerCase()}">
                            <div class="avatar" style="background:${c[0]};color:${c[1]}">${initials}</div>
                            <div class="msg-body">
                                <div class="msg-meta">
                                    <span class="msg-name">
                                        ${escapeHtml(m.from_name || m.from_number)}
                                        ${m.is_group ? '<span class="badge badge-group">grup</span>' : ''}
                                    </span>
                                    <span class="msg-time">${time}</span>
                                </div>
                                <div class="msg-text">
                                    ${escapeHtml(m.message)}
                                    ${mediaHtml}
                                </div>
                            </div>
                        </div>
                    `;
                    allList.insertAdjacentHTML('afterbegin', msgHtml);
                }
            });
            
            sse.onerror = (err) => {
                console.error("SSE Connection Error, retrying...", err);
            };
        } catch (err) {
            console.error("Failed to initialize SSE:", err);
        }
    </script>
    
    <!-- Lightbox Overlay -->
    <div id="lightbox" class="lightbox-overlay" onclick="closeLightbox()">
        <span class="lightbox-close">&times;</span>
        <img id="lightbox-img" class="lightbox-content" src="" onclick="event.stopPropagation()">
        <video id="lightbox-video" class="lightbox-content" src="" autoplay loop muted playsinline controls onclick="event.stopPropagation()" style="display: none; max-width: 90%; max-height: 90%; border-radius: var(--radius);"></video>
    </div>
</body>

</html>