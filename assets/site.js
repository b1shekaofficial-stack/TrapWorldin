const RANKS = [
  {
    name: "PHOENIX", free: true, price: 0, avatar: "assets/img/avatars/phoenix.svg",
    features: ["Набор /kit phoenix", "3 дома /sethome", "2 привата", "/craft, /hat, /feed"]
  },
  {
    name: "OVERLORD", free: true, price: 0, avatar: "assets/img/avatars/overlord.svg",
    features: ["Набор /kit overlord", "5 домов /sethome", "4 привата", "Виртуальный эндер-сундук /ec"]
  },
  {
    name: "PALADIN", price: 19, avatar: "assets/img/avatars/paladin.svg",
    features: ["Набор /kit paladin", "6 домов /sethome", "5 приватов", "/heal и /near"]
  },
  {
    name: "GUARDIAN", price: 49, avatar: "assets/img/avatars/guardian.svg",
    features: ["Набор /kit guardian", "7 домов /sethome", "6 приватов", "Виртуальная наковальня /anvil"]
  },
  {
    name: "LUXE", price: 79, avatar: "assets/img/avatars/luxe.svg",
    features: ["Набор /kit luxe", "9 домов /sethome", "8 приватов", "Ремонт предметов /repair"]
  },
  {
    name: "ETERNITY", price: 129, avatar: "assets/img/avatars/eternity.svg",
    features: ["Набор /kit eternity", "12 домов /sethome", "10 приватов", "Возврат на точку смерти /back"]
  },
  {
    name: "KRATOS", price: 249, avatar: "assets/img/avatars/kratos.svg",
    features: ["Набор /kit kratos", "15 домов /sethome", "12 приватов", "Телепорт к игроку /tpa"]
  },
  {
    name: "SUMMER", price: 269, avatar: "assets/img/avatars/summer.svg",
    features: ["Набор /kit summer", "16 домов /sethome", "14 приватов", "Ускорение /speed"]
  },
  {
    name: "CUSTOM", price: 499, avatar: "assets/img/avatars/custom.svg",
    features: ["Набор /kit custom", "18 домов /sethome", "16 приватов", "Кейс каждый день"]
  },
  {
    name: "SPONSOR", price: 799, avatar: "assets/img/avatars/sponsor.svg",
    features: ["Набор /kit sponsor", "22 дома /sethome", "20 приватов", "2 кейса каждый день"]
  },
  {
    name: "DOWNER", price: 1299, avatar: "assets/img/avatars/downer.svg",
    features: ["Всё, что есть на сервере", "Безлимитные дома и приваты", "Полёт /fly везде", "3 кейса каждый день"]
  }
];

const ITEMS = [
  {
    id: "unban",
    name: "РАЗБАН",
    price: 59,
    avatar: "assets/img/items/unban.svg",
    features: [
      "Снятие блокировки аккаунта",
      "Работает на любой срок бана",
      "Выдача автоматически после оплаты"
    ]
  },
  {
    id: "unmute",
    name: "РАЗМУТ",
    price: 29,
    avatar: "assets/img/items/unmute.svg",
    features: [
      "Снятие ограничения чата",
      "Работает на любой срок мута",
      "Выдача автоматически после оплаты"
    ]
  }
];


const CASES = [
  {
    id: "case_donate",
    name: "КЕЙС С ДОНАТОМ",
    price: 399,
    avatar: "assets/img/cases/donate.svg",
    features: [
      "Привилегии PALADIN → CUSTOM",
      "Шанс на CUSTOM — 1%",
      "Ключ выдаётся сразу после оплаты"
    ]
  },
  {
    id: "case_donatebuy",
    name: "КЕЙС С ДОНАТОМ · СТАРТ",
    price: 149,
    avatar: "assets/img/cases/donatebuy.svg",
    features: [
      "PHOENIX, OVERLORD, GUARDIAN",
      "Шанс на GUARDIAN — 20%",
      "Ключ выдаётся сразу после оплаты"
    ]
  },
  {
    id: "case_trapiki",
    name: "КЕЙС С ТРАПИКАМИ",
    price: 89,
    avatar: "assets/img/cases/trapiki.svg",
    features: [
      "От 250Ⓣ до 1 650Ⓣ",
      "Шанс на 1 650Ⓣ — 4%",
      "Ключ выдаётся сразу после оплаты"
    ]
  },
  {
    id: "case_money",
    name: "КЕЙС С МОНЕТКАМИ",
    price: 69,
    avatar: "assets/img/cases/money.svg",
    features: [
      "От 10 000⛂ до 100 000⛂",
      "Шанс на 100 000⛂ — 1%",
      "Ключ выдаётся сразу после оплаты"
    ]
  },
  {
    id: "case_aorn",
    name: "КЕЙС «ВСЁ ИЛИ НИЧЕГО»",
    price: 249,
    avatar: "assets/img/cases/aorn.svg",
    hot: true,
    features: [
      "30% — привилегия GUARDIAN",
      "70% — ничего",
      "Ключ выдаётся сразу после оплаты"
    ]
  }
];

