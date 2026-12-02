/* =========================================================
   Qudwah Institute - front-end behaviour
   - Mobile menu, dark mode, scroll progress, reveal animations
   - Animated counters, course filter, course picker, quiz
   - Enrollment form: validation + POST to api/submit.php
   ========================================================= */

(function () {
  "use strict";

  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  /* ---------- Config ---------- */
  const API_URL = "api/submit.php";

  /* ---------- Theme (dark mode) ---------- */
  const THEME_KEY = "qudwah-theme";
  function applyTheme(theme) {
    document.documentElement.setAttribute("data-theme", theme);
    const meta = $('meta[name="theme-color"]');
    if (meta) meta.setAttribute("content", theme === "dark" ? "#0d1716" : "#0b3f3c");
  }
  const savedTheme = localStorage.getItem(THEME_KEY);
  const prefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
  applyTheme(savedTheme || (prefersDark ? "dark" : "light"));

  $("#themeToggle").addEventListener("click", () => {
    const next = document.documentElement.getAttribute("data-theme") === "dark" ? "light" : "dark";
    applyTheme(next);
    localStorage.setItem(THEME_KEY, next);
  });

  /* ---------- Mobile menu ---------- */
  const menuToggle = $("#menuToggle");
  const navLinks = $("#navLinks");
  menuToggle.addEventListener("click", () => {
    const open = navLinks.classList.toggle("open");
    menuToggle.setAttribute("aria-expanded", String(open));
  });
  $$("a", navLinks).forEach((a) =>
    a.addEventListener("click", () => {
      navLinks.classList.remove("open");
      menuToggle.setAttribute("aria-expanded", "false");
    })
  );

  /* ---------- Scroll progress bar ---------- */
  const progress = $("#scrollProgress");
  function updateProgress() {
    const max = document.documentElement.scrollHeight - window.innerHeight;
    const ratio = max > 0 ? window.scrollY / max : 0;
    progress.style.transform = `scaleX(${ratio})`;
  }
  window.addEventListener("scroll", updateProgress, { passive: true });
  updateProgress();

  /* ---------- Scroll reveal + counters ---------- */
  function animateCount(el) {
    const target = Number(el.dataset.count);
    const duration = 1400;
    const start = performance.now();
    function frame(now) {
      const t = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - t, 3);
      el.textContent = Math.round(target * eased);
      if (t < 1) requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
  }

  const revealEls = $$(".reveal");
  if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          const el = entry.target;
          el.classList.add("visible");
          $$("[data-count]", el).forEach((c) => {
            if (!c.dataset.done) { c.dataset.done = "1"; animateCount(c); }
          });
          io.unobserve(el);
        });
      },
      { threshold: 0.12 }
    );
    revealEls.forEach((el) => io.observe(el));
  } else {
    revealEls.forEach((el) => el.classList.add("visible"));
  }

  /* ---------- Course filter (kids / adults) ---------- */
  const chips = $$(".chip");
  const courseCards = $$(".course");
  chips.forEach((chip) =>
    chip.addEventListener("click", () => {
      chips.forEach((c) => c.classList.toggle("active", c === chip));
      const filter = chip.dataset.filter;
      courseCards.forEach((card) => {
        const audience = card.dataset.audience.split(" ");
        const show = filter === "all" || audience.includes(filter);
        card.classList.toggle("is-hidden", !show);
      });
    })
  );

  /* ---------- Country codes ---------- */
  const COUNTRIES = [
    ["🇵🇰", "Pakistan", "+92"], ["🇸🇦", "Saudi Arabia", "+966"], ["🇦🇪", "UAE", "+971"],
    ["🇶🇦", "Qatar", "+974"], ["🇰🇼", "Kuwait", "+965"], ["🇴🇲", "Oman", "+968"],
    ["🇧🇭", "Bahrain", "+973"], ["🇮🇳", "India", "+91"], ["🇧🇩", "Bangladesh", "+880"],
    ["🇦🇫", "Afghanistan", "+93"], ["🇬🇧", "United Kingdom", "+44"], ["🇺🇸", "United States", "+1"],
    ["🇨🇦", "Canada", "+1"], ["🇦🇺", "Australia", "+61"], ["🇳🇿", "New Zealand", "+64"],
    ["🇩🇪", "Germany", "+49"], ["🇫🇷", "France", "+33"], ["🇮🇹", "Italy", "+39"],
    ["🇪🇸", "Spain", "+34"], ["🇳🇱", "Netherlands", "+31"], ["🇸🇪", "Sweden", "+46"],
    ["🇳🇴", "Norway", "+47"], ["🇹🇷", "Turkey", "+90"], ["🇪🇬", "Egypt", "+20"],
    ["🇲🇾", "Malaysia", "+60"], ["🇮🇩", "Indonesia", "+62"], ["🇸🇬", "Singapore", "+65"],
    ["🇨🇳", "China", "+86"], ["🇯🇵", "Japan", "+81"], ["🇿🇦", "South Africa", "+27"],
    ["🇳🇬", "Nigeria", "+234"], ["🇰🇪", "Kenya", "+254"], ["🇲🇦", "Morocco", "+212"],
    ["🇮🇷", "Iran", "+98"], ["🇯🇴", "Jordan", "+962"], ["🇱🇰", "Sri Lanka", "+94"],
    ["🇳🇵", "Nepal", "+977"], ["🇹🇭", "Thailand", "+66"], ["🇷🇺", "Russia", "+7"],
  ];
  const countrySelect = $("#countryCode");
  countrySelect.innerHTML = COUNTRIES.map(
    ([flag, name, code]) => `<option value="${code}" data-name="${name}">${flag} ${code} ${name}</option>`
  ).join("");

  const phoneInput = $("#phone");
  phoneInput.addEventListener("input", () => {
    phoneInput.value = phoneInput.value.replace(/[^\d\s-]/g, "");
  });

  /* ---------- Course picker (course buttons + quiz) ---------- */
  const courseSelect = $("#course");
  function selectCourse(name) {
    const match = $$("option", courseSelect).find((o) => o.value && o.value === name);
    courseSelect.value = match ? match.value : "Not sure yet";
    courseSelect.dispatchEvent(new Event("change"));
  }
  function goToContact() {
    $("#contact").scrollIntoView({ behavior: "smooth" });
  }
  $$("button.pick").forEach((btn) =>
    btn.addEventListener("click", () => {
      selectCourse(btn.dataset.course);
      goToContact();
    })
  );

  /* ---------- Quiz ---------- */
  const quizState = { who: null, goal: null };
  const RESULTS = {
    read:    { icon: "📖", title: "Noorani Qaida", text: "The perfect foundation. You will learn the Arabic letters, their correct articulation and smooth reading.", course: "Noorani Qaida" },
    prayer:  { icon: "🕌", title: "Daily Prayers & Duas", text: "Learn to perform Salah correctly and memorize the essential daily supplications with accurate pronunciation.", course: "Daily Prayers & Masnoon Supplications" },
    tajweed: { icon: "🎙️", title: "Nazra & Tajweed", text: "Refine your recitation with the rules of Madd, Ghunnah, Ikhfa and Waqf, delivered one-on-one.", course: "Nazra & Quranic Tajweed" },
    meaning: { icon: "💡", title: "Translation & Tafseer", text: "Understand the Quran word by word and in context, and learn how to apply its message in daily life.", course: "Quranic Translation & Tafseer" },
    hadith:  { icon: "📜", title: "Hadith & Seerah", text: "Study authentic Hadith and the life of Prophet Muhammad ﷺ for character building and practical guidance.", course: "Hadith Studies & Seerah" },
  };
  const quizSteps = $$(".quiz-step");
  const p1 = $("#p1"), p2 = $("#p2");
  function showStep(n) {
    quizSteps.forEach((s) => s.classList.toggle("active", Number(s.dataset.step) === n));
    p1.classList.toggle("done", n >= 1);
    p2.classList.toggle("done", n >= 2);
  }
  $$("[data-who]").forEach((b) =>
    b.addEventListener("click", () => { quizState.who = b.dataset.who; showStep(2); })
  );
  $$("[data-goal]").forEach((b) =>
    b.addEventListener("click", () => {
      quizState.goal = b.dataset.goal;
      const r = RESULTS[quizState.goal];
      $("#resIcon").textContent = r.icon;
      $("#resTitle").textContent = r.title;
      $("#resText").textContent = r.text + (quizState.who === "child" ? " Female instructors are available for young learners on request." : "");
      $("#resBook").onclick = () => { selectCourse(r.course); goToContact(); };
      showStep(3);
    })
  );
  $("#restart").addEventListener("click", () => showStep(1));

  /* ---------- Toast ---------- */
  const toast = $("#toast");
  let toastTimer;
  function showToast(message, isError = false) {
    toast.textContent = message;
    toast.classList.toggle("error", isError);
    toast.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove("show"), 4000);
  }

  /* ---------- Validation ---------- */
  const form = $("#enrollForm");
  const fields = {
    name:   { el: form.name,   err: "errName",   check: (v) => v.length >= 2 },
    email:  { el: form.email,  err: "errEmail",  check: (v) => v === "" || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) },
    phone:  { el: phoneInput,  err: "errPhone",  check: (v) => { const d = v.replace(/\D/g, ""); return d.length >= 7 && d.length <= 12; } },
    course: { el: courseSelect, err: "errCourse", check: (v) => v !== "" },
  };

  function setFieldState(key, showError) {
    const f = fields[key];
    f.el.classList.toggle("invalid", showError);
    $(`#${f.err}`).classList.toggle("show", showError);
  }

  function validate() {
    let ok = true;
    let firstBad = null;
    Object.keys(fields).forEach((key) => {
      const f = fields[key];
      const valid = f.check(f.el.value.trim());
      setFieldState(key, !valid);
      if (!valid) { ok = false; firstBad = firstBad || f.el; }
    });
    if (firstBad) firstBad.focus();
    return ok;
  }

  Object.keys(fields).forEach((key) => {
    const f = fields[key];
    f.el.addEventListener("input", () => {
      const value = f.el.value.trim();
      setFieldState(key, value !== "" && !f.check(value));
    });
  });

  /* ---------- Submit (JSON to PHP API) ---------- */
  const submitBtn = $("#submitBtn");
  const note = $("#formNote");

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!validate()) return;

    const code = countrySelect.value;
    const countryName = countrySelect.options[countrySelect.selectedIndex].dataset.name;
    const localDigits = phoneInput.value.replace(/\D/g, "").replace(/^0+/, "");
    const fullPhone = code.replace("+", "") + localDigits; // e.g. 923005957751

    const payload = {
      name: form.name.value.trim(),
      email: form.email.value.trim(),
      phone: fullPhone,
      country: countryName,
      course: courseSelect.value,
      message: form.message.value.trim(),
      website: form.website.value, // honeypot, must stay empty
    };

    submitBtn.disabled = true;
    submitBtn.classList.add("loading");
    note.textContent = "";
    note.style.color = "";

    try {
      const res = await fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify(payload),
      });
      const data = await res.json().catch(() => ({}));

      if (res.ok && data.ok) {
        $("#formWrap").style.display = "none";
        $("#successBox").classList.add("show");
        form.reset();
        showToast("Application received. JazakAllah Khair!");
      } else if (res.status === 422 && data.errors) {
        Object.entries(data.errors).forEach(([key]) => { if (fields[key]) setFieldState(key, true); });
        note.textContent = data.message || "Please check the highlighted fields.";
        note.style.color = "#b3261e";
      } else {
        throw new Error(data.message || "Request failed");
      }
    } catch (err) {
      note.textContent = err.message && err.message !== "Failed to fetch"
        ? err.message
        : "Something went wrong. Please WhatsApp us at +92 300 5957751.";
      note.style.color = "#b3261e";
      showToast("Could not send. Please try again.", true);
    } finally {
      submitBtn.disabled = false;
      submitBtn.classList.remove("loading");
    }
  });

  $("#newForm").addEventListener("click", () => {
    $("#successBox").classList.remove("show");
    $("#formWrap").style.display = "block";
  });
})();