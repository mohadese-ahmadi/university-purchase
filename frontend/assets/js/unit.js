import { $, node, api, icons, problem } from "./common.js";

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
      <div><label for="label${id}">عنوان فیلد</label><input id="label${id}" class="form-control label" maxlength="150" required placeholder="نام پزشک"></div>
      <div><label for="name${id}">نام فنی</label><input id="name${id}" class="form-control technical" dir="ltr" maxlength="64" required pattern="[a-z][a-z0-9_]{0,63}" title="با حرف کوچک انگلیسی شروع کنید. فقط حروف کوچک، عدد و زیرخط مجاز است." placeholder="doctor_name"></div>
      <div><label for="type${id}">نوع فیلد</label><select class="form-select" id="type${id}"><option value="text">متن</option><option value="number">عدد</option><option value="date">تاریخ</option><option value="textarea">متن بلند</option></select></div>
      <label class="req"><input type="checkbox" class="form-check-input" checked> الزامی</label>
      <button class="remove" type="button">حذف</button>`;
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
    const fields = [...rows.children].map((row) => ({
      label: row.querySelector(".label").value.trim(),
      name: row.querySelector(".technical").value,
      type: row.querySelector("select").value,
      required: row.querySelector(".form-check-input").checked,
    }));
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