const CURRENCY = {
  id: "trapiki",
  rate: 2,
  min: 10,
  max: 5000,
  step: 10,
  presets: [100, 250, 500, 1000]
};

const SERVER_IP = "mc.trapworld.pw";
const DISCORD = "https://discord.gg/Y3c3kzD6M";

const rub = new Intl.NumberFormat("ru-RU");

function card(rank, index) {
  const el = document.createElement("article");
  el.className = "rank" + (rank.hot ? " rank--hot" : "");
  el.innerHTML = `
    ${rank.hot ? '<span class="rank__badge">ВЫГОДНО</span>' : ""}
    <div class="rank__top">
      <img class="rank__avatar" src="${rank.avatar}" alt="${rank.name}" width="64" height="64" loading="lazy">
      <div>
        <div class="rank__name">${rank.name}</div>
        <div class="rank__tag">привилегия</div>
      </div>
    </div>
    <div class="rank__price">${rank.free ? "<b>FREE</b>" : "<b>" + rub.format(rank.price) + "</b><span>₽</span>"}</div>
    <ul class="rank__features">${rank.features.map(f => `<li>${f}</li>`).join("")}</ul>
    ${rank.free
      ? '<button class="btn btn--ghost" type="button" disabled>Бесплатно</button>'
      : `<button class="btn btn--primary" type="button" data-rank="${index}">Купить</button>`}
  `;
  return el;
}

function itemCard(item, index) {
  const el = document.createElement("article");
  el.className = "rank rank--service";
  el.innerHTML = `
    <div class="rank__top">
      <img class="rank__avatar" src="${item.avatar}" alt="${item.name}" width="64" height="64" loading="lazy">
      <div>
        <div class="rank__name">${item.name}</div>
        <div class="rank__tag">услуга</div>
      </div>
    </div>
    <div class="rank__price"><b>${rub.format(item.price)}</b><span>₽</span></div>
    <ul class="rank__features">${item.features.map(f => `<li>${f}</li>`).join("")}</ul>
    <button class="btn btn--primary" type="button" data-item="${index}">Купить</button>
  `;
  return el;
}

function renderItems() {
  const box = document.getElementById("items-list");
  if (!box) return;
  box.innerHTML = "";
  ITEMS.forEach((item, i) => box.appendChild(itemCard(item, i)));
}

function caseCard(item, index) {
  const el = document.createElement("article");
  el.className = "rank rank--case" + (item.hot ? " rank--hot" : "");
  el.innerHTML = `
    <div class="rank__top">
      <img class="rank__avatar" src="${item.avatar}" alt="${item.name}" width="64" height="64" loading="lazy">
      <div>
        <div class="rank__name">${item.name}</div>
        <div class="rank__tag">кейс</div>
      </div>
    </div>
    <div class="rank__price"><b>${rub.format(item.price)}</b><span>₽</span></div>
    <ul class="rank__features">${item.features.map(f => `<li>${f}</li>`).join("")}</ul>
    <button class="btn btn--primary" type="button" data-case="${index}">Купить</button>
  `;
  return el;
}

function renderCases() {
  const box = document.getElementById("cases-list");
  if (!box) return;
  box.innerHTML = "";
  CASES.forEach((item, i) => box.appendChild(caseCard(item, i)));
}

