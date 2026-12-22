import { renderPurchases } from "./purchases.js";
import { $, node, icons, api, problem } from "./common.js";
import { renderUnit } from "./unit.js";
let user = null,
  page = "form",
  syncId = 0;
function drawer(open) {
  $("side").classList.toggle("open", open);
  $("shade").hidden = !open;
  $("menu").setAttribute("aria-expanded", open);
}
function display(key, title) {
  page = key;

  drawer(false);
  $("formPage").hidden = key !== "form";
  $("other").hidden = key === "form";
  $("other").replaceChildren(node("h1", title));
  $("crumb").textContent = title;
  document
    .querySelectorAll("nav button")
    .forEach((b) => b.classList.toggle("selected", b.dataset.page === key));
  window.scrollTo(0, 0);
}
function home() {
  display("form", "درخواست خرید کالا");
}
function identity(data) {
  const next = data.user;
  if ((!next || next.role !== "admin" || next.id !== user?.id) && page !== "form") home();
  user = next;
  $("name").textContent = user?.username || "کاربر مهمان";
  $("login").textContent = user ? "خروج از حساب" : "ورود به سامانه";
  const nav = $("privateNav");
  nav.replaceChildren();
  if (user?.role !== "admin") return;
  for (const [key, iconName] of [["units", "uni"], ["purchases", "receipt"]]) {
    if (!data.menu?.[key]) continue;
    const button = node("button"), icon = node("i");
    icon.dataset.icon = iconName;
    button.dataset.page = key;
    button.classList.toggle("selected", page === key);
    button.append(icon, data.menu[key]);
    button.onclick = () => {
      if (page === key) return drawer(false);
      display(key, data.menu[key]);
      if (key === "units") renderUnit(home, sync);
      else renderPurchases(sync);
    };
    nav.append(button);
  }
  icons();
}
async function sync() {
  const rev = ++syncId;
  let data;
  try {
    data = await api("/auth/me");
  } catch {
    data = { user: null };
  }
  if (rev === syncId) identity(data);
}
function login(setup = false) {
  drawer(false);
  const form = node("form"),
    dialog = $("modal");
  form.append(node("h2", setup ? "ثبت نخستین مدیر" : "ورود به سامانه"));
  const options = setup ? ["code", "username", "password"] : ["username", "password"];
  for (const key of options) {
    const label = node(
      "label",
      { code: "کد یک‌بارمصرف راه‌اندازی", username: "نام کاربری", password: "رمز عبور" }[key],
    );
    const input = node("input", undefined, "form-control");
    input.type = key === "password" ? "password" : "text";
    input.autocomplete =
      key === "password"
        ? setup
          ? "new-password"
          : "current-password"
        : key === "code"
          ? "one-time-code"
          : "username";
    input.required = true;
    input.dir = "ltr";
    input.name = key;
    input.id = label.htmlFor = "account-" + key;
    form.append(label, input);
  }
  const msg = node("p", "", "error"),
    actions = node("div", undefined, "actions"),
    ok = node("button", setup ? "ثبت و ورود" : "ورود", "primary"),
    cancel = node("button", "انصراف", "secondary");
  cancel.type = "button";
  cancel.onclick = () => dialog.close();
  actions.append(ok, cancel);
  form.append(msg, actions);
  form.onsubmit = async (e) => {
    e.preventDefault();
    ok.disabled = true;
    cancel.disabled = true;
    try {
      await api(setup ? "/auth/setup" : "/auth/login", Object.fromEntries(new FormData(form)));
      await sync();
      dialog.close();
      form.reset();
      if (innerWidth <= 980) drawer(true);
    } catch (error) {
      msg.textContent = problem(error);
    } finally {
      ok.disabled = false;
      cancel.disabled = false;
    }
  };
  $("contents").replaceChildren(form);
  dialog.showModal();
}
export async function initAccount() {
  $("menu").onclick = () => drawer(true);
  $("shade").onclick = () => drawer(false);
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") drawer(false);
  });
  document.querySelector("[data-page=form]").onclick = home;
  document.querySelector(".account").onclick = async () => {
    if (!user) return login();
    if (!confirm("از حساب خارج می‌شوید؟")) return;
    try {
      await api("/auth/logout", {});
      location.reload();
    } catch (error) {
      alert(problem(error));
      await sync();
    }
  };
  await sync();
  if (location.hash === "#setup" && !user) {
    history.replaceState(null, "", "/");
    login(true);
  }
  addEventListener("focus", sync);
  addEventListener("pageshow", (e) => {
    if (e.persisted) sync();
  });
  setInterval(sync, 60000);
}
