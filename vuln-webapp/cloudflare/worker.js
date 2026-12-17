function escapeHtml(str) {
  return String(str)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function isValidEmail(email) {
  return typeof email === "string" && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) && email.length <= 254;
}

function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

function formatTimestamp(unixSeconds) {
  const d = new Date(Number(unixSeconds) * 1000);
  const pad = (n) => String(n).padStart(2, "0");
  return d.getUTCFullYear() + "-" + pad(d.getUTCMonth() + 1) + "-" + pad(d.getUTCDate()) + " " + pad(d.getUTCHours()) + ":" + pad(d.getUTCMinutes()) + ":" + pad(d.getUTCSeconds());
}

async function getParams(request) {
  const url = new URL(request.url);
  const params = new Map();
  for (const [k, v] of url.searchParams.entries()) params.set(k, v);
  if (request.method === "POST") {
    const ct = request.headers.get("content-type") || "";
    if (ct.includes("application/x-www-form-urlencoded")) {
      const body = await request.text();
      const form = new URLSearchParams(body);
      for (const [k, v] of form.entries()) params.set(k, v);
    }
  }
  return params;
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    if (url.pathname === "/favicon.ico") return new Response(null, { status: 204 });
    if (url.pathname === "/robots.txt") {
      return new Response("User-agent: *\nDisallow: /\n", { headers: { "content-type": "text/plain; charset=utf-8" } });
    }

    const params = await getParams(request);
    const rawWindow = params.has("race_window") ? parseInt(params.get("race_window"), 10) : 50000;
    const raceWindowUs = Number.isFinite(rawWindow) ? Math.max(0, Math.min(rawWindow, 5000000)) : 50000;
    const raceWindowMs = Math.round((raceWindowUs / 1000) * 1000) / 1000;

    const out = [];
    async function runRaceWindow() {
      if (raceWindowUs > 0) {
        await sleep(raceWindowUs / 1000);
        out.push("Executed a artifically race window of " + raceWindowMs + " ms.<br>");
      }
    }

    out.push("<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"utf-8\"><title>Raceocat - Vulnerable Web App</title></head><body>");
    out.push("<h1>Vulnerable Web App</h1>");
    out.push("<p>There are three challenges, all of them vulnerable to race conditions. You can try to exploit the race condition weaknesses with tools such as <a href=\"https://github.com/JavanXD/Raceocat/\" target=\"_blank\" rel=\"noopener\">Raceocat</a>.</p>");
    out.push("<p><i>RACE_WINDOW</i> is <b>" + raceWindowMs + "</b> ms.<br> For this testing environment a artifically race window might be required because this application is created with a small sample data set. By increasing the <i>RACE_WINDOW</i> value you can simulate a slow webserver or a unperformant database and increase your chances. You can change or disable it by adding <code>?race_window=0</code> (in microseconds) as parameter.</p>");

    // Challenge 1: Bank account withdraw
    out.push("<h2>Challenge 1: Bank account withdraw</h2>");
    out.push("<p>You can withdraw only enough money so that your bank account is not in the negative. Your bank account can not overspend.</p>");
    out.push("<p><a href=\"?accountID=1\">View bank account balance of accountID 1</a><br><a href=\"?accountID=2\">View bank account balance of accountID 2</a><br>Action: <a href=\"?accountID=1&amp;amount=500\">Withdraw 500&euro; from accountID 1</a></p>");

    if (params.has("accountID")) {
      const accountID = parseInt(params.get("accountID"), 10) || 0;
      const row = await env.DB.prepare("SELECT balance FROM bank WHERE accountID = ? LIMIT 1").bind(accountID).first();
      let balance = 0;
      if (row) {
        balance = Number(row.balance);
        out.push("Current balance: " + balance + " &euro;<br>");
      }
      if (params.has("amount")) {
        const amount = parseInt(params.get("amount"), 10) || 0;
        out.push("You are withdrawing: " + amount + " &euro; <br>");
        const newBalance = balance - amount;
        await runRaceWindow();
        if (newBalance >= 0) {
          const res = await env.DB.prepare("UPDATE bank SET balance = balance - ? WHERE accountID = ?").bind(amount, accountID).run();
          if (res.meta && res.meta.changes === 1) {
            out.push("Withdrawed " + amount + " &euro;, the new balance is " + newBalance + " &euro;.<br>");
          } else {
            out.push("AccountID " + accountID + " not found.<br>");
          }
        } else {
          out.push("You don't have enought money in your bank account (currently: " + balance + " &euro;) to withdrawal " + amount + " &euro;.<br>");
        }
      }
    }

    // Challenge 2: Multiple poll votes
    out.push("<h2>Challenge 2: Multiple poll votes</h2>");
    out.push("<p>You are only allowed to like a postingID once. Similar to a facebook post or a twitter feed.</p>");
    out.push("<p><a href=\"?postingID=1\">View all the likes of postingID 1</a><br>Action: <a href=\"?postingID=1&amp;userID=5\">Like postingID 1 with userID 5</a></p>");

    if (params.has("postingID")) {
      const postingID = parseInt(params.get("postingID"), 10) || 0;
      if (params.has("userID")) {
        const userID = parseInt(params.get("userID"), 10) || 0;
        const existing = await env.DB.prepare("SELECT postingID, userID FROM likes WHERE userID = ? AND postingID = ?").bind(userID, postingID).all();
        if ((existing.results || []).length === 0) {
          out.push("Not liked this post before, add you to the likers.<br>");
          await runRaceWindow();
          const ins = await env.DB.prepare("INSERT INTO likes (postingID, userID) VALUES (?, ?)").bind(postingID, userID).run();
          if (ins.meta && ins.meta.last_row_id) {
            out.push("Liked success.<br>");
          } else {
            out.push("error while liking.<br>");
          }
        } else {
          out.push("Already liked, can't like twice.<br>");
        }
      }
      const likesRes = await env.DB.prepare("SELECT postingID, userID FROM likes WHERE postingID = ?").bind(postingID).all();
      const rows = likesRes.results || [];
      out.push("The posting with postingID " + postingID + " was liked by the following people:<br>");
      if (rows.length > 0) {
        for (const r of rows) out.push("- Liked by userID " + Number(r.userID) + "<br>");
        out.push("Total likes: " + rows.length + "<br>");
      } else {
        out.push("- Noone liked this posting yet, be the first one.<br>");
      }
    }

    // Challenge 3: Brute force 2FA code
    const limitLogins = 5;
    const limitSeconds = 5 * 60;
    out.push("<h2>Challenge 3: Brute force 2FA code</h2>");
    out.push("<p>To slow down brute forcing attacks you are only allowed to login " + limitLogins + " times per " + (limitSeconds / 60) + " minutes.</p>");
    out.push("<p><a href=\"?email=raceme@example.org\">View login log for <i>raceme@example.org</i></a><br>Action: <a href=\"?email=raceme@example.org&amp;code=0022\">Try to login using 0022 as 2FA code</a><br>Action: <a href=\"?email=raceme@example.org&amp;code=0012\">Try to login using 0012 as 2FA code</a></p>");

    if (params.has("email") && isValidEmail(params.get("email"))) {
      const email = params.get("email");
      const nowSec = Math.floor(Date.now() / 1000);
      const sinceSec = nowSec - limitSeconds;
      if (params.has("code")) {
        const code = parseInt(params.get("code"), 10) || 0;
        const recent = await env.DB.prepare("SELECT loginID FROM logins WHERE email = ? AND timestamp >= ?").bind(email, sinceSec).all();
        if ((recent.results || []).length < limitLogins) {
          let loginSuccess = 0;
          const userMatch = await env.DB.prepare("SELECT userID FROM user WHERE email = ? AND code = ? LIMIT 1").bind(email, code).first();
          if (userMatch) {
            out.push("Login success, 2FA code '" + code + "' is correct.<br>");
            loginSuccess = 1;
          } else {
            out.push("Wrong code.<br>");
          }
          await runRaceWindow();
          await env.DB.prepare("INSERT INTO logins (email, code, success, timestamp) VALUES (?, ?, ?, ?)").bind(email, code, loginSuccess, Math.floor(Date.now() / 1000)).run();
        } else {
          out.push("Login limit of " + limitLogins + " tries reached, request blocked.<br>");
        }
      }
      const logRes = await env.DB.prepare("SELECT email, code, success, timestamp FROM logins WHERE email = ? AND timestamp >= ? ORDER BY timestamp DESC LIMIT 20").bind(email, sinceSec).all();
      const logRows = logRes.results || [];
      if (logRows.length > 0) {
        out.push("List of logins within the last " + (limitSeconds / 60) + " minutes:<br>");
        for (const r of logRows) {
          out.push("- <i>" + escapeHtml(r.email) + "</i> tried to login at " + formatTimestamp(r.timestamp) + " by using the 2FA code '" + Number(r.code) + "' and was " + (r.success ? "successfull" : "unsuccessfull") + "<br>");
        }
      } else {
        out.push("No logins in the last " + (limitSeconds / 60) + " minutes.<br>");
      }
    }

    out.push("<h2>Debug info</h2><p>Runtime: <i>Cloudflare Workers + D1</i></p></body></html>");
    return new Response(out.join("\n"), {
      status: 200,
      headers: {
        "content-type": "text/html; charset=UTF-8",
        "x-content-type-options": "nosniff",
        "cache-control": "no-store",
      },
    });
  },
};
