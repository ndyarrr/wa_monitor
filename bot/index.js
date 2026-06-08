import makeWASocket, {
    useMultiFileAuthState,
    DisconnectReason,
    fetchLatestBaileysVersion,
    downloadMediaMessage,
} from "@whiskeysockets/baileys";
import qrcode from "qrcode-terminal";
import pino from "pino";
import fs from "fs";
import { db } from "./db.js";
import { setSock, broadcastSSE } from "./sock.js";
import "./api.js";

let currentSock = null;
let pairingPhoneActive = null;
let pairingCodeRequested = false;

async function updateStatus(status, phone = null) {
    await db.execute(
        `INSERT INTO bot_status (id, status, phone_number, connected_at, updated_at)
         VALUES (1, ?, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE status=?, phone_number=?, updated_at=NOW()`,
        [status, phone, status, phone]
    );
}

function stopCurrentSocket() {
    if (!currentSock) return;
    try {
        currentSock.ev.removeAllListeners();
        currentSock.end(undefined);
    } catch (_) {}
    currentSock = null;
    setSock(null);
}

async function requestAndSavePairingCode(sock, phone) {
    await sock.waitForSocketOpen();
    console.log(`📲 Requesting pairing code untuk: ${phone}`);
    const code = await sock.requestPairingCode(phone);
    const formatted = code.match(/.{1,4}/g).join("-");
    console.log(`✅ Pairing Code: ${formatted}`);
    fs.writeFileSync("pairing_code.txt", formatted);
}

function makeWebpLoopInfinite(buffer) {
    try {
        for (let i = 0; i < buffer.length - 8; i++) {
            if (
                buffer[i] === 0x41 && // 'A'
                buffer[i+1] === 0x4E && // 'N'
                buffer[i+2] === 0x49 && // 'I'
                buffer[i+3] === 0x4D && // 'M'
                buffer[i+4] === 0x06 && 
                buffer[i+5] === 0x00 && 
                buffer[i+6] === 0x00 && 
                buffer[i+7] === 0x00
            ) {
                if (i + 13 < buffer.length) {
                    buffer[i+12] = 0x00;
                    buffer[i+13] = 0x00;
                    console.log("♾️ WebP sticker loop count patched to infinite!");
                }
                break;
            }
        }
    } catch (e) {
        console.error("❌ Gagal patch WebP loop count:", e.message);
    }
    return buffer;
}

function getRealMessage(message) {
    if (!message) return null;
    if (message.ephemeralMessage) {
        return getRealMessage(message.ephemeralMessage.message);
    }
    if (message.viewOnceMessage) {
        return getRealMessage(message.viewOnceMessage.message);
    }
    if (message.viewOnceMessageV2) {
        return getRealMessage(message.viewOnceMessageV2.message);
    }
    if (message.documentWithCaptionMessage) {
        return getRealMessage(message.documentWithCaptionMessage.message);
    }
    return message;
}

