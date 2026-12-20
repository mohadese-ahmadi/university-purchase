export const $ = (id) => document.getElementById(id);
export function node(tag, text, cls) {
  const element = document.createElement(tag);
  if (text !== undefined) element.textContent = text;
  if (cls) element.className = cls;
  return element;
}
export async function api(path, body) {
  const options = { cache: "no-store", signal: AbortSignal.timeout(20000) };
  if (body !== undefined) {
    const { token } = await api("/csrf-token");
    options.headers = { "Content-Type": "application/json", "X-CSRF-Token": token };
    options.method = "POST";
    options.body = JSON.stringify(body);
  }
  const response = await fetch("/api/v1" + path, options);
  const result = await response.json();
  if (!response.ok)
    throw Object.assign(new Error(result.message), {
      errors: result.errors,
      code: response.status,
    });
  return result.data;
}
export function problem(error) {
  return error.code
    ? error.message
    : "ارتباط با سامانه برقرار نشد. پیش از ارسال مجدد، وضعیت ثبت را بررسی کنید.";
}
export function icons() {
  const paths = {
    logo: "M2 9 12 4l10 5-10 5L2 9Zm4 3v5q6 5 12 0v-5M22 9v8",
    add: "M14 2H5v20h14V7l-5-5v5h5m-7 4v7m-3.5-3.5h7",
    book: "M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14",
    person: "M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21q0-7 8-7t8 7",
    exit: "M10 3H4v18h6m-1-9h13m-5-5 5 5-5 5",
    menu: "M3 5h18M3 12h18M3 19h18",
    home: "M2 11 12 3l10 8M5 9v12h5v-6h4v6h5V9",
    left: "M14 6 8 12l6 6",
    date: "M3 5h18v16H3zM3 10h18M8 3v4m8-4v4M8 14h1m6 0h1m-8 3h1",
    box: "M12 2 2 7v11l10 5 10-5V7L12 2ZM2 7l10 5 10-5m-10 5v11M7 4.5l10 5v4",
    uni: "M2 8 12 3l10 5H2Zm3 3v7m5-7v7m4-7v7m5-7v7M2 21h20",
    receipt: "M5 2h14v20l-4-2-3 2-3-2-4 2V2Zm4 5h6m-6 4h6m-6 4h3",
    send: "M22 3 2 11l8 3 3 8 9-19ZM10 14 22 3",
    reset: "M3 10a9 9 0 1 1 1 7M3 4v6h6",
    info: "M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM12 11v6m0-10v.5",
  };
  document.querySelectorAll("[data-icon]").forEach((i) => {
    i.innerHTML =
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' +
      paths[i.dataset.icon] +
      '"/></svg>';
  });
}
export const latin = (s) => s.replace(/[۰-۹٠-٩]/g, (d) => String(d.charCodeAt(0) % 16));
export const fa = (n) => BigInt(n).toLocaleString("fa-IR");
export function gregorian(text) {
  const match = latin(text).match(/^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})$/);
  if (!match) return null;
  const [y, m, d] = match.slice(1).map(Number);
  if (y < 1000 || y > 1600 || m < 1 || m > 12 || d < 1 || d > 31) return null;
  const cal = new Intl.DateTimeFormat("en-US-u-ca-persian", {
    year: "numeric",
    month: "numeric",
    day: "numeric",
    timeZone: "UTC",
  });
  const offset = (m - 1) * 30 + Math.min(6, m - 1) + d - 1;
  for (let day = 18; day <= 23; day++) {
    const date = new Date(Date.UTC(y + 621, 2, day + offset));
    const parts = Object.fromEntries(cal.formatToParts(date).map((p) => [p.type, +p.value]));
    if (parts.year === y && parts.month === m && parts.day === d)
      return date.toISOString().slice(0, 10);
  }
  return null;
}
