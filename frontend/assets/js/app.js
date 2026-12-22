import { $, node, icons, api, problem, fa, latin, gregorian } from "./common.js";
import { initAccount } from "./account.js";
icons();
document
  .querySelector("time")
  .append(
    new Date().toLocaleDateString("fa-IR", {
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    }),
  );
const form = $("purchase"),
  unit = $("unit"),
  extra = $("extra");
let definitions = [],
  revision = 0,
  ready = false,
  busy = false;
const numeric = (v) => latin(v).replace(/[,٬]/g, "");
function summary() {
  const qty = numeric($("qty").value),
    price = numeric($("price").value);
  const q = /^\d{1,10}$/.test(qty) ? BigInt(qty) : 0n;
  const p = /^\d{1,19}$/.test(price) ? BigInt(price) : 0n;
  $("outItem").textContent = $("item").value.trim() || "—";
  $("outQty").textContent = q ? fa(q) + " عدد" : "—";
  $("outPrice").textContent = p ? fa(p) + " تومان" : "—";
  $("outUnit").textContent = unit.value ? unit.selectedOptions[0].textContent : "—";
  $("total").textContent = fa(p * q);
}
function message(text = "") {
  $("message").textContent = text;
  $("message").hidden = !text;
}
function clearErrors() {
  message();
  form.querySelectorAll(".error").forEach((e) => e.remove());
  form.querySelectorAll(".is-invalid").forEach((e) => e.classList.remove("is-invalid"));
}
function errors(map) {
  clearErrors();
  let first;
  for (const [key, text] of Object.entries(map)) {
    const input = form.elements.namedItem(key);
    if (!input) {
      message(text);
      continue;
    }
    first ??= input;
    input.classList.add("is-invalid");
    const box = input.closest(".field") || input;
    box.after(node("div", text, "error"));
  }
  first?.focus();
}
function retry(target, fn) {
  const button = node("button", "دریافت دوباره", "secondary mt-2");
  button.type = "button";
  button.onclick = fn;
  target.replaceChildren("دریافت اطلاعات ممکن نشد.", button);
}
async function loadUnits() {
  extra.replaceChildren();
  try {
    const rows = await api("/university-units");
    unit.replaceChildren(
      new Option(rows.length ? "واحد دانشگاهی را انتخاب کنید" : "واحد فعالی وجود ندارد", ""),
    );
    rows.forEach((u) => unit.add(new Option(u.title, u.id)));
    unit.disabled = !rows.length;
  } catch {
    retry(extra, loadUnits);
  }
}
async function loadFields() {
  const current = ++revision;
  clearErrors();
  summary();
  ready = false;
  definitions = [];
  extra.replaceChildren();
  if (!unit.value) return;
  extra.textContent = "در حال دریافت فیلدها…";
  try {
    const rows = await api("/university-units/" + unit.value + "/fields");
    if (current !== revision) return;
    definitions = rows;
    extra.replaceChildren(
      node(
        "h3",
        rows.length
          ? "اطلاعات اختصاصی " + unit.selectedOptions[0].textContent
          : "این واحد اطلاعات تکمیلی نیاز ندارد.",
      ),
    );
    for (const f of rows) {
      const wrap = node("div"),
        label = node("label", f.label),
        input = node(f.field_type === "textarea" ? "textarea" : "input");
      input.id = label.htmlFor = "field-" + f.id;
      input.name = "fields." + f.id;
      input.className = "form-control";
      input.required = f.is_required;
      input.placeholder = f.label + " را وارد کنید";
      if (f.field_type === "number") input.inputMode = "numeric";
      if (f.field_type === "textarea") input.rows = 3;
      wrap.append(label, input);
      if (f.field_type === "date") {
        input.dir = "ltr";
        input.placeholder = "۱۴۰۵/۰۱/۱۵";
        wrap.append(node("small", "تاریخ شمسی را به صورت سال/ماه/روز وارد کنید."));
      }
      extra.append(wrap);
    }
    ready = true;
  } catch {
    if (current === revision) retry(extra, loadFields);
  }
}
function reset() {
  revision++;
  form.reset();
  unit.value = "";
  definitions = [];
  ready = false;
  clearErrors();
  extra.replaceChildren();
  summary();
  if (unit.disabled) loadUnits();
}
form.oninput = summary;
$("price").oninput = (e) => {
  const input = e.target,
    value = numeric(input.value);
  if (/^\d{1,19}$/.test(value)) {
    const digits = numeric(input.value.slice(0, input.selectionStart)).length;
    input.value = fa(value);
    let pos = 0,
      n = 0;
    while (pos < input.value.length && n < digits) if (input.value[pos++] !== "٬") n++;
    input.setSelectionRange(pos, pos);
  }
};
unit.onchange = loadFields;
$("clear").onclick = () => {
  if (confirm("اطلاعات واردشده پاک شود؟")) reset();
};
form.onsubmit = async (e) => {
  e.preventDefault();
  if (busy) return;
  clearErrors();
  const bad = {},
    fields = {};
  if (!$("item").value.trim()) bad.item_title = "عنوان کالا را بنویسید.";
  for (const id of ["qty", "price"]) {
    const v = numeric($(id).value);
    if (!/^\d+$/.test(v) || /^0+$/.test(v)) bad[$(id).name] = "عدد صحیح بزرگ‌تر از صفر وارد کنید.";
  }
  if (!unit.value) bad.university_unit_id = "یک واحد انتخاب کنید.";
  else if (!ready) bad.fields = "ابتدا فیلدهای واحد را دریافت کنید.";
  for (const f of definitions) {
    const key = "fields." + f.id;
    let v = $("field-" + f.id).value.trim();
    if (!v) {
      if (f.is_required) bad[key] = "این فیلد الزامی است.";
      continue;
    }
    if (f.field_type === "date") {
      v = gregorian(v);
      if (!v) bad[key] = "تاریخ شمسی معتبر وارد کنید.";
    }
    if (f.field_type === "number") v = latin(v);
    fields[f.id] = v;
  }
  if (Object.keys(bad).length) return errors(bad);
  const data = {
    item_title: $("item").value.trim(),
    university_unit_id: unit.value,
    quantity: numeric($("qty").value),
    unit_price: numeric($("price").value),
    fields,
  };
  busy = true;
  form.inert = true;
  $("submit").disabled = true;
  message("در حال ثبت درخواست…");
  try {
    const saved = await api("/purchase-requests", data);
    reset();
    const close = node("button", "بستن", "primary w-100 mt-3");
    close.onclick = () => $("modal").close();
    $("contents").replaceChildren(
      node("h2", "درخواست با موفقیت ثبت شد"),
      node("p", "شماره درخواست شما " + fa(saved.id) + " است."),
      close,
    );
    $("modal").showModal();
  } catch (err) {
    form.inert = false;
    if (err.errors) errors(err.errors);
    else message(problem(err));
  } finally {
    busy = false;
    form.inert = false;
    $("submit").disabled = false;
  }
};
initAccount();
loadUnits();
