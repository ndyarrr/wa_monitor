import express from "express";
import cors from "cors";
import fs from "fs";
import "dotenv/config";
import { db } from "./db.js";
import { getSock, addSSEClient, removeSSEClient } from "./sock.js";

const app = express();
app.use(cors());
app.use(express.json());

app.get("/status", async (req, res) => {
    const [rows] = await db.execute("SELECT * FROM bot_status WHERE id = 1");
    res.json(rows[0] || { status: "disconnected" });
});

app.get("/events", (req, res) => {
    res.setHeader("Content-Type", "text/event-stream");
    res.setHeader("Cache-Control", "no-cache");
    res.setHeader("Connection", "keep-alive");
    res.setHeader("Access-Control-Allow-Origin", "*");

    // Send initial connection check comment
    res.write(": ok\n\n");

    addSSEClient(res);

    req.on("close", () => {
        removeSSEClient(res);
    });
});

app.get("/qr", async (req, res) => {
    const [rows] = await db.execute("SELECT status FROM bot_status WHERE id = 1");
    const status = rows[0]?.status || "disconnected";
    res.json({
        qr: fs.existsSync("qr.txt") ? fs.readFileSync("qr.txt", "utf-8") : null,
        status: status
    });
});

app.get("/messages", async (req, res) => {
    const limit = parseInt(req.query.limit) || 50;
    const [rows] = await db.execute(
        "SELECT * FROM messages ORDER BY timestamp DESC LIMIT ?", [limit]
    );
    res.json(rows);
});

app.get("/stats", async (req, res) => {
    const [[{ total }]] = await db.execute("SELECT COUNT(*) as total FROM messages");
    const [[{ today }]] = await db.execute("SELECT COUNT(*) as today FROM messages WHERE DATE(timestamp) = CURDATE()");
    const [[{ incoming }]] = await db.execute("SELECT COUNT(*) as incoming FROM messages WHERE is_incoming = 1");
    const [[{ groups }]] = await db.execute("SELECT COUNT(*) as groups FROM messages WHERE is_group = 1");
    res.json({ total, today, incoming, groups });
});

app.post("/pair/phone", async (req, res) => {
    const { phone } = req.body;
    if (!phone) return res.status(400).json({ error: "Nomor HP wajib diisi" });
    
    let formatted = phone.replace(/\D/g, "");
    if (formatted.startsWith("0")) {
        formatted = "62" + formatted.slice(1);
    } else if (formatted.startsWith("8")) {
        formatted = "62" + formatted;
    }
    if (formatted.length < 10) return res.status(400).json({ error: "Nomor tidak valid" });

    try {
        // Hapus pairing code lama supaya pairing bersih
        if (fs.existsSync("pairing_code.txt")) fs.unlinkSync("pairing_code.txt");

        // Tulis request ke file, index.js yang handle
        fs.writeFileSync("pair_request.txt", formatted);

        // Tunggu sampai pairing_code.txt muncul (max 15 detik)
        let waited = 0;
        while (!fs.existsSync("pairing_code.txt") && waited < 15000) {
            await new Promise((r) => setTimeout(r, 500));
            waited += 500;
        }

        const code = fs.existsSync("pairing_code.txt")
            ? fs.readFileSync("pairing_code.txt", "utf-8")
            : null;

        if (!code) return res.status(408).json({ error: "Timeout, coba lagi" });
        res.json({ success: true, code });
    } catch (e) {
        res.status(500).json({ error: e.message });
    }
});

app.get("/pair/code", (req, res) => {
    res.json({ code: fs.existsSync("pairing_code.txt") ? fs.readFileSync("pairing_code.txt", "utf-8") : null });
});

app.post("/send", async (req, res) => {
    const { to, message } = req.body;
    if (!to || !message) return res.status(400).json({ error: "to dan message wajib diisi" });
    const sock = getSock();
    if (!sock) return res.status(503).json({ error: "Bot belum terhubung" });
    try {
        const jid = to.includes("@") ? to : `${to}@s.whatsapp.net`;
        await sock.sendMessage(jid, { text: message });
        res.json({ success: true });
    } catch (e) {
        res.status(500).json({ error: e.message });
    }
});

app.post("/pair/qr", async (req, res) => {
    try {
        fs.writeFileSync("pair_request.txt", "clear");
        res.json({ success: true });
    } catch (e) {
        res.status(500).json({ error: e.message });
    }
});

app.post("/disconnect", async (req, res) => {
    try {
        fs.writeFileSync("pair_request.txt", "clear");
        res.json({ success: true });
    } catch (e) {
        res.status(500).json({ error: e.message });
    }
});

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => console.log(`🚀 API berjalan di http://localhost:${PORT}`));