function renderRanks() {
  const box = document.getElementById("ranks");
  if (!box) return;
  box.innerHTML = "";
  RANKS.forEach((rank, i) => box.appendChild(card(rank, i)));
}

function openModal(product, kind) {
  if (kind === "rank" && product.free) {
    toast("Эта привилегия бесплатная — её нельзя купить");
    return;
  }

  const isCurrency = kind === "currency";
  const modal = document.getElementById("modal");
  const title = document.getElementById("modalTitle");
  const text = document.getElementById("modalText");
  const actions = document.getElementById("modalActions");

  if (isCurrency) {
    title.textContent = "Трапики — " + rub.format(product.rub) + " ₽";
    text.textContent = "Вы получите " + rub.format(product.qty) + " Ⓣ на игровой ник. Оплата откроется на защищённой странице RollyPay.";
  } else {
    title.textContent = product.name + " — " + rub.format(product.price) + " ₽";
    text.textContent = "Введите игровой ник — " + (kind === "rank" ? "привилегия" : kind === "case" ? "кейс" : "услуга") + " выдаётся на него. Оплата откроется на защищённой странице RollyPay.";
  }

  actions.innerHTML = `
    <input class="modal__input" id="nickInput" type="text" maxlength="16" placeholder="Ваш ник в игре" autocomplete="off" spellcheck="false">
    <input class="modal__input" id="promoInput" type="text" maxlength="24" placeholder="Промокод (не обязательно)" autocomplete="off" spellcheck="false">
    <button class="btn btn--primary" type="button" id="payBtn">Оплатить ${rub.format(isCurrency ? product.rub : product.price)} ₽</button>
    <button class="btn btn--ghost" type="button" data-close>Закрыть</button>`;

  const input = document.getElementById("nickInput");
  const promoInput = document.getElementById("promoInput");

  const submit = () => {
    const nick = input.value.trim();
    if (!/^[A-Za-z0-9_]{3,16}$/.test(nick)) {
      input.classList.add("modal__input--error");
      toast("Ник: 3–16 символов, латиница, цифры и _");
      input.focus();
      return;
    }
    let url;
    if (isCurrency) {
      url = "pay/create.php?item=" + CURRENCY.id + "&cur=" + encodeURIComponent(product.rub) + "&nick=" + encodeURIComponent(nick);
    } else {
      const key = kind === "rank" ? "rank=" + encodeURIComponent(product.name.toLowerCase()) : "item=" + encodeURIComponent(product.id);
      url = "pay/create.php?" + key + "&nick=" + encodeURIComponent(nick);
    }
    const promo = promoInput.value.trim();
    if (promo) {
      url += "&promo=" + encodeURIComponent(promo);
    }
    window.location.href = url;
  };

  document.getElementById("payBtn").addEventListener("click", submit);
  input.addEventListener("keydown", (e) => {
    if (e.key === "Enter") submit();
  });
  input.addEventListener("input", () => input.classList.remove("modal__input--error"));

  modal.classList.add("open");
  setTimeout(() => input.focus(), 60);
}

function initTabs() {
  const bar = document.getElementById("tabbar");
  if (!bar) return;
  const buttons = Array.prototype.slice.call(bar.querySelectorAll("[data-tab]"));
  const panels = Array.prototype.slice.call(document.querySelectorAll("[data-panel]"));

  const select = (id) => {
    buttons.forEach((b) => {
      const on = b.dataset.tab === id;
      b.classList.toggle("is-active", on);
      b.setAttribute("aria-selected", on ? "true" : "false");
    });
    panels.forEach((p) => {
      p.hidden = p.dataset.panel !== id;
    });
  };

  bar.addEventListener("click", (e) => {
    const btn = e.target.closest("[data-tab]");
    if (!btn) return;
    select(btn.dataset.tab);
  });

  select((buttons.find((b) => b.classList.contains("is-active")) || buttons[0]).dataset.tab);

  const hash = (location.hash || "").replace("#", "");
  if (hash && buttons.some((b) => b.dataset.tab === hash)) {
    select(hash);
  }
  window.addEventListener("hashchange", () => {
    const next = (location.hash || "").replace("#", "");
    if (next && buttons.some((b) => b.dataset.tab === next)) {
      select(next);
    }
  });
}

