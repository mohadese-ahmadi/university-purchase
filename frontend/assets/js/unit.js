import { $, node, api, icons, problem, latin, gregorian } from "./common.js";

function renderRules(row, id) {
  const type = row.querySelector("select").value;
  const area = row.querySelector(".field-rules");
  area.replaceChildren();
  function add(key, title, hint) {
    const label = node("label", title);
    const input = node("input", undefined, "form-control");
    label.htmlFor = input.id = key + id;
    input.dataset.rule = key;
    input.dir = "ltr";
    input.placeholder = hint;
    if (type !== "date") input.inputMode = "numeric";
    label.append(input);
    area.append(label);
  }
  if (type === "bool") return;
  if (type === "text" || type === "textarea") {
    add("max_length", "حداکثر تعداد نویسه", type === "text" ? "255" : "2000");
  } else {
    const date = type === "date";
    add("min", date ? "از تاریخ شمسی" : "حداقل", date ? "۱۴۰۴/۰۱/۰۱" : "");
    add("max", date ? "تا تاریخ شمسی" : "حداکثر", date ? "۱۴۰۴/۱۲/۲۹" : "");
  }
  area.append(node("small", "این محدودیت‌ها اختیاری‌اند."));
}

function readField(row) {
  const type = row.querySelector("select").value;
  const label = row.querySelector(".label").value.trim();
  const rules = {};
  for (const input of row.querySelectorAll("[data-rule]")) {
    const raw = latin(input.value.trim());
    if (!raw) continue;
    const key = input.dataset.rule;
    if (type === "date") {
      rules[key] = gregorian(raw);
      if (!rules[key]) throw new Error(label + "، تاریخ شمسی معتبر وارد کنید.");
    } else {
      if (!/^-?\d+$/.test(raw) || !Number.isSafeInteger(Number(raw)))
        throw new Error(label + "، عدد صحیح در محدوده مجاز وارد کنید.");
      const limit = type === "text" ? 255 : 2000;
      if (key === "max_length" && (+raw < 1 || +raw > limit))
        throw new Error(label + "، طول مجاز از ۱ تا " + limit + " است.");
      rules[key] = Number(raw);
    }
  }
  if (rules.min > rules.max) throw new Error(label + "، حداقل از حداکثر بیشتر است.");
  return {
    label, type,
    name: row.querySelector(".technical").value,
    required: row.querySelector(".form-check-input").checked,
    validation_rules: rules,
  };
}

export function renderUnit(home, sync) {
  const form = node("form", undefined, "unit-editor");
  form.innerHTML = `
    <section class="panel">
      <h2><i data-icon="uni"></i>مشخصات واحد</h2>
      <div class="row g-3">
        <div class="col-sm-8">
          <label for="title">عنوان واحد</label>
          <input class="form-control" id="title" placeholder="مثلاً دانشکده پزشکی" maxlength="150" required>
        </div>
        <div class="col-sm-4">
          <label for="code">کد واحد</label>
          <input class="form-control" dir="ltr" id="code" pattern="[a-zA-Z]{3}" maxlength="3" placeholder="med" title="سه حرف انگلیسی" required>
          <small>سه حرف انگلیسی، مثل med</small>
        </div>
      </div>
    </section>
    <section class="panel">
      <h2><i data-icon="add"></i>فیلدهای اختصاصی</h2>
      <p>اگر این واحد فقط به اطلاعات عمومی نیاز دارد، این بخش را خالی بگذارید.</p>
      <div id="rows"></div>
      <button id="addRow" class="secondary" type="button">＋ افزودن فیلد</button>
    </section>
    <p role="alert" class="error"></p>
    <div class="actions">
      <button id="save" class="primary" type="submit">ثبت واحد دانشگاهی</button>
      <button class="secondary" id="cancel" type="button">انصراف</button>
    </div>`;
  $("other").append(form);
  icons();
  const rows = $("rows"),
    add = $("addRow"),
    msg = form.querySelector(".error");
  let next = 0;
  add.onclick = () => {
    const row = node("div", undefined, "unit-row");
    const id = ++next;
    row.innerHTML = `
      <div><label for="label${id}">عنوان فیلد</label><input id="label${id}" class="form-control label" maxlength="150" required placeholder="نام استاد"></div>
      <div><label for="name${id}">نام فنی</label><input id="name${id}" class="form-control technical" dir="ltr" maxlength="64" required pattern="[a-z][a-z0-9_]{0,63}" title="با حرف کوچک انگلیسی شروع کنید. فقط حروف کوچک، عدد و زیرخط مجاز است." placeholder="teacher_name"></div>
      <div><label for="type${id}">نوع فیلد</label><select class="form-select" id="type${id}"><option value="text">متن</option><option value="number">عدد</option><option value="date">تاریخ</option><option value="textarea">متن بلند</option><option value="bool">بله / خیر</option></select></div>
      <label class="req"><input type="checkbox" class="form-check-input" checked> الزامی</label>
      <button class="remove" type="button">حذف</button>
      <div class="field-rules"></div>`;
    row.querySelector("select").onchange = () => renderRules(row, id);
    renderRules(row, id);
    const tech = row.querySelector(".technical");
    tech.oninput = () => {
      tech.value = tech.value.toLowerCase().replace(/\s+/g, "_");
    };
    row.querySelector(".remove").onclick = () => {
      row.remove();
      add.disabled = false;
    };
    rows.append(row);
    row.querySelector("input").focus();
    add.disabled = rows.children.length >= 30;
  };
  $("cancel").onclick = home;
  form.onsubmit = async (e) => {
    e.preventDefault();
    if (form.inert) return;
    let fields;
    try {
      fields = [...rows.children].map(readField);
    } catch (error) {
      msg.textContent = error.message;
      return;
    }
    const data = { title: $("title").value.trim(), code: $("code").value.toLowerCase(), fields };
    msg.textContent = "";
    form.inert = true;
    try {
      const unit = await api("/admin/units", data);
      if (!form.isConnected) return;
      if (!$("unit").disabled) $("unit").add(new Option(unit.title, unit.id));
      else location.reload();
      home();
      const ok = node("button", "بستن", "primary");
      ok.onclick = () => $("modal").close();
      $("contents").replaceChildren(
        node("h2", "واحد ثبت شد"),
        node("p", unit.title + " به فهرست واحدهای فرم خرید اضافه شد."),
        ok,
      );
      $("modal").showModal();
    } catch (error) {
      msg.textContent = problem(error);
      if ([401, 403].includes(error.code)) await sync();
    } finally {
      form.inert = false;
    }
  };
}
