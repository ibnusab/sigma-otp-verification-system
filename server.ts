import express from "express";
import proxy from "express-http-proxy";
import { spawn } from "child_process";
import path from "path";
import fs from "fs";

const PORT = 3000;
const PHP_PORT = 8080;

// Start PHP Built-in Web Server
console.log("Starting PHP Built-in Server on port " + PHP_PORT + "...");
const phpServer = spawn("php", ["-S", `127.0.0.1:${PHP_PORT}`, "-t", "."], {
  cwd: process.cwd(),
  stdio: "inherit"
});

phpServer.on("error", (err) => {
  console.error("Failed to start PHP process:", err);
});

const app = express();

// Proxy all requests to PHP built-in web server
app.use("/", proxy(`http://127.0.0.1:${PHP_PORT}`, {
  proxyReqOptDecorator: (proxyReqOpts, srcReq) => {
    if (!proxyReqOpts.headers) {
      proxyReqOpts.headers = {};
    }
    const proto = srcReq.headers['x-forwarded-proto'] || (srcReq.secure ? 'https' : 'https');
    const host = srcReq.headers['x-forwarded-host'] || srcReq.headers['host'];
    
    proxyReqOpts.headers['x-forwarded-proto'] = proto;
    if (host) {
      proxyReqOpts.headers['x-forwarded-host'] = host;
    }
    return proxyReqOpts;
  },
  userResHeaderDecorator(headers, userReq, userRes, proxyReq, proxyRes) {
    if (headers['set-cookie']) {
      const rawCookies = Array.isArray(headers['set-cookie'])
        ? headers['set-cookie']
        : [headers['set-cookie']];

      const updatedCookies = rawCookies.map((cookie: string) => {
        let updated = cookie;
        // Ensure SameSite=None
        if (!/SameSite=/i.test(updated)) {
          updated += '; SameSite=None';
        } else {
          updated = updated.replace(/SameSite=Lax/i, 'SameSite=None').replace(/SameSite=Strict/i, 'SameSite=None');
        }
        // Ensure Secure
        if (!/Secure/i.test(updated)) {
          updated += '; Secure';
        }
        // Ensure Partitioned (CHIPS for iframe compatibility)
        if (!/Partitioned/i.test(updated)) {
          updated += '; Partitioned';
        }
        return updated;
      });

      headers['set-cookie'] = updatedCookies;
    }
    return headers;
  }
}));

app.listen(PORT, "0.0.0.0", () => {
  console.log(`Sigma OTP Express-PHP Bridge server listening on http://0.0.0.0:${PORT}`);
});
