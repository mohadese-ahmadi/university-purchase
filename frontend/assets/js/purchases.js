import { $, api, fa, node, problem } from "./common.js";

const base = "/admin/purchase-requests";
const timestamp = new Intl.DateTimeFormat("fa-IR-u-ca-persian", {
  dateStyle: "medium", timeStyle: "short", timeZone: "Asia/Tehran",
});
const created = (item) => timestamp.format(new Date(item.created_at * 1000));
const money = (amount) => fa(amount) + " تومان";
const total = (item) => money(BigInt(item.quantity) * BigInt(item.unit_price));

function answer({ type, value }) {
  if (type === "bool") return value ? "بله" : "خیر";
  if (type === "number") return fa(value);
  if (type === "date")
    return new Date(value + "T00:00:00Z").toLocaleDateString("fa-IR-u-ca-persian", { timeZone: "UTC" });
  return value;
}

function button(label, click) {
  const element = node("button", label, "secondary");
  element.type = "button";
  element.onclick = click;
  return element;
}

function details(item, back) {
  const box = node("section", undefined, "panel purchase-detail");
  box.append(node("h2", "درخواست شماره " + fa(item.id)), button("بازگشت به فهرست", back));
  function line(label, value) {
    const row = node("div", undefined, "purchase-line");
    row.append(node("span", label), node("strong", value));
    box.append(row);
  }
  line("زمان ثبت به وقت تهران", created(item));
  line("عنوان کالا", item.item_title);
  line("واحد دانشگاهی", item.unit_title);
  line("تعداد", fa(item.quantity));
  line("قیمت واحد", money(item.unit_price));
  line("مبلغ تقریبی کل", total(item));
  box.append(node("h2", "اطلاعات اختصاصی", "mt-4"));
  if (!item.answers.length) box.append(node("p", "پاسخ اختصاصی ثبت نشده است."));
  for (const field of item.answers) line(field.label, answer(field));
  return box;
}

export function renderPurchases(sync) {
  const host = node("div", undefined, "purchase-history");
  $("other").append(host);
  host.setAttribute("aria-live", "polite");
  async function load(page, id) {
    host.replaceChildren(node("p", "در حال دریافت اطلاعات…"));
    try {
      const data = await api(id ? base + "/" + id : base + "?page=" + page);
      if (!host.isConnected) return;
      window.scrollTo(0, 0);
      if (id) return host.replaceChildren(details(data, () => load(page)));
      const box = node("section", undefined, "panel");
      const bar = node("div", undefined, "purchase-bar");
      bar.append(node("strong", "جدیدترین درخواست‌ها"), button("به‌روزرسانی", () => load(1)));
      box.append(bar);
      if (!data.items.length) box.append(node("p", "درخواستی در این صفحه وجود ندارد."));
      for (const item of data.items) {
        const row = node("button", undefined, "purchase-row");
        row.type = "button";
        const name = node("span");
        name.append(node("strong", "شماره " + fa(item.id) + " · " + item.item_title),
          node("small", item.unit_title + " · " + created(item)));
        row.append(name, node("span", total(item)), node("b", "جزئیات ‹"));
        row.onclick = () => load(page, item.id);
        box.append(row);
      }
      const footer = node("div", undefined, "purchase-bar mt-3");
      if (page > 1) footer.append(button("قبلی", () => load(page - 1)));
      footer.append(node("span", "صفحه " + fa(page)));
      if (data.has_next) footer.append(button("بعدی", () => load(page + 1)));
      box.append(footer);
      host.replaceChildren(box);
    } catch (error) {
      if (!host.isConnected) return;
      host.replaceChildren(node("p", problem(error), "error"), button("دوباره تلاش کنید", () => load(page, id)));
      if ([401, 403].includes(error.code)) await sync();
    }
  }
  load(1);
}