function initCurrency() {
  const slider = document.getElementById("curSlider");
  if (!slider) return;

  slider.min = CURRENCY.min;
  slider.max = CURRENCY.max;
  slider.step = CURRENCY.step;
  slider.value = 100;

  const rubOut = document.getElementById("curRub");
  const qtyOut = document.getElementById("curQty");
  const rateOut = document.getElementById("curRate");
  const buyBtn = document.getElementById("curBuy");
  const chips = Array.prototype.slice.call(document.querySelectorAll("[data-pay]"));

  if (rateOut) rateOut.textContent = "1 ₽ = " + CURRENCY.rate + " Ⓣ";

  const paint = () => {
    const rubles = Number(slider.value) || CURRENCY.min;
    const qty = rubles * CURRENCY.rate;
    if (rubOut) rubOut.textContent = rub.format(rubles) + " ₽";
    if (qtyOut) qtyOut.textContent = rub.format(qty) + " Ⓣ";
    const min = Number(slider.min);
    const max = Number(slider.max);
    const pct = ((rubles - min) / (max - min)) * 100;
    slider.style.setProperty("--fill", pct + "%");
    chips.forEach((c) => c.classList.toggle("is-active", Number(c.dataset.pay) === rubles));
  };

  slider.addEventListener("input", paint);
  chips.forEach((c) => {
    c.addEventListener("click", () => {
      slider.value = c.dataset.pay;
      paint();
    });
  });

  if (buyBtn) {
    buyBtn.addEventListener("click", () => {
      const rubles = Number(slider.value) || CURRENCY.min;
      openModal({ rub: rubles, qty: rubles * CURRENCY.rate, name: "Трапики" }, "currency");
    });
  }

  paint();
}

function bindEvents() {
  document.getElementById("ranks").addEventListener("click", (e) => {
    const btn = e.target.closest("[data-rank]");
    if (!btn) return;
    openModal(RANKS[Number(btn.dataset.rank)], "rank");
  });

  const casesBox = document.getElementById("cases-list");
  if (casesBox) {
    casesBox.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-case]");
      if (!btn) return;
      openModal(CASES[Number(btn.dataset.case)], "case");
    });
  }

  const itemsBox = document.getElementById("items-list");
  if (itemsBox) {
    itemsBox.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-item]");
      if (!btn) return;
      openModal(ITEMS[Number(btn.dataset.item)], "item");
    });
  }

  document.getElementById("modal").addEventListener("click", (e) => {
    if (e.target.id === "modal" || e.target.closest("[data-close]")) {
      document.getElementById("modal").classList.remove("open");
    }
  });

  const copyBtn = document.getElementById("copyIp");
  if (copyBtn) {
    copyBtn.addEventListener("click", async () => {
      try {
        await navigator.clipboard.writeText(SERVER_IP);
        toast("IP скопирован: " + SERVER_IP);
      } catch {
        toast("Скопируйте вручную: " + SERVER_IP);
      }
    });
  }
}

async function updateOnline() {
  const dot = document.getElementById("onlineDot");
  const label = document.getElementById("onlineText");
  if (!dot || !label) return;
  try {
    const res = await fetch("https://api.mcsrvstat.us/3/" + SERVER_IP, { cache: "no-store" });
    const data = await res.json();
    if (data.online) {
      dot.classList.remove("off");
      label.textContent = "Сервер онлайн — " + (data.players?.online ?? 0) + " / " + (data.players?.max ?? "?") + " игроков";
    } else {
      dot.classList.add("off");
      label.textContent = "Сервер сейчас офлайн — заходите позже";
    }
  } catch {
    label.textContent = "Сервер онлайн — заходите играть";
  }
}

let toastTimer;
function toast(message) {
  const el = document.getElementById("toast");
  if (!el) return;
  el.textContent = message;
  el.classList.add("show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove("show"), 2600);
}

document.addEventListener("DOMContentLoaded", () => {
  renderRanks();
  renderCases();
  renderItems();
  initTabs();
  initCurrency();
  bindEvents();
  updateOnline();
});