export async function connectToWhatsApp(pairingPhone = null) {
    if (pairingPhone) {
        pairingPhoneActive = pairingPhone;
        pairingCodeRequested = false;
    }
    const phone = pairingPhone || pairingPhoneActive;
    const usePairingCode = !!phone;

    stopCurrentSocket();

    // Clean up old session on new pairing request to ensure clean start
    if (pairingPhone) {
        // Wait 1.5 seconds to allow the old socket to release file locks
        await new Promise((resolve) => setTimeout(resolve, 1500));
        if (fs.existsSync("auth_info")) {
            try {
                fs.rmSync("auth_info", { recursive: true, force: true });
                console.log("🧹 Cleaned auth_info for new pairing");
            } catch (e) {
                console.error("⚠️ Failed to delete auth_info:", e.message);
            }
        }
    }

    const { state, saveCreds } = await useMultiFileAuthState("auth_info");
    const { version } = await fetchLatestBaileysVersion();

    const sock = makeWASocket({
        version,
        auth: state,
        logger: pino({ level: "silent" }),
        printQRInTerminal: false,
        browser: ["WA Monitor", "Chrome", "1.0.0"],
    });

    currentSock = sock;
    setSock(sock);

    if (usePairingCode && !state.creds.registered && phone && !pairingCodeRequested) {
        pairingCodeRequested = true;
        requestAndSavePairingCode(sock, phone).catch((e) => {
            pairingCodeRequested = false;
            pairingPhoneActive = null;
            console.error("❌ Gagal request pairing code:", e.message);
            connectToWhatsApp();
        });
    }

    sock.ev.on("connection.update", async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr && !usePairingCode) {
            console.log("\n📱 Scan QR Code:\n");
            qrcode.generate(qr, { small: true });
            fs.writeFileSync("qr.txt", qr);
        }

        if (connection === "close") {
            const shouldReconnect =
                lastDisconnect?.error?.output?.statusCode !== DisconnectReason.loggedOut;
            await updateStatus("disconnected");
            if (fs.existsSync("qr.txt")) fs.unlinkSync("qr.txt");
            currentSock = null;
            setSock(null);
            if (shouldReconnect) connectToWhatsApp();
        }

        if (connection === "open") {
            const connectedPhone = sock.user?.id?.split(":")[0];
            console.log("✅ Terhubung! Nomor:", connectedPhone);
            pairingPhoneActive = null;
            pairingCodeRequested = false;
            await updateStatus("connected", connectedPhone);
            if (fs.existsSync("qr.txt")) fs.unlinkSync("qr.txt");
            if (fs.existsSync("pairing_code.txt")) fs.unlinkSync("pairing_code.txt");
        }
    });

    sock.ev.on("creds.update", saveCreds);

    sock.ev.on("messages.upsert", async ({ messages, type }) => {
        if (type !== "notify") return;

        // Tipe pesan sistem WA yang tidak perlu disimpan/ditampilkan
        const ignoredTypes = [
            "protocolMessage",
            "senderKeyDistributionMessage",
            "messageContextInfo",
            "reactionMessage",
        ];

        for (const msg of messages) {
            const realMsg = getRealMessage(msg.message);
            if (!realMsg) continue;

            const messageType = Object.keys(realMsg)[0];
            if (!messageType) continue;

            // Skip pesan sistem / internal WA
            if (ignoredTypes.includes(messageType)) continue;

            const from = msg.key.remoteJid;
            const isGroup = from.endsWith("@g.us");

            let text = "";
            if (messageType === "conversation") {
                text = realMsg.conversation;
            } else if (messageType === "extendedTextMessage") {
                text = realMsg.extendedTextMessage?.text;
            } else if (messageType === "imageMessage") {
                text = realMsg.imageMessage?.caption || "[Gambar]";
            } else if (messageType === "stickerMessage") {
                text = "[Stiker]";
            } else {
                text = `[${messageType}]`;
            }

            const fromName = msg.pushName || from.split("@")[0];
            const fromNumber = isGroup
                ? msg.key.participant?.split("@")[0]
                : from.split("@")[0];
            const groupName = isGroup
                ? (await sock.groupMetadata(from).catch(() => ({ subject: from }))).subject
                : null;

            let mediaUrl = null;
            if (messageType === "imageMessage" || messageType === "stickerMessage") {
                try {
                    const ext = messageType === "imageMessage" ? "jpg" : "webp";
                    let buffer = await downloadMediaMessage(msg, "buffer", {});
                    
                    if (messageType === "stickerMessage") {
                        buffer = makeWebpLoopInfinite(buffer);
                    }
                    
                    const mediaDir = "../dashboard/assets/media";
                    if (!fs.existsSync(mediaDir)) {
                        fs.mkdirSync(mediaDir, { recursive: true });
                    }
                    
                    const filename = `${Date.now()}_${Math.random().toString(36).substring(2, 8)}.${ext}`;
                    const filepath = `${mediaDir}/${filename}`;
                    fs.writeFileSync(filepath, buffer);
                    
                    mediaUrl = `assets/media/${filename}`;
                    console.log(`🖼️ Media saved: ${mediaUrl}`);
                } catch (e) {
                    console.error("❌ Gagal download media:", e.message);
                }
            }

            console.log(`📩 [${isGroup ? groupName : fromName}] ${fromNumber}: ${text}`);

            const [insertResult] = await db.execute(
                `INSERT INTO messages (from_number, from_name, message, message_type, is_group, group_name, is_incoming, media_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)`,
                [fromNumber, fromName, text, messageType, isGroup ? 1 : 0, groupName, !msg.key.fromMe ? 1 : 0, mediaUrl]
            );

            // Broadcast SSE ke client yang terhubung
            const sseData = {
                id: insertResult.insertId,
                from_number: fromNumber,
                from_name: fromName,
                message: text,
                message_type: messageType,
                is_group: isGroup ? 1 : 0,
                group_name: groupName,
                is_incoming: !msg.key.fromMe ? 1 : 0,
                media_url: mediaUrl,
                timestamp: new Date().toISOString()
            };
            broadcastSSE("new_message", sseData);
        }
    });
}

connectToWhatsApp();

fs.watch(".", async (event, filename) => {
    if (filename === "pair_request.txt" && fs.existsSync("pair_request.txt")) {
        const phone = fs.readFileSync("pair_request.txt", "utf-8").trim();
        fs.unlinkSync("pair_request.txt");
        console.log(`📲 Pairing request: ${phone}`);
        if (phone === "clear") {
            pairingPhoneActive = null;
            pairingCodeRequested = false;
            
            stopCurrentSocket();
            
            // Wait 1.5 seconds for socket shutdown
            await new Promise((resolve) => setTimeout(resolve, 1500));
            
            // Purge credentials and status files
            if (fs.existsSync("auth_info")) {
                try {
                    fs.rmSync("auth_info", { recursive: true, force: true });
                    console.log("🧹 Cleaned auth_info on disconnect");
                } catch (e) {
                    console.error("⚠️ Failed to delete auth_info:", e.message);
                }
            }
            if (fs.existsSync("qr.txt")) {
                try { fs.unlinkSync("qr.txt"); } catch (_) {}
            }
            if (fs.existsSync("pairing_code.txt")) {
                try { fs.unlinkSync("pairing_code.txt"); } catch (_) {}
            }
            
            // Update database status
            await updateStatus("disconnected", null);
            
            // Connect in standard QR mode
            connectToWhatsApp();
        } else {
            connectToWhatsApp(phone);
        }
    }
});
